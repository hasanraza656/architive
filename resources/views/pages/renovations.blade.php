@extends('layouts.app')

{{-- Renovations service. Texts live here; form choices and upload rules in config/renovation.php; styles in renovations.css (form fields reuse permit.css). --}}
@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/permit.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/renovations.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/reno-case.css') }}">
@endpush

@section('content')
@php
    $hero = \App\Support\Portfolio::img('viz/kitchen-dining');
    $spaces = [
        ['kitchen', 'Kitchens', 'Layouts, cabinet elevations, millwork details and matching 3D visuals.', 'Plan my kitchen', '<path d="M8 40V14h32v26M6 25h36M19 25v15M31 25v15M13 14V7h8v7M30 14V8h9v6"/>'],
        ['bathroom', 'Bathrooms', 'Fixture planning, dimensioned plans, elevations and 3D visuals.', 'Plan my bathroom', '<path d="M7 25h35l-3 13H12L7 25ZM12 38v5m25-5v5M11 25V11a5 5 0 0 1 10 0v4M17 15h9"/>'],
        ['pantry', 'Pantries', 'Straightforward storage, shelving and detailed cabinetry layouts.', 'Plan my pantry', '<path d="M10 6h30v38H10zM10 18h30M10 31h30M15 12h19M15 25h19M15 38h19"/>'],
        ['deck', 'Decks', 'Plans, elevations, stairs, railings and permit-drawing support.', 'Plan my deck', '<path d="M5 26h38M9 26v17M38 26v17M8 26V12h31v14M13 12v14M21 12v14M30 12v14M8 10h31M17 43h13M17 36h13"/>'],
    ];
    $support = [
        ['ruler', 'Plan your space', 'Existing and proposed layouts drawn to your measurements, so you can compare options before anything is ordered.', ['Floor plans', 'Layout options']],
        ['eye', 'See the result', 'Realistic 3D visuals of the agreed layout, with your cabinets, finishes and lighting.', ['3D visuals', 'Finish options']],
        ['layers', 'Prepare the details', 'The drawings a cabinet maker or contractor needs to price and build the work.', ['Elevations', 'Cabinetry and millwork']],
        ['file-text', 'Prepare for submission', 'Permit-ready renovation drawing support. The required drawings and any local professional review, engineering or stamps are confirmed in your project scope. Approval is determined by the local authority.', ['Permit-drawing support']],
    ];
    $steps = [
        ['Send your information', 'Sketches, measurements, photos or existing drawings. Start with what you have.'],
        ['Receive your quote', 'You see the deliverables, timeline and revision allowance before any work begins.'],
        ['Review the work', 'Look through the drawings and visuals, and keep your comments together in one place.'],
        ['Receive your files', 'Final drawing sheets, visuals and editable files, as agreed in your scope.'],
    ];
    $faqs = [
        1 => ['q' => 'Can I start with a sketch or photographs?', 'a' => 'Yes. Send the information you have. We will identify any missing measurements or references before confirming the drawing scope.'],
        2 => ['q' => 'Do you work in AutoCAD and Rayon?', 'a' => 'Yes. Request AutoCAD drafting or editable Rayon layouts. Choose “Recommend for me” if you are unsure which suits your project. 3D visuals are scoped separately.'],
        3 => ['q' => 'Can you help with permit drawings?', 'a' => 'We provide permit-ready renovation drawing support. The required drawings and any local professional review, engineering or stamps are confirmed in your project scope. Approval is determined by the local authority.'],
        4 => ['q' => 'Can my contractor or homeowner join the project?', 'a' => 'Yes. Tell us who should be included and we can add them to your project conversation, so they can follow the messages and shared files. You stay in charge of the quotation and approvals.'],
    ];
@endphp
@include('partials.service-schema', ['svcName' => 'Renovation Drawings and 3D Visuals', 'svcType' => 'Renovation drafting and visualization',
    'svcDesc' => config('seo.pages')['renovations']['description'],
    'svcItems' => ['Kitchen renovation drawings', 'Bathroom renovation drawings', 'Pantry layouts and cabinetry details', 'Deck plans and elevations', 'Renovation 3D visuals', 'Permit-drawing support']])

