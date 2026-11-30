<?php

namespace Tests\Feature\Portal;

use App\Models\Order;
use App\Services\Orders\OrderWorkflow;
use App\Services\Payments\StripeCheckout;
use Illuminate\Support\Facades\URL;

/** The admin "Share invoice" dialog and the public, signed payment / PDF links. */
class InvoiceShareTest extends PortalTestCase
{
    private function pending(): array
    {
        $admin = $this->admin();
        $customer = $this->customer('rachel@example.test', ['first_name' => 'Rachel', 'last_name' => 'Roth', 'phone' => '+14155550123']);
        $order = $this->order($customer, $admin);
        app(OrderWorkflow::class)->send($order, $admin);

        return [$admin, $customer, $order->fresh()];
    }

    public function test_admin_gets_links_and_a_ready_message_for_a_payable_invoice(): void
    {
        [$admin, , $order] = $this->pending();

        $json = $this->actingAs($admin)->getJson(route('admin.orders.share', $order))->assertOk()->json();

        $this->assertTrue($json['payable']);
        $this->assertStringContainsString('/pay/' . $order->number . '?', $json['pay_url']);
        $this->assertStringContainsString('signature=', $json['pay_url']);
        $this->assertStringContainsString('/pay/' . $order->number . '/invoice?', $json['pdf_url']);
        $this->assertStringContainsString('Hi Rachel', $json['message']);
        $this->assertStringContainsString($order->number, $json['message']);
        $this->assertStringContainsString('$770.00 USD', $json['message']);          // the amount to pay
        $this->assertStringContainsString($json['pay_url'], $json['message']);       // the payment link is inside the message
        $this->assertStringContainsString($json['pdf_url'], $json['message']);
        $this->assertSame('rachel@example.test', $json['email']);
        $this->assertSame('14155550123', $json['wa_phone']);
        $this->assertSame('Invoice-' . $order->number . '.pdf', $json['filename']);
    }

    public function test_the_order_page_shows_the_share_button_to_admins_only(): void
    {
        [$admin, $customer, $order] = $this->pending();

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('data-share-open', false)->assertSee('id="shareDialog"', false);
        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk()->assertDontSee('data-share-open', false)->assertDontSee('shareDialog', false);
    }

    public function test_a_customer_cannot_use_the_admin_share_endpoint_and_requests_have_nothing_to_share(): void
    {
        [$admin, $customer, $order] = $this->pending();
        $this->actingAs($customer)->getJson(route('admin.orders.share', $order))->assertForbidden();
        $this->actingAs($customer)->postJson(route('admin.orders.share.log', $order), ['channel' => 'email'])->assertForbidden();

        $draft = $this->order($customer, $admin);                                       // never sent = no invoice yet
        $this->actingAs($admin)->getJson(route('admin.orders.share', $draft))->assertNotFound();
    }

    public function test_a_paid_invoice_gets_a_receipt_message_without_a_payment_link(): void
    {
        [$admin, , $order] = $this->pending();
        app(OrderWorkflow::class)->markPaid($order, 'cs_test_1', 'pi_test_1');

        $json = $this->actingAs($admin)->getJson(route('admin.orders.share', $order->fresh()))->assertOk()->json();
        $this->assertFalse($json['payable']);
        $this->assertNull($json['pay_url']);
        $this->assertStringContainsString('received your payment', $json['message']);
        $this->assertStringContainsString($json['pdf_url'], $json['message']);
    }

    public function test_the_pay_link_opens_stripe_without_signing_in_and_only_when_signed(): void
    {
        [$admin, , $order] = $this->pending();
        $json = $this->actingAs($admin)->getJson(route('admin.orders.share', $order))->json();
        auth()->logout();

        $this->mock(StripeCheckout::class, function ($m) use ($order) {
            $m->shouldReceive('createSession')->twice()->withArgs(function ($o, $success, $cancel) use ($order) {
                return $o->is($order) && str_contains($success, '/pay/' . $order->number . '/thanks') && str_contains($success, '{CHECKOUT_SESSION_ID}')
                    && str_contains($cancel, 'signature=');                              // cancel brings them back to the same signed link
            })->andReturn('https://checkout.stripe.com/c/pay/cs_test_abc');
        });

        $this->get($json['pay_url'])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_abc');
        $this->get($json['pay_url'] . '&fbclid=IwAR123')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_abc');   // a tag added by a social app must not break it
    }

