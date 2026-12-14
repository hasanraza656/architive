{{-- The order page shared by admin and customer: ONE thin bar (back, tabs, order name, Details toggle) over a full-height conversation / deliveries / invoice tabs, and a slide-out side panel
     (progress, notes, request details, due date, summary, activity) that is hidden by default so the conversation gets the room.
     Props: $order, $feed, $isAdmin, $backUrl, $backLabel. Role-specific buttons live in admin/orders/_actions and customer/_actions.
     Behaviour: public/assets/js/portal-workspace.js, styles: public/assets/css/portal-workspace.css --}}
@php
    use App\Enums\OrderStatus as S;
    $coCustomer = ! $isAdmin && ! $order->isOwnedBy(auth()->user());     // a customer added to someone else's chat: talks only, no prices, payment or acceptance
    $canBilling = $canBilling ?? ! $coCustomer;          // team members who were only added to the chat do not see prices or the invoice
    $defaultTab = match (true) {
        $canBilling && ($order->status === S::Pending || $order->status === S::Draft) => 'invoice',
        $order->status === S::Request => 'chat',
        ! $isAdmin && $order->status === S::Delivered => 'deliveries',
        default => 'chat',
    };
    // The customer's "Pay securely" box is the one thing that must never hide: it stays above the tabs. All other notes live in the side panel.
    $notesInSide = $isAdmin || $coCustomer || $order->status !== S::Pending;
    $direct = $order->isDirect();                 // a plain chat with a customer: no offer, progress or details to show
    $attention = ! $direct && ($notesInSide && in_array($order->status, [S::Request, S::Draft, S::Pending, S::Delivered], true)) || $order->status === S::Cancelled;
    $backUrl = $backUrl ?? ($isAdmin ? ($direct ? (auth()->user()->can('inbox.view') ? route('admin.inbox') : route('admin.customers.show', $order->customer_id)) : route('admin.orders.index')) : route('customer.dashboard'));
    $backLabel = $backLabel ?? ($isAdmin ? ($direct ? (auth()->user()->can('inbox.view') ? 'Inbox' : 'Customer') : 'All orders') : ($direct ? 'Home' : 'My orders'));
@endphp

<div class="ws{{ $direct ? ' ws--direct' : '' }}" data-ws>