{{-- HERO --}}
<section class="rn-hero">
    <div class="wrap">
        @include('partials.breadcrumbs')
        <div class="rn-hero__grid">
            <div class="rn-hero__text">
                <p class="eyebrow" data-reveal>Renovation drawings and visuals</p>
                <h1 class="rn-hero__title" data-split>Your renovation, <em>clearly planned.</em></h1>
                <p class="lead-p" data-reveal style="--d:.15s">Turn your sketches, measurements and ideas into accurate layouts, detailed drawings and realistic 3D visuals. AutoCAD and Rayon support for kitchens, bathrooms, extensions, living spaces and decks, for homeowners, developers and small firms in the United States and the United Kingdom.</p>
                <div class="rn-hero__cta" data-reveal style="--d:.22s">
                    <a class="btn-ay btn-ay--lg" href="#start" data-reno-start>Start My Renovation <x-icon name="arrow-right" /></a>
                    <a class="link-arrow" href="#case-studies">View case studies <x-icon name="arrow-down" /></a>
                </div>
                <ul class="rn-tags" data-reveal style="--d:.3s"><li>AutoCAD &amp; Rayon</li><li>For homeowners &amp; professionals</li></ul>
            </div>
            <div class="rn-hero__visual" data-reveal="right">
                <figure class="rn-hero__img">
                    <img src="{{ $hero['src'] }}" srcset="{{ $hero['thumb'] }} {{ $hero['tw'] }}w, {{ $hero['src'] }} {{ $hero['w'] }}w" sizes="(min-width: 992px) 50vw, 92vw" width="{{ $hero['w'] }}" height="{{ $hero['h'] }}"
                         alt="3D visual of a renovated kitchen with timber and white cabinets and a round dining table" fetchpriority="high" decoding="async">
                </figure>
                <div class="rn-plan">
                    <p class="rn-plan__top">Kitchen renovation <span>Proposed layout</span></p>
                    <svg viewBox="0 0 420 262" fill="none" role="img" aria-label="Illustrative kitchen floor plan">
                        <g stroke="currentColor" stroke-width="2">
                            <path pathLength="1" d="M40 235V30H375V235H290M40 235H135" stroke-width="7"/>
                            <path pathLength="1" d="M50 40H365V89H50Z"/>
                            <path pathLength="1" d="M50 40V165H100V89M310 89V165H365V89M105 40V89M160 40V89M220 40V89M280 40V89"/>
                            <rect class="rn-plan__island" pathLength="1" x="157" y="139" width="126" height="51"/>
                            <path pathLength="1" d="M157 155H283M199 155V190M241 155V190" stroke-width="1"/>
                            <rect pathLength="1" x="178" y="51" width="52" height="27" rx="4"/><path pathLength="1" d="M202 51V78"/>
                            <circle pathLength="1" cx="325" cy="53" r="8"/><circle pathLength="1" cx="350" cy="53" r="8"/><circle pathLength="1" cx="325" cy="75" r="8"/><circle pathLength="1" cx="350" cy="75" r="8"/>
                            <path pathLength="1" d="M50 118H100M310 118H365"/>
                            <circle pathLength="1" cx="179" cy="210" r="12"/><circle pathLength="1" cx="220" cy="210" r="12"/><circle pathLength="1" cx="261" cy="210" r="12"/>
                            <path pathLength="1" d="M40 10H375M40 5V16M375 5V16M397 30V235M392 30H403M392 235H403" stroke-width=".8"/>
                        </g>
                    </svg>
                    <p class="rn-plan__foot"><b>Architive</b> Illustrative only. Do not scale.</p>
                </div>
            </div>
        </div>
        <ul class="rn-strip" data-reveal>
            <li>Accurate layouts</li><li>Cabinetry &amp; millwork details</li><li>Realistic 3D visuals</li><li>Permit-drawing support</li>
        </ul>
    </div>
