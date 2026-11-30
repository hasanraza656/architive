{{-- "Share invoice" dialog (admin order page). Opened by [data-share-open]; public/assets/js/portal-share.js loads the links + message from
     admin.orders.share when it opens, so the links are always fresh. Prop: $order --}}
<dialog class="pmodal pmodal--share" id="shareDialog" aria-labelledby="shareTitle" data-share-dialog
        data-src="{{ route('admin.orders.share', $order) }}" data-log="{{ route('admin.orders.share.log', $order) }}">
    <div class="pmodal__head">
        <h3 id="shareTitle">Share invoice {{ $order->number }}</h3>
        <p data-share-sub>Send the customer the invoice and a payment link they can open without signing in.</p>
    </div>
    <div class="pmodal__body">
        <p class="share__state" data-share-state role="status">Preparing the links…</p>

        <div class="share__main" data-share-main hidden>
            <label class="share__label" for="shareMessage">Message <small>(you can edit it before sending)</small></label>
            <textarea class="pinput share__msg" id="shareMessage" rows="9" data-share-message></textarea>

            <div class="share__actions" role="group" aria-label="Send with">
                <button class="share__btn share__btn--primary" type="button" data-share="native" hidden><x-icon name="send" /><span>Share with PDF…</span></button>
                <button class="share__btn share__btn--wa" type="button" data-share="whatsapp"><x-icon name="message" /><span>WhatsApp</span></button>
                <button class="share__btn" type="button" data-share="email"><x-icon name="mail" /><span>Gmail</span></button>
                <button class="share__btn" type="button" data-share="mailto"><x-icon name="at-sign" /><span>Mail app</span></button>
                <button class="share__btn" type="button" data-share="messenger"><x-icon name="message" /><span>Messenger</span></button>
                <button class="share__btn" type="button" data-share="sms"><x-icon name="smile" /><span>SMS</span></button>
                <button class="share__btn" type="button" data-share="copy_message"><x-icon name="copy" /><span>Copy message</span></button>
                <button class="share__btn" type="button" data-share="copy_link" data-needs-pay><x-icon name="copy" /><span>Copy pay link</span></button>
                <a class="share__btn" data-share-pdf href="{{ route('portal.orders.invoice', $order) }}"><x-icon name="download" /><span>Download PDF</span></a>
            </div>

            <ul class="share__links">
                <li data-needs-pay><b>Payment link</b><span data-share-payurl></span></li>
                <li><b>Invoice PDF link</b><span data-share-pdfurl></span></li>
            </ul>
            <p class="share__note"><x-icon name="lock" /> Anyone who has these links can pay or view this invoice, so send them only to the customer. The payment link works for {{ \App\Services\Orders\InvoiceShare::PAY_DAYS }} days, the PDF link for {{ \App\Services\Orders\InvoiceShare::PDF_DAYS }} days; open this window again for fresh ones.</p>
        </div>
        <p class="share__toast" data-share-toast role="status" aria-live="polite" hidden></p>
    </div>
    <div class="pmodal__foot"><button class="pbtn pbtn--ghost" type="button" data-dialog-close>Close</button></div>
</dialog>

@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/portal-share.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset_v('assets/js/portal-share.js') }}"></script>
@endpush