<div class="ws__grid">
    <div class="ws__main" style="min-width:0">
        @unless ($notesInSide || $coCustomer)
            @include($isAdmin ? 'portal.admin.orders._banners' : 'portal.customer._banners')
        @endunless

        <div class="wsbar no-print" data-tabs data-default="{{ $defaultTab }}">
            <a class="wsback" href="{{ $backUrl }}" title="{{ $backLabel }}" aria-label="{{ $backLabel }}"><x-icon name="arrow-left" /><span>{{ $backLabel }}</span></a>
            <div class="tabs" role="tablist" aria-label="Order sections">
                <button class="tab" type="button" role="tab" data-tab="chat"><x-icon name="message" /> Conversation</button>
                @unless ($order->status->isLead())
                    <button class="tab" type="button" role="tab" data-tab="deliveries"><x-icon name="package" /> Deliveries @if ($order->deliveries->count())<small>{{ $order->deliveries->count() }}</small>@endif</button>
                    @if ($canBilling)<button class="tab" type="button" role="tab" data-tab="invoice"><x-icon name="receipt" /> {{ $order->isRequestOrigin() && $order->status === S::Pending ? 'Offer' : 'Invoice' }}</button>@endif
                @endunless
            </div>
            @if ($direct)
                <div class="wsbar__id"><b>{{ $isAdmin ? $order->customer->name : 'Architive' }}</b><span>Direct conversation</span></div>
                @if ($isAdmin)<button class="wscopy" type="button" data-copy="{{ $order->customerUrl() }}" title="Copy the link that opens this chat for the customer"><x-icon name="copy" /> <span data-copy-label>Copy chat link</span></button>@endif
            @else
            <div class="wsbar__id" title="{{ $order->number }} · {{ $order->title }}"><b>{{ $order->number }}</b><span>{{ $order->title }}</span></div>
            @endif
            @unless ($direct)<button class="wstoggle" type="button" data-ws-toggle aria-expanded="false" aria-controls="wsSide" title="Show or hide the order details (progress, request, due date, activity)">
                <svg class="wstoggle__svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M15 4v16"/><path class="wstoggle__fill" d="M15 4h3a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3h-3z" stroke="none" fill="currentColor"/></svg>
                <span class="wstoggle__txt"><span class="wstoggle__t wstoggle__t--show">Details</span><span class="wstoggle__t wstoggle__t--hide">Hide details</span></span>
                @if ($attention)<i class="wstoggle__dot" aria-hidden="true"></i><span class="sr-only">Something needs your attention</span>@endif
            </button>@endunless
        </div>

        <div class="tabpane" data-pane="chat">@include('portal.shared.chat')</div>
        @unless ($order->status->isLead())
            <div class="tabpane" data-pane="deliveries">@include('portal.shared.deliveries')</div>
            @if ($canBilling)<div class="tabpane" data-pane="invoice">
                @include('portal.shared.invoice')
                <p class="no-print" style="margin-top:.9rem;display:flex;justify-content:flex-end;gap:.5rem;flex-wrap:wrap">
                    @if ($isAdmin && \App\Services\Orders\InvoiceShare::canShare($order))
                        <button class="pbtn pbtn--primary pbtn--sm" type="button" data-share-open><x-icon name="send" /> Share</button>
                    @endif
                    <a class="pbtn {{ ($isAdmin && \App\Services\Orders\InvoiceShare::canShare($order)) ? 'pbtn--ghost' : 'pbtn--primary' }} pbtn--sm" href="{{ route('portal.orders.invoice', $order) }}"><x-icon name="download" /> Download PDF</a>
                    <button class="pbtn pbtn--ghost pbtn--sm" type="button" onclick="window.print()"><x-icon name="receipt" /> Print</button>
                </p>
            </div>@endif
        @endunless
    </div>

    @unless ($direct)
    <aside class="ws__side no-print" id="wsSide" aria-label="Order details">
        <div class="ws__side-head">
            <b>Order details</b>
            <button class="ws__close" type="button" data-ws-close aria-label="Hide the order details"><x-icon name="x" /></button>
        </div>
        <div class="ws__side-inner">
            <section class="pcard ws__order">
                <div class="ohead__num"><span>{{ $order->number }}</span><x-portal.badge :status="$order->status" /></div>
                <h2 class="ohead__title">{{ $order->title }}</h2>
                <div class="ohead__meta">
                    @if ($isAdmin)<span><x-icon name="user" /> @can('customers.view')<a class="plink" href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->name }}</a>@else{{ $order->customer->name }}@endcan @if ($canBilling)· {{ $order->customer->email }}@endif</span>@endif
                    @if ($canBilling)<span><x-icon name="dollar" /> {{ money($order->total_cents, $order->currency) }}</span>@endif
                    @if ($order->due_at)<span><x-icon name="calendar" /> Due <time data-dt="date" datetime="{{ $order->due_at->toIso8601String() }}">{{ $order->due_at->format('M j, Y') }}</time></span>@endif
                </div>
                @if ($order->status === S::Cancelled)
                    <div class="banner banner--red"><x-icon name="x" /> <span>This order was cancelled{{ $order->cancel_reason ? ': ' . $order->cancel_reason : '.' }}</span></div>
                @endif
                @unless ($coCustomer)<div class="ohead__actions no-print">
                    @include($isAdmin ? 'portal.admin.orders._head-actions' : 'portal.customer._head-actions', ['canBilling' => $canBilling])
                </div>@endunless
            </section>
            @if ($notesInSide && ! $coCustomer)
                <div class="ws__notes">@include($isAdmin ? 'portal.admin.orders._banners' : 'portal.customer._banners')</div>
            @endif
            @if ($order->status !== S::Cancelled)
                <section class="pcard">
                    <div class="pcard__head"><h2 class="pcard__title"><x-icon name="zap" /> Progress</h2></div>
                    <div class="pcard__body ws__steps">@include('portal.shared.stepper')</div>
                </section>
            @endif
            @include('portal.shared.summary')
            @include('portal.shared.timeline')
        </div>
    </aside>
    <div class="ws__scrim no-print" data-ws-close></div>
    @endunless
</div>
</div>

@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/portal-tasks.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/portal-checklist.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/portal-chat.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/portal-workspace.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset_v('assets/js/portal-tasks.js') }}"></script>
    <script src="{{ asset_v('assets/js/portal-checklist.js') }}"></script>
    <script src="{{ asset_v('assets/js/chat-core.js') }}"></script>
    <script src="{{ asset_v('assets/js/portal-workspace.js') }}"></script>
@endpush
