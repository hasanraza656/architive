<?php

namespace Tests\Feature\Portal;

use App\Models\Order;
use App\Services\Chat\ChatService;

class DirectChatTest extends PortalTestCase
{
    public function test_new_customer_gets_a_direct_chat_that_stays_out_of_order_lists(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/customers', [
            'first_name' => 'Chase', 'last_name' => 'Piedra', 'email' => 'chase@example.test', 'send_welcome' => '0',
        ])->assertRedirect();

        $customer = \App\Models\User::where('email', 'chase@example.test')->firstOrFail();
        $chat = Order::where('customer_id', $customer->id)->where('source', 'direct')->firstOrFail();
        $this->assertSame('CHAT-' . $customer->id, $chat->number);
        $this->assertTrue($chat->isDirect());

        $this->get('/admin/orders')->assertOk()->assertDontSee('Direct conversation');
        $this->get('/admin/customers')->assertOk();
        $this->assertSame(0, Order::listed()->where('customer_id', $customer->id)->count());
    }

    public function test_admin_can_start_and_open_the_chat_and_write(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $this->actingAs($admin);

        $this->get('/admin/customers/' . $customer->id)->assertOk()->assertSee('Start chat')->assertDontSee('Copy chat link');
        $res = $this->post('/admin/customers/' . $customer->id . '/chat');
        $chat = Order::directFor($customer);
        $res->assertRedirect(route('admin.orders.show', $chat));
        $this->assertSame(1, Order::where('source', 'direct')->where('customer_id', $customer->id)->count());   // second call re-uses it

        $this->get('/admin/customers/' . $customer->id)->assertOk()->assertSee('Copy chat link')->assertSee($chat->customerUrl());
        $this->get('/admin/orders/' . $chat->number)->assertOk()->assertSee('Direct conversation')->assertDontSee('Order details');

        app(ChatService::class)->post($chat, $admin, 'Hello from the studio');
        $this->actingAs($customer)->get('/account')->assertOk()->assertSee('Chat with Architive')->assertSee('1 new');
        $this->get('/account/orders/' . $chat->number)->assertOk()->assertSee('Hello from the studio');
    }

    public function test_chat_link_asks_for_sign_in_then_returns_to_the_chat(): void
    {
        $customer = $this->customer();
        $chat = Order::directFor($customer);

        $this->get('/account/orders/' . $chat->number)->assertRedirect(route('customer.login'));
        $this->assertSame($chat->customerUrl(), session('url.intended'));
    }

    public function test_dashboard_lists_every_conversation_with_unread_messages(): void
    {
        $admin = $this->admin();
        $a = $this->customer('a@example.test', ['first_name' => 'Alma']);
        $b = $this->customer('b@example.test', ['first_name' => 'Boris']);
        $chat = Order::directFor($a);                       // a direct chat counts too
        $order = $this->order($b, $admin);
        $svc = app(ChatService::class);
        $svc->post($chat, $a, 'Direct hello one');
        $svc->post($chat, $a, 'Direct hello two');
        $svc->post($order, $b, 'Order question');

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Direct hello two')->assertDontSee('Direct hello one')->assertSee('Order question')->assertSee('Direct conversation');

        $this->get('/admin/orders/' . $chat->number)->assertOk();     // opening it marks it read
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('Direct hello two')->assertSee('Order question');
    }
}
