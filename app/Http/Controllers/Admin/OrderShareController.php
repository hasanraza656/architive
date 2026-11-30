<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\InvoiceShare;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The "Share invoice" dialog on the order page: the links + message (fresh every time), and a note in the timeline when it is sent. */
class OrderShareController extends Controller
{
    public function show(Order $order, InvoiceShare $share): JsonResponse
    {
        $this->authorize('view', $order);
        $this->authorize('billing', $order);
        abort_unless(InvoiceShare::canShare($order), 404, 'There is no invoice to share for this order yet.');

        return response()->json($share->payload($order))->header('Cache-Control', 'no-store');
    }

    /** Called when the admin actually shares (WhatsApp, e-mail, ...): leaves a line in the order's activity. */
    public function log(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);
        $this->authorize('billing', $order);
        abort_unless(InvoiceShare::canShare($order), 404);

        $channel = $request->validate(['channel' => ['required', 'in:native,whatsapp,email,messenger,telegram,sms,copy_message,copy_link']])['channel'];
        $label = ['native' => 'the share menu', 'whatsapp' => 'WhatsApp', 'email' => 'e-mail', 'messenger' => 'Messenger', 'telegram' => 'Telegram', 'sms' => 'SMS', 'copy_message' => 'a copied message', 'copy_link' => 'a copied link'][$channel];
        $order->events()->create(['type' => 'shared', 'message' => 'Invoice shared via ' . $label, 'user_id' => $request->user()->id]);

        return response()->json(['ok' => true]);
    }
}
