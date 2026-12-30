@extends('layouts.app', ['overlay' => true])

{{-- Renovations service. Texts live here; form choices and upload rules in config/renovation.php; styles in renovations.css (form fields reuse permit.css). --}}
@push('head')
    <link rel="stylesheet" href="{{ asset_v('assets/css/permit.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/renovations.css') }}">
@endpush

@section('content')
@php
    // the top slideshow: [case study, short label]
    $slides = [
        ['open-plan-residence-renovation', 'Open-plan living', 'open'],
        ['gabled-facade-exterior-renovation', 'Facade and pavilion', 'facade'],
        ['rear-extension-kitchen-snug', 'Rear extension', 'rear'],
        ['bathroom-renovation-layouts', 'Bathroom', 'bath'],
    ];
    $points = [['ruler', 'Accurate layouts'], ['layers', 'Cabinetry & millwork details'], ['eye', 'Realistic 3D visuals'], ['file-text', 'Permit-drawing support']];
    $who = [
        ['Homeowners', 'See your new space before you spend on it.'],
        ['Contractors', 'Clear drawings to price and build from.'],
        ['Small companies', 'Your extra drafting and 3D team, when you need one.'],
    ];
    // order and size of the case study gallery
    $gallery = [
        'recreation-lounge-renovation' => 'is-a', 'glazed-side-return-extension' => 'is-b',
        'open-plan-residence-renovation' => 'is-c', 'bathroom-renovation-layouts' => 'is-c', 'kitchen-living-rear-extension' => 'is-c',
        'rear-extension-kitchen-snug' => 'is-d', 'gabled-facade-exterior-renovation' => 'is-e',
    ];
    $bath = $cases['bathroom-renovation-layouts'];
    $options = $bath['blocks'][0]['options'];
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

{{-- HERO: full-screen slideshow --}}
<section class="rn-hero" data-rn-show aria-roledescription="carousel" aria-label="Renovation concepts">
    <div class="rn-hero__slides">
        @foreach ($slides as [$slug, $label, $crop])
            @php $case = $cases[$slug]; $pic = \App\Support\RenovationCases::img($case, 'hero'); @endphp
            <div class="rn-slide rn-slide--{{ $crop }}{{ $loop->first ? ' is-on' : '' }}" data-slide>
                <img src="{{ $pic['src'] }}" srcset="{{ $pic['thumb'] }} {{ $pic['tw'] }}w, {{ $pic['src'] }} {{ $pic['w'] }}w" sizes="100vw" width="{{ $pic['w'] }}" height="{{ $pic['h'] }}"
                     alt="{{ $case['alt'] }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
            </div>
        @endforeach
    </div>
    <div class="rn-hero__shade" aria-hidden="true"></div>

    <div class="wrap rn-hero__inner">
        @include('partials.breadcrumbs')
        <div class="rn-hero__text">
            <p class="eyebrow eyebrow--light" data-reveal>New for 2027 · Renovations</p>
            <h1 class="rn-hero__title" data-split>Your renovation, <em>clearly planned.</em></h1>
            <p class="rn-hero__lead" data-reveal style="--d:.15s">Layouts, drawings and 3D visuals for homeowners, contractors and small companies.</p>
            <a class="btn-ay btn-ay--lg" href="#start" data-reno-start data-reveal style="--d:.22s">Start My Renovation <x-icon name="arrow-right" /></a>
        </div>

        <div class="rn-reel">
            <ul class="rn-reel__list">
                @foreach ($slides as [$slug, $label])
                    @php $thumb = \App\Support\RenovationCases::img($cases[$slug], 'card'); @endphp
                    <li>
                        <button type="button" class="rn-reel__btn{{ $loop->first ? ' is-on' : '' }}" data-go="{{ $loop->index }}" aria-label="Show slide {{ $loop->iteration }}: {{ $label }}" @if ($loop->first) aria-current="true" @endif>
                            <img src="{{ $thumb['thumb'] }}" alt="" width="96" height="64" loading="lazy" decoding="async">
                            <span>{{ $label }}</span><i aria-hidden="true"></i>
                        </button>
                    </li>
                @endforeach
            </ul>
            <p class="rn-reel__note">Renovation concepts
                <button type="button" class="rn-reel__pause" data-pause aria-pressed="false">Pause</button></p>
        </div>
    </div>
</section>

