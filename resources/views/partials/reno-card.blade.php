{{-- Renovation case study card. Props: $slug, $case, $sizes (optional). Styles: assets/css/reno-case.css --}}
@php $card = \App\Support\RenovationCases::img($case, 'card'); @endphp
<a class="rc-card" href="{{ pu('renovations.case', ['slug' => $slug]) }}">
    <span class="rc-card__img"><img src="{{ $card['thumb'] }}" srcset="{{ $card['thumb'] }} {{ $card['tw'] }}w, {{ $card['src'] }} {{ $card['w'] }}w" sizes="{{ $sizes ?? '(min-width: 992px) 380px, (min-width: 640px) 46vw, 92vw' }}"
        width="{{ $card['w'] }}" height="{{ $card['h'] }}" alt="{{ $case['alt'] }}" loading="lazy" decoding="async"></span>
    <span class="rc-card__kind">{{ $case['kind'] }}</span>
    <strong class="rc-card__title">{{ $case['title'] }}</strong>
    <span class="rc-card__lead">{{ $case['lead'] }}</span>
    <span class="rc-card__go">View case study <x-icon name="arrow-right" /></span>
</a>
