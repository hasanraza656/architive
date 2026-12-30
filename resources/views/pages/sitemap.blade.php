@extends('layouts.app')

@section('content')
@php $collabs = \App\Support\Content::collaborations(); @endphp
<section class="legal-hero"><div class="wrap wrap--narrow">
    @include('partials.breadcrumbs')
    <p class="eyebrow">Site map</p>
    <h1 class="display-h">Find Your Way <em>Around.</em></h1>
</div></section>

<section class="section legal">
    <div class="wrap wrap--narrow">
        <div class="row g-4">
            <div class="col-md-6">
                <h2>Company</h2>
                <ul class="sitemap-list">
                    <li><a href="{{ pu('home') }}">Home</a></li>
                    <li><a href="{{ pu('about') }}">About Architive</a></li>
                    <li><a href="{{ pu('process') }}">How It Works</a></li>
                    <li><a href="{{ pu('faqs') }}">FAQs</a></li>
                    <li><a href="{{ pu('free-trial') }}">Free 3-Day Trial</a></li>
                    <li><a href="{{ pu('what-we-need') }}">What We Need From You</a></li>
                    <li><a href="{{ pu('contact') }}">Contact</a></li>
                </ul>
            </div>
            <div class="col-md-6">
                <h2>Services</h2>
                <ul class="sitemap-list">
                    <li><a href="{{ pu('services.index') }}">All services</a></li>
                    <li><a href="{{ pu('services.visualization') }}">Architectural Visualization and Rendering</a></li>
                    <li><a href="{{ pu('services.outsource-visualization') }}">Outsource Architectural Visualization</a></li>
                    <li><a href="{{ pu('services.bim') }}">BIM and Revit, Scan to BIM</a></li>
                    <li><a href="{{ pu('services.as-built-drawings') }}">As-Built Drawings</a></li>
                    <li><a href="{{ pu('services.cad-to-bim') }}">CAD to BIM Conversion</a></li>
                    <li><a href="{{ pu('services.cad') }}">CAD Drafting and Permit Support</a></li>
                    <li><a href="{{ pu('services.pdf-to-cad') }}">PDF to CAD Conversion</a></li>
                    <li><a href="{{ pu('services.floor-plan-drafting') }}">2D Floor Plan Drafting</a></li>
                    <li><a href="{{ pu('services.scan-to-bim') }}">Scan to BIM</a></li>
                    <li><a href="{{ pu('services.rayon') }}">Rayon CAD Drafting</a></li>
                    <li><a href="{{ pu('services.exterior') }}">Exterior Rendering</a></li>
                    <li><a href="{{ pu('services.interior') }}">Interior Rendering</a></li>
                    <li><a href="{{ pu('services.floorplans') }}">3D Floor Plans</a></li>
                    <li><a href="{{ pu('services.animation') }}">Animation and 360 Views</a></li>
                    <li><a href="{{ pu('permit-revisions') }}">Permit Revisions (estimate and enquiry)</a></li>
                    @if (config('renovation.public'))
                        <li><a href="{{ pu('renovations') }}">Renovations</a></li>
                        @foreach (\App\Support\RenovationCases::all() as $slug => $case)
                            <li><a href="{{ pu('renovations.case', ['slug' => $slug]) }}">Renovation case study: {{ rtrim($case['title'], '.') }}</a></li>
                        @endforeach
                    @endif
                </ul>
            </div>
            <div class="col-md-6">
                <h2>Collaborations</h2>
                <ul class="sitemap-list">
                    <li><a href="{{ pu('collaborations.index') }}">All collaborations</a></li>
                    @foreach ($collabs as $slug => $c)
                        <li><a href="{{ pu('collaborations.show', ['slug' => $slug]) }}">{{ $c['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-md-6">
                <h2>Legal</h2>
                <ul class="sitemap-list">
                    <li><a href="{{ pu('privacy') }}">Privacy Policy</a></li>
                    <li><a href="{{ pu('terms') }}">Terms of Service</a></li>
                    <li><a href="{{ url('sitemap.xml') }}">XML sitemap</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
