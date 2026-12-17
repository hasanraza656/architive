@extends('layouts.app')

@section('content')
@php
    use App\Support\Content;
    $items = ['Architectural Revit modeling', 'CAD to BIM conversion', 'Scan to BIM from surveyor-supplied point clouds', 'Plans, sections, elevations and schedules', 'Revit family creation', 'Existing-model updates and cleanup'];
@endphp
@include('partials.service-schema', ['svcName' => 'BIM Modeling and Revit Services', 'svcType' => 'BIM modeling', 'svcDesc' => config('seo.pages')['services.bim']['description'], 'svcItems' => $items])

@include('partials.svc-head', [
    'eyebrow' => 'BIM and Revit',
    'title' => 'Revit Capacity That Fits <em>the Way Your Office Works.</em>',
    'lead' => 'Structured architectural models and documentation built around your Revit version, project purpose, naming conventions and delivery standards—not ours.',
    'items' => ['Architectural Revit modeling', 'CAD to BIM and scan to BIM', 'Plans, sections, elevations and schedules', 'Revit families and model updates'],
    'image' => ['key' => 'cover/drv-3d', 'alt' => 'Revit 3D model of a modular driver room', 'sheet' => true],
    'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'bim']), 'topic' => 'BIM and Revit',
])

@include('partials.sample-reel', ['category' => 'bim', 'limit' => 12])

{{-- SCAN TO BIM: real point cloud vs. Revit model --}}
<section class="section" id="convert" aria-labelledby="bim-convert">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Scan to BIM</p>
                <h2 class="display-h display-h--md mb-0" id="bim-convert" data-split>From Point Cloud <em>to Revit Model</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Drag the handle: registered point cloud on the left, the Revit model built from it on the right.</p>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-9">
@php $pairs = \App\Support\Portfolio::scanPairs(); $p0 = $pairs[0]; $fac = \App\Support\Portfolio::scanFacade(); @endphp
                            <div data-pairs>
                                <div class="filters filters--left" role="group" aria-label="Choose a view">
                                    @foreach ($pairs as $i => $p)
                                        <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" data-pair aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                                                data-a="{{ $p['a']['src'] }}" data-b="{{ $p['b']['src'] }}" data-alt-a="{{ $p['altA'] }}" data-alt-b="{{ $p['altB'] }}"
                                                data-ratio="{{ $p['ratio'] }}" data-w="{{ $p['a']['w'] }}" data-h="{{ $p['a']['h'] }}">{{ $p['label'] }}</button>
                                    @endforeach
                                </div>
                                <x-compare label-a="Point cloud" label-b="Revit model" :ratio="$p0['ratio']" aria="Drag to compare the surveyor point cloud with the Revit existing-conditions model">
                                    <x-slot:a><img class="compare__img" src="{{ $p0['a']['src'] }}" width="{{ $p0['a']['w'] }}" height="{{ $p0['a']['h'] }}" alt="{{ $p0['altA'] }}" loading="lazy" decoding="async"></x-slot:a>
                                    <x-slot:b><img class="compare__img" src="{{ $p0['b']['src'] }}" width="{{ $p0['b']['w'] }}" height="{{ $p0['b']['h'] }}" alt="{{ $p0['altB'] }}" loading="lazy" decoding="async"></x-slot:b>
                                </x-compare>
                            </div>
                                        </div>
        </div>
        <div class="duo">
                        <figure><img src="{{ $fac['a']['src'] }}" width="{{ $fac['a']['w'] }}" height="{{ $fac['a']['h'] }}" alt="{{ $fac['altA'] }}" loading="lazy" decoding="async"><figcaption>Point cloud</figcaption></figure>
                        <figure><img src="{{ $fac['b']['src'] }}" width="{{ $fac['b']['w'] }}" height="{{ $fac['b']['h'] }}" alt="{{ $fac['altB'] }}" loading="lazy" decoding="async"><figcaption>Revit model</figcaption></figure>
                    </div>
                    <p class="note-line text-center">Another existing facade: scan data and the resulting architectural model.</p>
    </div>
</section>

{{-- REVIT / BIM SAMPLE SETS (real, redacted sheets) --}}
<section class="section section--alt" id="samples" aria-labelledby="bim-samples">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Sample sets</p>
                <h2 class="display-h mb-0" id="bim-samples" data-split>Revit and BIM <em>Samples</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Cover thumbnails of our Revit and BIM drawing sets. Select a cover to enlarge it, or open the complete sheet.</p>
        </div>
        <div class="set-grid set-grid--3">
            @foreach (\App\Support\Portfolio::sets('bim') as $set)
                @include('partials.cover-card', ['set' => $set])
            @endforeach
        </div>
        <p class="callout callout--wide mt-4" data-reveal><x-icon name="info" /><span><b>Note:</b> Only the cover of each set is shown here. Owner, address and client details are removed from every sample to protect client privacy.</span></p>
    </div>
</section>

{{-- DEPTH (SEO T483) --}}
<section class="section" id="bim-detail" aria-labelledby="bim-detail-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>How BIM support works</p>
                <h2 class="display-h mb-0" id="bim-detail-h" data-split>What You Send, <em>What You Get Back</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Architive builds architectural Revit models and documentation for studios that need extra capacity without changing how they work.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-6" data-reveal>
                <h3>What you can send us</h3>
                <p>Existing DWG drawings, PDFs, sketches, a surveyor-supplied point cloud, or an existing Revit model that needs cleanup or updating. Tell us your Revit version, project template, naming conventions and what the model will be used for.</p>
                <h3>What we model</h3>
                <ul>
                    <li>Architectural Revit models from drawings or point clouds</li>
                    <li>CAD to BIM conversion of existing plan sets</li>
                    <li>Scan to BIM for existing conditions</li>
                    <li>Plans, sections, elevations and schedules from the model</li>
                    <li>Revit families built to your standards</li>
                    <li>Cleanup and updates of an existing model</li>
                </ul>
            </div>
            <div class="col-lg-6" data-reveal>
                <h3>How a job runs</h3>
                <ol>
                    <li><strong>You send the source files and your standard.</strong> Template, naming rules and the level of detail you need.</li>
                    <li><strong>We confirm scope in writing.</strong> Model content, level of detail and sheets are agreed first, with a written quote before paid work starts.</li>
                    <li><strong>We model and check.</strong> Levels, grids, walls, openings and schedules are checked against the source.</li>
                    <li><strong>You receive the Revit model and sheets.</strong> Ready for your team to continue or coordinate with other consultants.</li>
                </ol>
                <h3>Questions teams ask</h3>
                <p>See the dedicated <a href="{{ pu('services.scan-to-bim') }}">scan to BIM</a> page. <strong>Do you scan the building?</strong> No. We work from a point cloud your surveyor supplies. <strong>Can you start from CAD?</strong> Yes, see our <a href="{{ pu('services.cad-to-bim') }}">CAD to BIM conversion</a> page, and <a href="{{ pu('services.cad') }}">CAD drafting</a>, <a href="{{ pu('services.pdf-to-cad') }}">PDF to CAD conversion</a> and <a href="{{ pu('services.floor-plan-drafting') }}">2D floor plan drafting</a> for the drawing side. <strong>Can we start small?</strong> Send one real task through the <a href="{{ pu('contact', [], ['service' => 'bim']) }}">contact form</a> and we reply with scope and a written quote.</p>
            </div>
        </div>
    </div>
</section>

@include('partials.cta-band', ['title' => 'Need Revit Capacity <em>That Fits Your Office?</em>', 'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'bim'])])
@endsection
