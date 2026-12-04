@extends('layouts.app')

@section('content')
@php
    use App\Support\Content;
    $items = ['Interior and exterior renderings', '3D floor plans and axonometric views', 'Renovation and before-and-after visuals', 'Material and design-option studies', 'Marketing stills, animations and 360-degree views by scope'];
@endphp
@include('partials.service-schema', ['svcName' => 'Architectural Visualization and Rendering', 'svcType' => 'Architectural visualization', 'svcDesc' => config('seo.pages')['services.visualization']['description'], 'svcItems' => $items])

@include('partials.svc-head', [
    'eyebrow' => 'Architectural visualization',
    'title' => 'Make the Design Easy to Understand—<em>and Easier to Approve.</em>',
    'lead' => 'Accurate, presentation-ready visuals for client decisions, design approvals, investor conversations and pre-construction marketing—developed from your drawings, models and references.',
    'items' => ['Interior and exterior renderings', '3D floor plans and axonometric views', 'Booth design', 'Self-storage containers', 'Renovation and option visuals'],
    'image' => ['key' => 'viz/bandon-dusk-lawn', 'alt' => 'Timber-and-stone residence at dusk, an architectural exterior visualization by Architive'],
    'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'visualization']), 'topic' => 'Architectural Visualization',
])

@include('partials.sample-reel', ['category' => 'visualization', 'limit' => 12])

{{-- SELECTED WORK (real renders) --}}
<section class="section" id="work" aria-labelledby="viz-work">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Selected work</p>
                <h2 class="display-h display-h--md mb-0" id="viz-work" data-split>Visuals <em>We Have Delivered</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 44ch">Select any image to enlarge it.</p>
        </div>
        @include('partials.work-gallery')
        <p class="note-line">Selected examples of Architive visualization work; some images carry the Architive studio mark. Looking for one service? See <a href="{{ pu('services.exterior') }}">exterior rendering</a>, <a href="{{ pu('services.interior') }}">interior rendering</a>, <a href="{{ pu('services.floorplans') }}">3D floor plans</a> or <a href="{{ pu('services.animation') }}">animation and 360 views</a>.</p>
    </div>
</section>

{{-- DEPTH (SEO T483) --}}
<section class="section" id="viz-detail" aria-labelledby="viz-detail-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>How visualization support works</p>
                <h2 class="display-h mb-0" id="viz-detail-h" data-split>What You Send, <em>What You Get Back</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Architive produces architectural renderings, 3D floor plans and animation for studios, developers and agents.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-6" data-reveal>
                <h3>What you can send us</h3>
                <p>CAD plans, Revit or SketchUp models, sketches, material notes and reference images. The clearer the brief on materials, lighting and camera angles, the fewer revision rounds you need. See <a href="{{ pu('blog.show', ['slug' => 'how-to-brief-a-rendering-team']) }}">how to brief a rendering team</a>.</p>
                <h3>What we produce</h3>
                <ul>
                    <li><a href="{{ pu('services.exterior') }}">Exterior renderings</a> for planning, marketing and sales</li>
                    <li><a href="{{ pu('services.interior') }}">Interior renderings</a> for design approval</li>
                    <li><a href="{{ pu('services.floorplans') }}">3D floor plans</a> from 2D plans</li>
                    <li><a href="{{ pu('services.animation') }}">Animation and 360 views</a></li>
                </ul>
            </div>
            <div class="col-lg-6" data-reveal>
                <h3>How a job runs</h3>
                <ol>
                    <li><strong>You send the plans and the brief.</strong></li>
                    <li><strong>We confirm scope in writing.</strong> Views, number of images and revision rounds are agreed, with a written quote before paid work starts.</li>
                    <li><strong>We share a draft.</strong> You review composition, materials and light before final output.</li>
                    <li><strong>You send changes, we finish.</strong> Final images are delivered in the formats you need.</li>
                </ol>
                <p>Working for a studio that resells the work? See <a href="{{ pu('services.outsource-visualization') }}">outsource architectural visualization</a>. New to us? Ask about the <a href="{{ pu('free-trial') }}">free trial</a>.</p>
            </div>
        </div>
    </div>
</section>

@include('partials.cta-band', ['title' => 'Ready to Make the Design <em>Easier to Approve?</em>', 'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'visualization'])])
@endsection