</section>

{{-- SPACES --}}
<section class="section" id="spaces" aria-labelledby="spaces-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>What we plan</p>
                <h2 class="display-h mb-0" id="spaces-h" data-split>Every space. <em>A considered plan.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 40ch">Choose your space and we will open the form with it already selected.</p>
        </div>
        <div class="rn-spaces">
            @foreach ($spaces as [$key, $name, $text, $cta, $path])
                <a class="rn-space" href="#start" data-reno-start="{{ $key }}" data-reveal style="--d: {{ $loop->index * .07 }}s">
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $path !!}</svg>
                    <h3>{{ $name }}</h3>
                    <p>{{ $text }}</p>
                    <span class="rn-space__cta">{{ $cta }} <x-icon name="arrow-right" /></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- SUPPORT OPTIONS --}}
<section class="section section--alt" aria-labelledby="support-h">
    <div class="wrap rn-support">
        <div class="rn-support__head">
            <p class="eyebrow" data-reveal>How we can help</p>
            <h2 class="display-h" id="support-h" data-split>Take only <em>what you need.</em></h2>
            <p class="lead-p" data-reveal>One layout, a full set of details, or both with 3D visuals. Your scope is agreed before we begin.</p>
        </div>
        <ul class="rn-support__list">
            @foreach ($support as [$icon, $title, $text, $tags])
                <li data-reveal style="--d: {{ $loop->index * .06 }}s">
                    <span class="rn-support__ic"><x-icon :name="$icon" /></span>
                    <div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                        <p class="rn-support__tags">@foreach ($tags as $t)<span>{{ $t }}</span>@endforeach</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- CASE STUDIES --}}
<section class="section" id="case-studies" aria-labelledby="cases-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Case studies</p>
                <h2 class="display-h mb-0" id="cases-h" data-split>From plan <em>to room.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 44ch">Renovation and extension concepts: plans, before photos, 3D visuals and materials, kept together.</p>
        </div>
        <div class="rc-grid rc-grid--lead">
            @foreach ($cases as $slug => $case)
                @include('partials.reno-card', ['slug' => $slug, 'case' => $case, 'sizes' => $loop->first ? '(min-width: 992px) 660px, 92vw' : null])
            @endforeach
        </div>
    </div>
</section>

