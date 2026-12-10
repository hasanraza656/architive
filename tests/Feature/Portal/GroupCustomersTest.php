<?php

namespace Tests\Feature\Portal;

use App\Mail\Portal\ChatMention;
use App\Mail\Portal\NewChatMessages;
use App\Models\Order;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Support\Facades\Mail;

class GroupCustomersTest extends PortalTestCase
{
    private function room(): array
    {
        Mail::fake();
        $admin = $this->admin();
        $owner = $this->customer();
        $order = Order::directFor($owner);                 // no request or order needed: a plain chat is enough

        return [$admin, $owner, $order];
    }

    public function test_admin_adds_a_new_customer_by_email_and_they_can_join_the_chat(): void
    {
        [$admin, $owner, $order] = $this->room();
        $this->actingAs($admin)->postJson("/portal/orders/{$order->number}/members", ['email' => 'Partner@Example.test'])
            ->assertStatus(422);                                    // unknown e-mail needs a name
        $this->postJson("/portal/orders/{$order->number}/members", ['email' => 'Partner@Example.test', 'name' => 'Pia Partner'])->assertOk();

        $pia = User::where('email', 'partner@example.test')->firstOrFail();
        $this->assertTrue($pia->isCustomer());
        $this->assertTrue($order->hasChatMember($pia));
        Mail::assertSent(ChatMention::class, fn ($m) => $m->hasTo('partner@example.test'));

        $this->actingAs($pia)->get('/account')->assertOk()->assertSee('Group chat with Architive');
        $this->get('/account/orders/' . $order->number)->assertOk();
        $this->postJson("/portal/orders/{$order->number}/messages", ['body' => 'Hi everyone'])->assertSuccessful();

        // owner is told about the other customer's message, and team + customers are mailed when the team writes
        Mail::assertSent(NewChatMessages::class, fn ($m) => $m->hasTo('client@example.test'));
        \App\Models\OrderReadState::where('user_id', $pia->id)->update(['last_seen_at' => now()->subHour()]);   // she has left the page
        app(ChatService::class)->post($order, $admin, 'Welcome both');
        Mail::assertSent(NewChatMessages::class, fn ($m) => $m->hasTo('partner@example.test') && ! $m->toAdmin);
    }

    public function test_added_customer_cannot_accept_or_see_billing_and_strangers_are_blocked(): void
    {
        [$admin, $owner, $order] = $this->room();
        $other = $this->customer('other@example.test', ['first_name' => 'Olga']);
        $stranger = $this->customer('stranger@example.test', ['first_name' => 'Sam']);
        $this->actingAs($admin)->postJson("/portal/orders/{$order->number}/members", ['email' => 'other@example.test'])->assertOk();

        $this->actingAs($other)->post('/account/orders/' . $order->number . '/accept')->assertForbidden();
        $this->actingAs($stranger)->get('/account/orders/' . $order->number)->assertForbidden();
        $this->actingAs($other)->get('/account/orders/' . $order->number)->assertOk()->assertDontSee('Accept');
    }

    public function test_cannot_add_team_emails_the_owner_or_the_same_person_twice(): void
    {
        [$admin, $owner, $order] = $this->room();
        $this->actingAs($admin);
        $this->postJson("/portal/orders/{$order->number}/members", ['email' => 'admin@example.test'])->assertStatus(422);
        $this->postJson("/portal/orders/{$order->number}/members", ['email' => 'client@example.test'])->assertStatus(422);
        $other = $this->customer('other@example.test', ['first_name' => 'Olga']);
        $this->postJson("/portal/orders/{$order->number}/members", ['user_id' => $other->id])->assertOk();
        $this->postJson("/portal/orders/{$order->number}/members", ['user_id' => $other->id])->assertStatus(422);

        $this->get("/portal/orders/{$order->number}/members")->assertOk()->assertSee('added to this chat')->assertSee('Add another customer');
    }

    public function test_added_customer_can_be_removed_and_the_button_is_shown(): void
    {
        [$admin, $owner, $order] = $this->room();
        $other = $this->customer('other@example.test', ['first_name' => 'Olga']);
        $this->actingAs($admin)->postJson("/portal/orders/{$order->number}/members", ['user_id' => $other->id])->assertOk();

        $this->get("/portal/orders/{$order->number}/members")->assertOk()->assertSee('data-remove="' . $other->id . '"', false)->assertDontSee('data-remove="' . $owner->id . '"', false);

        $this->deleteJson("/portal/orders/{$order->number}/members/{$other->id}")->assertOk();
        $this->assertFalse($order->fresh()->hasChatMember($other));
        $this->actingAs($other)->get('/account/orders/' . $order->number)->assertForbidden();
    }
}