    public function test_tampered_or_unsigned_links_are_refused(): void
    {
        [, , $order] = $this->pending();
        $this->mock(StripeCheckout::class, fn ($m) => $m->shouldNotReceive('createSession'));

        $this->get('/pay/' . $order->number)->assertForbidden();
        $this->get(URL::temporarySignedRoute('pay.link', now()->addDay(), ['order' => $order]) . '0')->assertForbidden();   // signature changed
        $this->get(URL::temporarySignedRoute('pay.link', now()->subMinute(), ['order' => $order]))->assertForbidden();        // expired
        $other = $this->order($order->customer, $this->admin(['email' => 'second@example.test']));
        $link = URL::temporarySignedRoute('pay.link', now()->addDay(), ['order' => $order]);
        $this->get(str_replace($order->number, $other->number, $link))->assertForbidden();                                     // another order's number
    }

    public function test_an_already_paid_or_cancelled_invoice_explains_itself_and_never_opens_stripe(): void
    {
        [$admin, , $order] = $this->pending();
        $this->mock(StripeCheckout::class, fn ($m) => $m->shouldNotReceive('createSession'));
        $link = fn () => URL::temporarySignedRoute('pay.link', now()->addDay(), ['order' => $order]);

        app(OrderWorkflow::class)->markPaid($order, 'cs_test_1', 'pi_test_1');
        $this->get($link())->assertOk()->assertSee('Already', false)->assertSee($order->number)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $second = $this->order($order->customer, $admin);
        app(OrderWorkflow::class)->send($second, $admin);
        app(OrderWorkflow::class)->cancel($second->fresh(), $admin, 'Not needed');
        $this->get(URL::temporarySignedRoute('pay.link', now()->addDay(), ['order' => $second]))->assertOk()->assertSee('no longer payable');
    }

    public function test_a_stripe_problem_shows_a_friendly_page(): void
    {
        [, , $order] = $this->pending();
        $this->mock(StripeCheckout::class, fn ($m) => $m->shouldReceive('createSession')->andThrow(new \RuntimeException('Stripe is down')));

        $this->get(URL::temporarySignedRoute('pay.link', now()->addDay(), ['order' => $order]))->assertOk()->assertSee('could not open the', false)->assertSee('Try again');
    }

    public function test_the_pdf_link_shows_the_invoice_in_the_browser(): void
    {
        [, , $order] = $this->pending();

        $res = $this->get(URL::temporarySignedRoute('pay.pdf', now()->addDay(), ['order' => $order]))->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $res->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $res->getContent());

        $this->get('/pay/' . $order->number . '/invoice')->assertForbidden();         // unsigned
    }

    public function test_the_return_page_needs_the_orders_own_stripe_session_and_confirms_with_stripe(): void
    {
        [, , $order] = $this->pending();
        $order->update(['stripe_session_id' => 'cs_test_real']);
        $this->mock(StripeCheckout::class, fn ($m) => $m->shouldReceive('confirmReturn')->once()->with(\Mockery::type(Order::class), 'cs_test_real')->andReturnUsing(function ($o) {
            app(OrderWorkflow::class)->markPaid($o, 'cs_test_real', 'pi_1');

            return true;
        }));

        $this->get('/pay/' . $order->number . '/thanks')->assertNotFound();                                   // no session id
        $this->get('/pay/' . $order->number . '/thanks?session_id=cs_test_guess')->assertNotFound();          // wrong session id
        $this->get('/pay/' . $order->number . '/thanks?session_id=cs_test_real')->assertOk()->assertSee('Payment', false)->assertSee('received');
        $this->assertTrue($order->fresh()->status->value === 'active');
    }

    public function test_sharing_leaves_a_line_in_the_order_activity(): void
    {
        [$admin, , $order] = $this->pending();

        $this->actingAs($admin)->postJson(route('admin.orders.share.log', $order), ['channel' => 'whatsapp'])->assertOk();
        $this->actingAs($admin)->postJson(route('admin.orders.share.log', $order), ['channel' => 'carrier-pigeon'])->assertStatus(422);

        $this->assertDatabaseHas('order_events', ['order_id' => $order->id, 'type' => 'shared', 'message' => 'Invoice shared via WhatsApp', 'user_id' => $admin->id]);
    }

    public function test_robots_txt_keeps_payment_links_out_of_search(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /pay/', false);
    }
}
