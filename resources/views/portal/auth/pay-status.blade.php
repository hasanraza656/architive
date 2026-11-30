@extends('portal.layouts.auth')
{{-- What the customer sees on a shared payment link when there is nothing to pay (or something went wrong), and after paying.
     Props: $order, $state = paid | thanks | confirming | cancelled | unavailable | error --}}
@section('title', 'Invoice ' . $order->number)

@section('art')
    <h2>Simple, secure <em>payment.</em></h2>
    <p>Card payments are handled by Stripe. Architive never sees or stores your card number.</p>
    <ul>
        <li><x-icon name="lock" /> Encrypted payment page hosted by Stripe</li>
        <li><x-icon name="receipt" /> A receipt is e-mailed to you after paying</li>
        <li><x-icon name="message" /> Questions? WhatsApp {{ config('site.phone_display') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $amount = money($order->total_cents, $order->currency);
        [$title, $text] = match ($state) {
            'thanks' => ['Payment <em>received</em>', 'Thank you! Your payment of ' . $amount . ' for invoice ' . $order->number . ' is confirmed and your order has started. A receipt is on its way to ' . $order->customer->email . '.'],
            'confirming' => ['Confirming your <em>payment</em>', 'Thank you. We are still waiting for the final confirmation from Stripe for invoice ' . $order->number . '. This usually takes a minute; you will get an e-mail as soon as it is confirmed. You do not need to pay again.'],
            'paid' => ['Already <em>paid</em>', 'Invoice ' . $order->number . ' (' . $amount . ') has already been paid. Thank you! Nothing more is needed.'],
            'cancelled' => ['Invoice <em>cancelled</em>', 'Invoice ' . $order->number . ' is no longer payable. If you think this is a mistake, please message us and we will help straight away.'],
            'error' => ['We could not open the <em>payment page</em>', 'Something went wrong on our side while opening the payment page for invoice ' . $order->number . '. Please try the link again in a minute, or message us and we will send you a new one.'],
            default => ['This invoice is not <em>available</em>', 'There is nothing to pay for this link right now. Please message us and we will help.'],
        };
    @endphp
    <div><h1>{!! $title !!}</h1></div>
    <p>{{ $text }}</p>

    @if ($state === 'error')
        <p><a class="pbtn pbtn--primary pbtn--lg pbtn--block" href="{{ url()->full() }}">Try again <x-icon name="refresh" /></a></p>
    @endif
    @if (in_array($state, ['thanks', 'paid', 'confirming'], true))
        <p><a class="pbtn pbtn--primary pbtn--lg pbtn--block" href="{{ route('customer.login', ['email' => $order->customer->email]) }}">Follow my order <x-icon name="arrow-right" /></a></p>
    @endif
@endsection

@section('links')
    <span>Need help? <a href="https://wa.me/{{ ltrim(config('site.phone'), '+') }}" rel="noopener">WhatsApp</a> · <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></span>
@endsection
