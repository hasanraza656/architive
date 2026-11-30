<?php

namespace App\Http\Controllers\Portal;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\InvoicePdf;
use App\Services\Orders\InvoiceShare;
use App\Services\Payments\StripeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Public, signed links an admin shares with a customer (InvoiceShare): pay without signing in, and view the invoice PDF.
 * The signature (middleware "signed") is the only key; the order, the amount and the pay / PDF choice cannot be changed by editing the link.
 */
class PayLinkController extends Controller
{
    /** Opens Stripe Checkout for this order, or explains why it cannot be paid (already paid / cancelled / no invoice). */
    public function go(Order $order, StripeCheckout $stripe)
    {
        if (! InvoiceShare::canShare($order)) {
            return $this->state($order, $order->status === OrderStatus::Cancelled ? 'cancelled' : 'unavailable');
        }
        if (! $order->isPayable()) {
            return $this->state($order, 'paid');
        }

        try {
            $url = $stripe->createSession(
                $order,
                route('pay.thanks', $order) . '?session_id={CHECKOUT_SESSION_ID}',
                URL::temporarySignedRoute('pay.link', now()->addDays(InvoiceShare::PAY_DAYS), ['order' => $order]),
            );

            return redirect()->away($url);
        } catch (\Throwable $e) {
            Log::error('Payment link: Stripe checkout could not start: ' . $e->getMessage(), ['order' => $order->number]);

            return $this->state($order, 'error');
        }
    }

    /** Stripe sends the customer back here after paying. The order's own Checkout Session id is the key; Stripe is asked directly. */
    public function thanks(Request $request, Order $order, StripeCheckout $stripe)
    {
        $sid = (string) $request->query('session_id');
        abort_unless($sid !== '' && $order->stripe_session_id && hash_equals((string) $order->stripe_session_id, $sid), 404);

        if ($order->status === OrderStatus::Pending) {
            try {
                $stripe->confirmReturn($order, $sid);
            } catch (\Throwable $e) {
                Log::warning('Payment link: Stripe return could not be confirmed: ' . $e->getMessage(), ['order' => $order->number]);
            }
            $order->refresh();
        }

        return $this->state($order, $order->status === OrderStatus::Pending ? 'confirming' : 'thanks');
    }

    /** The invoice PDF, shown in the browser. */
    public function pdf(Order $order, InvoicePdf $pdf)
    {
        abort_unless(InvoiceShare::canShare($order), 404);

        return response($pdf->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->filename($order) . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function state(Order $order, string $state)
    {
        $order->loadMissing('customer');

        return response()->view('portal.auth.pay-status', ['order' => $order, 'state' => $state])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }
}
