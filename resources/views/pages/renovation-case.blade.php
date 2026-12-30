@extends('layouts.app')

{{-- One renovation case study. Texts and picture order: app/Support/RenovationCases.php --}}
@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/reno-case.css') }}">
@endpush

@section('content')
@php
    use App\Support\RenovationCases;
    $hero = RenovationCases::img($case, 'hero');
    $materials = RenovationCases::img($case, 'materials');
    $slugs = array_keys($cases);
    $i = array_search($slug, $slugs);
    $prevSlug = $slugs[($i + count($slugs) - 1) % count($slugs)];
    $nextSlug = $slugs[($i + 1) % count($slugs)];
    $canonical = rtrim(url()->current(), '/') . '/';
    $start = pu('renovations', [], ['project' => $case['space']]) . '#start';
@endphp
@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        '@id' => $canonical . '#case',
        'name' => rtrim($case['title'], '.'),
        'headline' => rtrim($case['title'], '.'),
        'description' => $case['seo'][1],
        'url' => $canonical,
        'image' => $hero['src'],
        'genre' => $case['kind'],
        'creator' => ['@id' => url('/') . '/#organization'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

<header class="rc-head">
    <div class="wrap">
        @include('partials.breadcrumbs')
        <div class="rc-head__grid">
            <div>
                <p class="eyebrow" data-reveal>{{ $case['kind'] }}</p>
                <h1 class="rc-head__title" data-split>{{ $case['title'] }}</h1>
            </div>
            <p class="rc-head__lead" data-reveal style="--d:.12s">{{ $case['lead'] }}</p>
        </div>
        <dl class="rc-facts" data-reveal style="--d:.18s">
            @foreach ($case['facts'] as $k => $v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach
        </dl>
    </div>
</header>

<figure class="wrap wrap--wide rc-hero">
    <a href="{{ $hero['src'] }}" data-lightbox="reno-case" data-title="{{ rtrim($case['title'], '.') }}" data-alt="{{ $case['alt'] }}" aria-label="Enlarge the main visual">
        <img src="{{ $hero['src'] }}" srcset="{{ $hero['thumb'] }} {{ $hero['tw'] }}w, {{ $hero['src'] }} {{ $hero['w'] }}w" sizes="(min-width: 1380px) 1320px, 96vw"
             width="{{ $hero['w'] }}" height="{{ $hero['h'] }}" alt="{{ $case['alt'] }}" fetchpriority="high" decoding="async">
    </a>
</figure>

@foreach ($case['blocks'] as $block)
    <section class="rc-block" aria-labelledby="rc-{{ $loop->index }}">
        <div class="wrap">
            <div class="rc-block__head">
                <h2 id="rc-{{ $loop->index }}" data-reveal>{{ $block['title'] }}</h2>
                <p data-reveal style="--d:.08s">{{ $block['text'] }}</p>
            </div>

            @if (! empty($block['options']))
                <div class="rc-options">
                    @foreach ($block['options'] as [$label, $visual, $plan])
                        <div class="rc-option" data-reveal style="--d: {{ $loop->index * .07 }}s">
                            <h3>{{ $label }}</h3>
                            @foreach ([$visual, $plan] as [$name, $alt])
                                @php $p = RenovationCases::img($case, $name); @endphp
                                <a class="rc-pic {{ $loop->last ? 'rc-pic--plan' : '' }}" href="{{ $p['src'] }}" data-lightbox="reno-case" data-title="{{ $label }}" data-alt="{{ $alt }}">
                                    <img src="{{ $p['thumb'] }}" width="{{ $p['tw'] }}" height="{{ $p['th'] }}" alt="{{ $alt }}" loading="lazy" decoding="async">
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @else
                @foreach ($block['rows'] as $row)
                    @php
                        $pics = array_map(fn ($r) => [RenovationCases::img($case, $r[0]), $r[1], $r[2]], $row);
                        $ratio = array_sum(array_map(fn ($p) => $p[0]['w'] / $p[0]['h'], $pics));
                    @endphp
                    {{-- pictures in a row share one height and are never cropped; a tall row is narrowed so it stays on screen --}}
                    <div class="rc-row" style="--max: {{ max(360, min(1160, (int) round($ratio * 700))) }}px">
                        @foreach ($pics as [$p, $caption, $alt])
                            <figure style="--r: {{ round($p['w'] / $p['h'], 4) }}" data-reveal>
                                <a class="rc-pic" href="{{ $p['src'] }}" data-lightbox="reno-case" data-title="{{ $caption }}" data-alt="{{ $alt }}">
                                    <img src="{{ $p['thumb'] }}" srcset="{{ $p['thumb'] }} {{ $p['tw'] }}w, {{ $p['src'] }} {{ $p['w'] }}w" sizes="(min-width: 768px) {{ count($pics) > 1 ? '50vw' : '90vw' }}, 92vw"
                                         width="{{ $p['w'] }}" height="{{ $p['h'] }}" alt="{{ $alt }}" loading="lazy" decoding="async">
                                </a>
                                <figcaption>{{ $caption }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </div>
    </section>
@endforeach

<section class="rc-block" aria-labelledby="rc-materials">
    <div class="wrap">
        <div class="rc-block__head">
            <h2 id="rc-materials" data-reveal>Materials</h2>
            <p data-reveal style="--d:.08s">The palette behind the visuals.</p>
        </div>
        <img class="rc-materials" src="{{ $materials['src'] }}" width="{{ $materials['w'] }}" height="{{ $materials['h'] }}" alt="Material samples used in this concept" loading="lazy" decoding="async" data-reveal>
        <p class="rc-note">Concept study. 3D visuals are illustrative and the drawings are not for construction. Client details are left out.</p>
    </div>
</section>

<section class="section section--alt" aria-labelledby="rc-more">
    <div class="wrap">
        <div class="section-head">
            <h2 class="display-h display-h--sm mb-0" id="rc-more">More case studies</h2>
            <a class="link-arrow" href="{{ pu('renovations') }}#case-studies">All renovation work <x-icon name="arrow-right" /></a>
        </div>
        <div class="rc-grid">
            @foreach ([1, 2, 3] as $step)
                @php $s = $slugs[($i + $step) % count($slugs)]; @endphp
                @include('partials.reno-card', ['slug' => $s, 'case' => $cases[$s]])
            @endforeach
        </div>
        <nav class="pager rc-pager" aria-label="Previous and next case study">
            <a href="{{ pu('renovations.case', ['slug' => $prevSlug]) }}" class="pager__a" rel="prev"><span class="pager__k"><x-icon name="arrow-left" /> Previous</span><strong>{{ rtrim($cases[$prevSlug]['title'], '.') }}</strong></a>
            <a href="{{ pu('renovations') }}#case-studies" class="pager__all" aria-label="All renovation case studies"><x-icon name="layers" /></a>
            <a href="{{ pu('renovations.case', ['slug' => $nextSlug]) }}" class="pager__a pager__a--r" rel="next"><span class="pager__k">Next <x-icon name="arrow-right" /></span><strong>{{ rtrim($cases[$nextSlug]['title'], '.') }}</strong></a>
        </nav>
    </div>
</section>

@include('partials.cta-band', ['title' => 'Planning something <em>like this?</em>', 'text' => 'Send sketches, measurements or photos. We will confirm the scope and quotation before any work begins.', 'cta' => 'Start My Renovation', 'ctaUrl' => $start])
@endsection
