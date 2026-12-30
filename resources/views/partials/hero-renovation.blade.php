{{-- Home hero: the slim "New for 2027" renovations card, interior pictures only (client's choice). Shown once the service is public. Styles: assets/css/hero-reno.css --}}
@php
    $shots = [];
    foreach (['open-plan-residence-renovation', 'bathroom-renovation-layouts', 'recreation-lounge-renovation'] as $slug) {
        $case = \App\Support\RenovationCases::find($slug);
        $shots[] = [\App\Support\RenovationCases::img($case, 'hero'), $case['alt']];
    }
@endphp
@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/hero-reno.css') }}">
@endpush
<a class="hreno" href="{{ pu('renovations') }}">
    <span class="hreno__shots">
        @foreach ($shots as [$pic, $alt])
            <img src="{{ $pic['thumb'] }}" width="{{ $pic['w'] }}" height="{{ $pic['h'] }}" alt="{{ $loop->first ? $alt : '' }}" decoding="async">
        @endforeach
    </span>
    <span class="hreno__body">
        <span class="hreno__new">New for 2027</span>
        <strong class="hreno__title">Explore <em>Renovations</em></strong>
    </span>
    <span class="hreno__go" aria-hidden="true"><x-icon name="arrow-right" /></span>
</a>