{{-- SELECTED WORK --}}
<section class="section section--alt" id="projects" aria-labelledby="projects-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Drawings and visuals</p>
                <h2 class="display-h mb-0" id="projects-h" data-split>From drawing <em>to finished view.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 44ch">Residential drawings and visuals from our studio. Client details are left out.</p>
        </div>
        <article class="rn-work rn-work--wide" data-reveal>
            <a class="rn-work__media" href="{{ $work['kitchen']['src'] }}" data-lightbox="reno" data-title="Kitchen, drawing and visual" data-alt="Kitchen visual shown beside its plan and cabinet elevation" aria-label="Enlarge: kitchen, drawing and visual">
                <img src="{{ $work['kitchen']['src'] }}" srcset="{{ $work['kitchen']['thumb'] }} 800w, {{ $work['kitchen']['src'] }} 1600w" sizes="(min-width: 992px) 700px, 92vw" width="{{ $work['kitchen']['w'] }}" height="{{ $work['kitchen']['h'] }}" alt="White kitchen with a black island shown beside its dimensioned plan and cabinet elevation" loading="lazy" decoding="async">
            </a>
            <div class="rn-work__body">
                <p class="rn-work__meta">Kitchen</p>
                <h3>The visual and the drawings, side by side</h3>
                <p>The cabinet runs, ovens and island in the 3D visual follow the plan and elevation next to it.</p>
            </div>
        </article>
        <div class="rn-works">
            <article class="rn-work" data-reveal>
                <x-compare label-a="Markup" label-b="CAD" ratio="1100 / 820" aria="Drag to compare the marked-up plans with the finished CAD plans">
                    <x-slot:a><img src="{{ $markup['a']['src'] }}" width="1100" height="1104" alt="{{ $markup['altA'] }}" loading="lazy" decoding="async"></x-slot:a>
                    <x-slot:b><img src="{{ $markup['b']['src'] }}" width="1100" height="1104" alt="{{ $markup['altB'] }}" loading="lazy" decoding="async"></x-slot:b>
                </x-compare>
                <div class="rn-work__body">
                    <p class="rn-work__meta">Home layout</p>
                    <h3>From a marked-up plan to clean CAD</h3>
                    <p>The client marked the changes. We redrew both levels with dimensions. Drag the handle to compare.</p>
                </div>
            </article>
            <article class="rn-work" data-reveal style="--d:.1s">
                <a class="rn-work__media" href="{{ $work['patio']['src'] }}" data-lightbox="reno" data-title="Covered patio and deck" data-alt="Rear of a single-storey house with a covered timber patio" aria-label="Enlarge: covered patio and deck">
                    <img src="{{ $work['patio']['src'] }}" srcset="{{ $work['patio']['thumb'] }} 800w, {{ $work['patio']['src'] }} 1600w" sizes="(min-width: 992px) 560px, 92vw" width="{{ $work['patio']['w'] }}" height="{{ $work['patio']['h'] }}" alt="3D visual of a single-storey house with a covered timber patio, deck and stone chimney" loading="lazy" decoding="async">
                </a>
                <div class="rn-work__body">
                    <p class="rn-work__meta">Deck and patio</p>
                    <h3>Outdoor space, seen before it is built</h3>
                    <p>A 3D visual of the covered patio, deck and rear of the house.</p>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- HOW IT WORKS --}}
