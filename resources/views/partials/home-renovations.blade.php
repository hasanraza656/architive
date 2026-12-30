{{-- Home: renovations, with three of the case studies. --}}
@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/reno-case.css') }}">
@endpush
@php $cases = \App\Support\RenovationCases::all(); @endphp
<section class="section" id="renovations" aria-labelledby="reno-title">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Renovations</p>
                <h2 class="display-h mb-2" id="reno-title" data-split>Your renovation, <em>clearly planned.</em></h2>
                <p class="lead-p mb-0" data-reveal style="--d:.12s">Plans, drawings and 3D visuals for homeowners, developers and small firms in the United States and the United Kingdom.</p>
            </div>
            <a class="btn-ay" href="{{ pu('renovations') }}" data-reveal>Explore renovations <x-icon name="arrow-right" /></a>
        </div>
        <div class="rc-grid">
            @foreach (['open-plan-residence-renovation', 'rear-extension-kitchen-snug', 'glazed-side-return-extension'] as $slug)
                <div data-reveal style="--d: {{ $loop->index * .08 }}s">@include('partials.reno-card', ['slug' => $slug, 'case' => $cases[$slug]])</div>
            @endforeach
        </div>
    </div>
</section>
