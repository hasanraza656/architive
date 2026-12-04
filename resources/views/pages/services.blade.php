@extends('layouts.app')

@section('content')
@php
    use App\Support\Content;
    $core = Content::coreServices();
@endphp

@include('partials.svc-head', [
    'eyebrow' => 'Services',
    'title' => 'One Team for Drawings, Models <em>and Visuals.</em>',
    'lead' => 'Three connected services—architectural visualization, BIM and Revit, and CAD drafting—delivered as one coordinated production team.',
    'cta' => 'Start your project', 'ctaUrl' => pu('contact'),
])

{{-- The three services only: big visuals, "Explore more" and "Start a project" --}}
<section class="section section--flush-top" aria-label="Our three services">
    <div class="svc-show-list">
        @foreach ($core as $key => $s)
            @include('partials.service-show', ['s' => $s, 'key' => $key, 'n' => $loop->iteration])
        @endforeach
    </div>
</section>

{{-- DEPTH (SEO T483) --}}
<section class="section" id="svc-detail" aria-labelledby="svc-detail-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>Choosing a service</p>
                <h2 class="display-h mb-0" id="svc-detail-h" data-split>Which Service <em>Do You Need?</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Three connected services, one coordinated team. Start with the one that matches the file you have today.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-6" data-reveal>
                <h3>If you have sketches or PDFs</h3>
                <p>Start with <a href="{{ pu('services.cad') }}">CAD drafting</a>: plans, elevations, sections and schedules as editable DWG files in your standards.</p>
                <h3>If you need a model</h3>
                <p><a href="{{ pu('services.bim') }}">BIM and Revit</a> covers architectural models, CAD to BIM, scan to BIM from a surveyor point cloud, and Revit families.</p>
            </div>
            <div class="col-lg-6" data-reveal>
                <h3>If you need to show the design</h3>
                <p><a href="{{ pu('services.visualization') }}">Architectural visualization</a> covers exterior and interior renderings, 3D floor plans, animation and 360 views.</p>
                <h3>How every job starts</h3>
                <p>You send files and your standard. We confirm scope in writing and send a written quote before any paid work starts. See <a href="{{ pu('process') }}">how projects work</a>, <a href="{{ pu('what-we-need') }}">what we need from you</a>, or the <a href="{{ pu('faqs') }}">FAQs</a>.</p>
            </div>
        </div>
    </div>
</section>

@include('partials.world-map')

@endsection