<section class="section section--dark rn-process" id="process" aria-labelledby="process-h">
    <div class="wrap">
        <p class="eyebrow eyebrow--light" data-reveal>How it works</p>
        <h2 class="display-h display-h--light" id="process-h" data-split>Four clear steps, <em>from brief to delivery.</em></h2>
        <ol class="rn-steps">
            @foreach ($steps as [$title, $text])
                <li data-reveal style="--d: {{ $loop->index * .08 }}s"><span>0{{ $loop->iteration }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
            @endforeach
        </ol>
    </div>
</section>

{{-- SHARED PROJECT SPACE --}}
<section class="section" aria-labelledby="space-h">
    <div class="wrap rn-portal">
        <div>
            <p class="eyebrow" data-reveal>One shared project space</p>
            <h2 class="display-h" id="space-h" data-split>Your project, <em>in good order.</em></h2>
            <p class="lead-p" data-reveal>Every enquiry gets its own private space. Follow progress, open your files and talk to the team in one place.</p>
            <ul class="check-list" data-reveal>
                <li><x-icon name="check" /> See what stage your project is at</li>
                <li><x-icon name="check" /> Keep drawings, visuals and messages together</li>
                <li><x-icon name="check" /> Have your contractor or homeowner added to the conversation</li>
                <li><x-icon name="check" /> Sign in with a code sent to your email, no password</li>
            </ul>
            <a class="link-arrow" href="{{ route('customer.login') }}">Already a client? Sign in <x-icon name="arrow-right" /></a>
        </div>
        <div class="rn-mock" data-reveal="right" role="img" aria-label="Example of a project space showing progress, files and a message">
            <div class="rn-mock__bar"><b>Kitchen renovation</b><span>Example</span></div>
            <ol class="rn-mock__steps"><li class="is-done">Request</li><li class="is-done">Quote</li><li class="is-now">Review</li><li>Files</li></ol>
            <div class="rn-mock__file"><x-icon name="file-text" /><span>Kitchen layout, option A<small>PDF drawing</small></span></div>
            <div class="rn-mock__file"><x-icon name="image" /><span>Kitchen visual, view 1<small>JPG image</small></span></div>
            <p class="rn-mock__msg">Can we make the island a little longer?</p>
            <p class="rn-mock__msg is-team">Yes. We will update the plan and send you the new version here.</p>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="section section--alt" aria-labelledby="faq-h">
    <div class="wrap wrap--narrow">
        <p class="eyebrow" data-reveal>Before you start</p>
        <h2 class="display-h" id="faq-h" data-split>A little <em>more detail.</em></h2>
        @include('partials.faq-list', ['items' => $faqs, 'uid' => 'faq-reno'])
    </div>
</section>

{{-- FORM --}}
<section class="section rn-start" id="start" aria-labelledby="start-h">
    <div class="wrap pr-narrow">
        <p class="eyebrow">Start My Renovation</p>
        <h2 class="display-h" id="start-h">Have a renovation in mind? <em>Send us what you have.</em></h2>
        <noscript><p class="lead-p">This form needs JavaScript. You can also write to <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p></noscript>

        <div class="pr-progress" id="rn-progress" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="pr-stepname" id="rn-stepname" aria-live="polite"></div>

        <form id="rn-form" class="pr-card" data-attribution action="{{ route('renovations.send') }}" method="post" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            {{-- STEP 1 --}}
            <section data-step="1">
                <h3 class="pr-h" tabindex="-1">You and your project</h3>
                <p class="pr-sub">Fields marked * are needed. The rest is optional.</p>
                <fieldset class="pr-fs">
                    <legend class="pr-l">What are you renovating? *</legend>
                    <div class="pr-opts rn-opts4">
                        @foreach ($cfg['types'] as $v => $label)<label class="pr-opt"><input type="radio" name="type" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach
                    </div>
                </fieldset>
                <fieldset class="pr-fs">
                    <legend class="pr-l">I am a *</legend>
                    <div class="pr-opts rn-opts4">
                        @foreach ($cfg['roles'] as $v => $label)<label class="pr-opt"><input type="radio" name="role" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach
                    </div>
                </fieldset>
                <div class="pr-row">
                    <div><label class="pr-l" for="rn-name">Your name *</label><input type="text" id="rn-name" name="name" class="pr-input" maxlength="120" autocomplete="name"></div>
                    <div><label class="pr-l" for="rn-email">Email *</label><input type="email" id="rn-email" name="email" class="pr-input" maxlength="160" autocomplete="email"></div>
                    <div><label class="pr-l" for="rn-phone">Phone <span class="pr-hint">(optional)</span></label><input type="tel" id="rn-phone" name="phone" class="pr-input" maxlength="40" autocomplete="tel"></div>
                    <div><label class="pr-l" for="rn-company">Company <span class="pr-hint">(optional)</span></label><input type="text" id="rn-company" name="company" class="pr-input" maxlength="160" autocomplete="organization"></div>
                    <div><label class="pr-l" for="rn-country">Country *</label>
                        <select id="rn-country" name="country" class="pr-input" autocomplete="country-name">
                            <option value="">Select</option>
                            <optgroup label="Most common">@foreach (['United States', 'Canada', 'United Kingdom', 'Australia', 'Germany'] as $cn)<option value="{{ $cn }}">{{ $cn }}</option>@endforeach</optgroup>
                            <optgroup label="All countries">@foreach ($countries as $cn)<option value="{{ $cn }}">{{ $cn }}</option>@endforeach</optgroup>
                        </select></div>
                    <div><label class="pr-l" for="rn-state">State or region <span class="pr-hint" id="rn-statehint">(optional)</span></label><input type="text" id="rn-state" name="state" class="pr-input" maxlength="80" autocomplete="address-level1"></div>
                    <div><label class="pr-l" for="rn-city">City *</label><input type="text" id="rn-city" name="city" class="pr-input" maxlength="120" autocomplete="address-level2"></div>
                    <div><label class="pr-l" for="rn-deadline">Desired date <span class="pr-hint">(optional)</span></label><input type="date" id="rn-deadline" name="deadline" class="pr-input"></div>
                </div>
                <p class="pr-err" data-err="1" role="alert"></p>
            </section>

            {{-- STEP 2 --}}
            <section data-step="2" hidden>
                <h3 class="pr-h" tabindex="-1">What you need</h3>
                <p class="pr-sub">A rough idea is enough. We will ask if something is missing.</p>
                <fieldset class="pr-fs">
                    <legend class="pr-l">Support needed * <span class="pr-hint">(choose all that apply)</span></legend>
                    <div class="pr-opts">
                        @foreach ($cfg['support'] as $v => $label)<label class="pr-opt"><input type="checkbox" name="support[]" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach
                    </div>
                </fieldset>
                <div><label class="pr-l" for="rn-desc">Tell us about the renovation *</label>
                    <textarea id="rn-desc" name="description" class="pr-input" maxlength="3000" rows="5" placeholder="What is there now, and what would you like to change?"></textarea></div>

                <div class="rn-cond" data-when="room">
                    <fieldset class="pr-fs mb-0">
                        <legend class="pr-l">Do you have the existing dimensions and fixture or appliance details? <span class="pr-hint">(optional)</span></legend>
                        <div class="pr-opts rn-opts3">@foreach ($cfg['details_available'] as $v => $label)<label class="pr-opt"><input type="radio" name="details_available" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach</div>
                    </fieldset>
                </div>
                <div class="rn-cond" data-when="deck" hidden>
                    <fieldset class="pr-fs">
                        <legend class="pr-l">What kind of deck work is it? <span class="pr-hint">(optional)</span></legend>
                        <div class="pr-opts rn-opts3">@foreach ($cfg['deck_work'] as $v => $label)<label class="pr-opt"><input type="radio" name="deck_work" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach</div>
                    </fieldset>
                    <fieldset class="pr-fs mb-0">
                        <legend class="pr-l">Do you have a survey or existing plan? <span class="pr-hint">(optional)</span></legend>
                        <div class="pr-opts rn-opts3"><label class="pr-opt"><input type="radio" name="deck_plan" value="yes"><span>Yes</span></label><label class="pr-opt"><input type="radio" name="deck_plan" value="no"><span>No</span></label></div>
                    </fieldset>
                </div>
                <div class="rn-cond" data-when="permit" hidden>
                    <p class="pr-l">About the permit</p>
                    <div class="pr-row">
                        <div><label class="pr-l" for="rn-auth">City or county office <span class="pr-hint">(if known)</span></label><input type="text" id="rn-auth" name="permit_authority" class="pr-input" maxlength="120"></div>
                        <div><label class="pr-l" for="rn-stage">Application stage <span class="pr-hint">(optional)</span></label>
                            <select id="rn-stage" name="permit_stage" class="pr-input"><option value="">Select</option>@foreach ($cfg['permit_stage'] as $v => $label)<option value="{{ $v }}">{{ $label }}</option>@endforeach</select></div>
                    </div>
                    <div class="pr-gap"><label class="pr-l" for="rn-pnotes">Existing comments or local professional requirements <span class="pr-hint">(optional)</span></label>
                        <textarea id="rn-pnotes" name="permit_notes" class="pr-input" maxlength="1000" rows="3"></textarea></div>
                    <p class="rn-small">Any local professional review, engineering or stamps are confirmed in your project scope. Approval is determined by the local authority.</p>
                </div>

                <div class="pr-row pr-gap-lg">
                    <div><label class="pr-l" for="rn-area">Approximate area <span class="pr-hint">(optional)</span></label>
                        <div class="rn-join"><input type="number" id="rn-area" name="area" class="pr-input" min="1" max="100000" step="any" inputmode="decimal"><select name="area_unit" class="pr-input" aria-label="Area unit">@foreach ($cfg['area_units'] as $v => $label)<option value="{{ $v }}">{{ $label }}</option>@endforeach</select></div></div>
                    <div><label class="pr-l" for="rn-budget">Budget range <span class="pr-hint">(optional)</span></label><input type="text" id="rn-budget" name="budget" class="pr-input" maxlength="80" autocomplete="off"></div>
                </div>
                <fieldset class="pr-fs pr-gap-lg mb-0">
                    <legend class="pr-l">Which editable file would you like?</legend>
                    <div class="pr-opts rn-opts3">@foreach ($cfg['editable'] as $v => $label)<label class="pr-opt"><input type="radio" name="editable" value="{{ $v }}" @checked($v === 'recommend')><span>{{ $label }}</span></label>@endforeach</div>
                </fieldset>
                <p class="pr-err" data-err="2" role="alert"></p>
            </section>

            {{-- STEP 3 --}}
            <section data-step="3" hidden>
                <h3 class="pr-h" tabindex="-1">Your files</h3>
                <p class="pr-sub">Optional. Photos and sketches help us quote faster, and you can also send them later.</p>
                <label class="pr-drop" id="rn-drop" for="rn-filein">
                    <b>Drop files here or browse</b>
                    <small>PDF, JPG, PNG or DWG. Up to {{ $cfg['max_files'] }} files, {{ $cfg['max_file_mb'] }} MB each.</small>
                    <input type="file" id="rn-filein" multiple accept=".pdf,.jpg,.jpeg,.png,.dwg">
                </label>
                <ul class="pr-files" id="rn-filelist"></ul>
                <fieldset class="pr-fs pr-gap-lg">
                    <legend class="pr-l">Do you have measurements? <span class="pr-hint">(optional)</span></legend>
                    <div class="pr-opts rn-opts3">@foreach ($cfg['measured'] as $v => $label)<label class="pr-opt"><input type="radio" name="measured" value="{{ $v }}"><span>{{ $label }}</span></label>@endforeach</div>
                </fieldset>
                <div><label class="pr-l" for="rn-link">Link to more files or ideas <span class="pr-hint">(optional)</span></label>
                    <input type="url" id="rn-link" name="link" class="pr-input" maxlength="300" placeholder="https://" autocomplete="off"></div>
                <label class="pr-check pr-gap-lg"><input type="checkbox" id="rn-consent" name="consent" value="1"><span>I agree that Architive may store my details and files to review this enquiry and contact me about it. See the <a href="{{ pu('privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>. *</span></label>
                @if ($captchaKey)
                    <div class="captcha pr-captcha">
                        <div data-captcha data-sitekey="{{ $captchaKey }}" aria-label="Security check"></div>
                        <p class="pr-err" data-err-for="captcha" role="alert"></p>
                    </div>
                @endif
                <div class="rn-up" id="rn-up" hidden><div class="rn-up__bar"><i></i></div><p id="rn-uptxt" aria-live="polite"></p></div>
                <p class="pr-err" data-err="3" role="alert"></p>
            </section>

            {{-- DONE --}}
            <section id="rn-done" class="pr-done" hidden>
                <div class="pr-tick" aria-hidden="true">✓</div>
                <h3 class="pr-h" tabindex="-1">Enquiry received</h3>
                <p class="pr-sub" id="rn-donemsg"></p>
                <div class="pr-doneact"><a class="btn-ay" id="rn-portal" href="{{ route('customer.login') }}">Follow my request <x-icon name="arrow-right" /></a></div>
            </section>

            <div class="pr-nav" id="rn-nav">
                <button type="button" class="btn-ay btn-ay--ghost" id="rn-back">Back</button>
                <button type="button" class="btn-ay" id="rn-next">Continue</button>
            </div>
        </form>
        <p class="pr-foot">Your files are stored privately and used to prepare your quotation. Prefer email? Write to <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>
    </div>
</section>
<script type="application/json" id="rn-config">@json($js)</script>
@endsection

@push('scripts')
    <script src="{{ asset_v('assets/js/renovations.js') }}" defer></script>
@endpush
