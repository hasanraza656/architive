<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTrailingSlash;
use App\Mail\ContactEnquiry;
use App\Mail\Portal\RequestReceived;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RenovationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.recaptcha.site_key' => 'k', 'services.recaptcha.secret_key' => 's', 'site.admin_email' => 'admin@example.com']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'name' => 'Pat Client', 'email' => 'pat@example.com', 'role' => 'homeowner', 'type' => 'kitchen', 'country' => 'United States', 'city' => 'Austin',
            'support' => ['layouts', 'visuals'], 'description' => 'Open up the kitchen and add an island.', 'consent' => '1', 'g-recaptcha-response' => 'tok',
        ], $o);
    }

    private function send(array $o = [])
    {
        return $this->postJson('/renovations/send', $this->payload($o));
    }

    public function test_page_is_hidden_from_search_and_menus_until_launched(): void
    {
        $this->withoutMiddleware(EnsureTrailingSlash::class);
        $this->get('/renovations/')->assertOk()->assertSee('clearly planned', false)->assertSee('noindex,nofollow', false)->assertSee('Plan my kitchen');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/renovations/', false);
        $this->get('/robots.txt')->assertSee('/renovations/send', false);

        config(['renovation.public' => true]);
        $this->get('/renovations/')->assertOk()->assertDontSee('noindex', false);
        $this->get('/sitemap.xml')->assertSee('/renovations/', false);
    }

    public function test_case_study_pages_follow_the_launch_switch(): void
    {
        $this->withoutMiddleware(EnsureTrailingSlash::class);
        $cases = \App\Support\RenovationCases::all();
        $this->assertCount(7, $cases);
        foreach ($cases as $slug => $case) {
            $this->assertLessThanOrEqual(70, mb_strlen($case['seo'][0]), $slug);
            $this->assertTrue(mb_strlen($case['seo'][1]) >= 70 && mb_strlen($case['seo'][1]) <= 175, $slug);
            $page = $this->get("/renovations/{$slug}/")->assertOk()->assertSee($case['title'])->assertSee('noindex,nofollow', false);
            preg_match_all('~assets/img/(?:work/reno|og)/[^"?\s]+\.(?:webp|jpg)~', $page->getContent(), $found);
            foreach (array_unique($found[0]) as $file) {
                $this->assertFileExists(public_path($file), $slug);
            }
        }
        $this->get('/renovations/nothing-here/')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/renovations/', false);

        config(['renovation.public' => true]);
        $this->get('/renovations/room-for-nothing/')->assertNotFound();
        $this->get('/renovations/glazed-side-return-extension/')->assertOk()->assertDontSee('noindex', false);
        $this->get('/sitemap.xml')->assertSee('/renovations/glazed-side-return-extension/', false);
        $this->get('/')->assertSee('Explore renovations');
    }

    public function test_new_project_types_are_accepted(): void
    {
        Mail::fake();
        foreach (['extension', 'living', 'exterior'] as $type) {
            $this->send(['type' => $type])->assertOk();
        }
    }

    public function test_enquiry_creates_request_files_mails_and_lead(): void
    {
        Mail::fake();
        $r = $this->send(['phone' => '+1 555 0100', 'files' => [UploadedFile::fake()->image('room.jpg', 40, 30), UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n1 0 obj<<>>endobj")]]);
        $order = Order::with('files')->latest('id')->first();
        $r->assertOk()->assertJson(['ok' => true, 'request' => $order->number]);
        $this->assertStringContainsString($order->number, $r->json('message'));
        $this->assertSame('renovations', $order->service);
        $this->assertSame('homeowner', $order->audience);
        $this->assertCount(2, $order->files);
        $this->assertStringContainsString('Project: Kitchen', (string) $order->messages()->first()->body);
        $this->assertStringContainsString('+1 555 0100', $order->brief);
        Mail::assertSent(ContactEnquiry::class);
        Mail::assertSent(RequestReceived::class, fn ($m) => $m->hasTo('pat@example.com'));
        $this->assertSame('renovations', Lead::first()->service);
    }

    public function test_repeated_submission_creates_one_enquiry(): void
    {
        Mail::fake();
        $id = ['submission' => 'abcdef12-3456-7890-abcd-ef1234567890'];
        $a = $this->send($id)->assertOk()->json('request');
        $b = $this->send($id)->assertOk()->json('request');
        $this->assertSame($a, $b);
        $this->assertSame(1, Order::count());
        $this->send(['submission' => 'bbbbbbbb-3456-7890-abcd-ef1234567890'])->assertOk();
        $this->assertSame(2, Order::count());
    }

    public function test_only_matching_extra_answers_are_in_the_summary(): void
    {
        Mail::fake();
        $this->send(['type' => 'deck', 'deck_work' => 'replacement', 'deck_plan' => 'yes', 'details_available' => 'yes', 'permit_stage' => 'comments'])->assertOk();
        $brief = Order::latest('id')->first()->brief;
        $this->assertStringContainsString('Deck work: Replacement', $brief);
        $this->assertStringNotContainsString('appliance', $brief);
        $this->assertStringNotContainsString('Permit stage', $brief);

        $this->send(['email' => 'two@example.com', 'support' => ['permit'], 'permit_stage' => 'comments', 'permit_authority' => 'City of Austin'])->assertOk();
        $brief = Order::latest('id')->first()->brief;
        $this->assertStringContainsString('Permit stage: Comments received', $brief);
        $this->assertStringContainsString('City of Austin', $brief);
    }

    public function test_required_fields_and_file_rules(): void
    {
        $this->postJson('/renovations/send', [])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'role', 'type', 'country', 'city', 'support', 'description', 'consent', 'g-recaptcha-response']);
        $this->send(['type' => 'garage'])->assertJsonValidationErrors('type');
        $this->send(['files' => [null]])->assertStatus(422);                                                                  // robots send an empty value instead of a file
        $this->send(['link' => 'javascript:alert(1)'])->assertJsonValidationErrors('link');
        $this->send(['files' => [UploadedFile::fake()->createWithContent('x.pdf', 'not a pdf')]])->assertStatus(422);
        $this->send(['files' => [UploadedFile::fake()->createWithContent('x.zip', "PK\x03\x04")]])->assertStatus(422);     // allowed for permits, not here
        $this->assertSame(0, Order::count());
    }

    public function test_honeypot_and_admin_email_store_nothing(): void
    {
        $this->send(['website' => 'spam.com'])->assertOk();
        User::create(['role' => 'admin', 'first_name' => 'Boss', 'email' => 'boss@example.com', 'password' => bcrypt('x'), 'is_active' => true]);
        $this->send(['email' => 'boss@example.com'])->assertStatus(422);
        $this->assertSame(0, Order::count());
    }
}