{{-- FOUR POINTS --}}
<div class="rn-points">
    <ul class="wrap rn-points__list">
        @foreach ($points as [$icon, $text])
            <li data-reveal style="--d: {{ $loop->index * .07 }}s"><span><x-icon :name="$icon" /></span>{{ $text }}</li>
        @endforeach
    </ul>
</div>

{{-- WHO WE HELP --}}
<section class="section rn-who" aria-labelledby="who-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Who we help</p>
                <h2 class="display-h mb-0" id="who-h" data-split>Big ideas, <em>any size of team.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 40ch">Kitchens, bathrooms, pantries, decks, extensions and living spaces, in the US and the UK.</p>
        </div>
        <ul class="rn-who__list">
            @foreach ($who as [$name, $text])
                <li data-reveal style="--d: {{ $loop->index * .08 }}s">
                    <span aria-hidden="true">0{{ $loop->iteration }}</span>
                    <h3>{{ $name }}</h3>
                    <p>{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- CASE STUDIES --}}
<section class="section section--alt" id="case-studies" aria-labelledby="cases-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Renovation concepts</p>
                <h2 class="display-h mb-0" id="cases-h" data-split>From plan <em>to room.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 36ch">Open any project to see its plans, visuals and materials.</p>
        </div>
        <div class="rn-gallery">
            @foreach ($gallery as $slug => $size)
                @php $case = $cases[$slug]; $pic = \App\Support\RenovationCases::img($case, 'card'); @endphp
                <a class="rn-tile {{ $size }}" href="{{ pu('renovations.case', ['slug' => $slug]) }}" data-reveal>
                    <img src="{{ $pic['thumb'] }}" srcset="{{ $pic['thumb'] }} {{ $pic['tw'] }}w, {{ $pic['src'] }} {{ $pic['w'] }}w" sizes="(min-width: 992px) 640px, 92vw" width="{{ $pic['w'] }}" height="{{ $pic['h'] }}" alt="{{ $case['alt'] }}" loading="lazy" decoding="async">
                    <span class="rn-tile__body">
                        <span class="rn-tile__kind">{{ $case['kind'] }}</span>
                        <strong>{{ $case['title'] }}</strong>
                        <span class="rn-tile__go">View project <x-icon name="arrow-right" /></span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- THREE LAYOUTS, ONE ROOM --}}
<section class="section section--dark rn-pick" aria-labelledby="pick-h" data-rn-pick>
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow--light" data-reveal>Try it</p>
                <h2 class="display-h display-h--light mb-0" id="pick-h" data-split>One bathroom, <em>three layouts.</em></h2>
            </div>
            <div class="rn-pick__tabs" role="group" aria-label="Choose a layout">
                @foreach ($options as [$label])
                    <button type="button" data-tab="{{ $loop->index }}" class="{{ $loop->first ? 'is-on' : '' }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        @foreach ($options as [$label, $view, $plan])
            @php $v = \App\Support\RenovationCases::img($bath, $view[0]); $p = \App\Support\RenovationCases::img($bath, $plan[0]); @endphp
            <div class="rn-pick__pane{{ $loop->first ? ' is-on' : '' }}" data-pane="{{ $loop->index }}">
                <figure class="rn-pick__view">
                    <img src="{{ $v['src'] }}" srcset="{{ $v['thumb'] }} {{ $v['tw'] }}w, {{ $v['src'] }} {{ $v['w'] }}w" sizes="(min-width: 992px) 760px, 92vw" width="{{ $v['w'] }}" height="{{ $v['h'] }}" alt="{{ $view[1] }}" loading="lazy" decoding="async">
                    <figcaption>{{ $label }} · 3D view</figcaption>
                </figure>
                <figure class="rn-pick__plan">
                    <img src="{{ $p['thumb'] }}" width="{{ $p['w'] }}" height="{{ $p['h'] }}" alt="{{ $plan[1] }}" loading="lazy" decoding="async">
                    <figcaption>{{ $label }} · floor plan</figcaption>
                </figure>
            </div>
        @endforeach
        <p class="rn-pick__note">A renovation concept. Compare layouts before anything is built.</p>
    </div>
</section>

{{-- SELECTED WORK --}}
<section class="section" id="projects" aria-labelledby="projects-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>From our studio</p>
                <h2 class="display-h mb-0" id="projects-h" data-split>From drawing <em>to finished view.</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 44ch">Residential drawings and visuals. Client details are left out.</p>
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
    <script src="{{ asset_v('assets/js/renovations-show.js') }}" defer></script>
@endpush
