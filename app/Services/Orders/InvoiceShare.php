<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\URL;

/**
 * Everything the admin's "Share invoice" dialog needs: a public payment link, a public PDF link and a ready-to-send message.
 *
 * Both links are signed (Laravel signed URLs, signed with APP_KEY): nobody can guess or change them, and they need no login, so the customer
 * can pay straight from WhatsApp, Messenger, e-mail ... The payment link only opens Stripe Checkout for this one order (the amount is fixed
 * on our side); the PDF link shows the invoice. Anyone who has a link can use it, like a Stripe payment link, so it is only for the customer.
 * The links always show the current state: once the invoice is paid the payment link says "already paid".
 */
class InvoiceShare
{
    public const PAY_DAYS = 30;
    public const PDF_DAYS = 60;

    /** Orders that have a real invoice to share (not a request, a draft or a cancelled order). */
    public static function canShare(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Active, OrderStatus::Delivered, OrderStatus::Completed], true)
            && $order->items()->exists();
    }

    public function payload(Order $order): array
    {
        $order->loadMissing('customer');
        $customer = $order->customer;
        $payable = $order->isPayable();

        $payUrl = $payable ? URL::temporarySignedRoute('pay.link', now()->addDays(self::PAY_DAYS), ['order' => $order]) : null;
        $pdfUrl = URL::temporarySignedRoute('pay.pdf', now()->addDays(self::PDF_DAYS), ['order' => $order]);

        $first = trim((string) $customer->first_name) ?: 'there';
        $amount = money($order->total_cents, $order->currency) . ' ' . strtoupper((string) $order->currency);
        $title = trim((string) $order->title);
        $sign = "Architive · " . config('site.phone_display');

        if ($payable) {
            $message = "Hi {$first},\n\n"
                . "Here is your invoice {$order->number} from Architive for \"{$title}\".\n\n"
                . "Amount to pay: {$amount}\n"
                . "Pay securely online (card): {$payUrl}\n\n"
                . "Invoice (PDF): {$pdfUrl}\n\n"
                . "If you have any questions, just reply to this message. Thank you!\n"
                . $sign;
            $subject = "Invoice {$order->number} from Architive: {$amount} to pay";
        } else {
            $message = "Hi {$first},\n\n"
                . "Thank you, we have received your payment of {$amount} for \"{$title}\" ({$order->number}).\n\n"
                . "Invoice (PDF): {$pdfUrl}\n\n"
                . "If you have any questions, just reply to this message.\n"
                . $sign;
            $subject = "Receipt for invoice {$order->number} from Architive";
        }

        return [
            'number' => $order->number,
            'payable' => $payable,
            'amount' => $amount,
            'subject' => $subject,
            'message' => $message,
            'pay_url' => $payUrl,
            'pdf_url' => $pdfUrl,
            'file_url' => route('portal.orders.invoice', $order),      // signed-in download, used to attach the PDF to the phone's own share sheet
            'filename' => app(InvoicePdf::class)->filename($order),
            'email' => $customer->email,
            'wa_phone' => preg_replace('/\D+/', '', (string) $customer->phone) ?: null,   // stored as +<dial><number>
            'customer' => $customer->name,
        ];
    }
}
