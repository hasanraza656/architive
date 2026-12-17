@extends('layouts.app')

@section('content')
@include('partials.svc-head', [
    'eyebrow' => 'Who we are',
    'title' => 'Built from the Same Production Problem <em>Our Clients Still Face.</em>',
    'lead' => 'Architive began because good design teams were losing time coordinating separate people for drawings, BIM and visualization.',
])

{{-- FOUNDER STORY --}}
<section class="section section--alt" aria-labelledby="about-story">
    <div class="wrap">
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="founder-card" data-reveal="left">
                    <img class="founder-card__photo" src="{{ asset_v('assets/img/founder-madiha.webp') }}" width="400" height="400" alt="Portrait of {{ config('site.founder') }}, {{ config('site.founder_role') }}" loading="lazy" decoding="async">
                    <h3>{{ config('site.founder') }}</h3>
                    <p>{{ config('site.founder_role') }}</p>
                    <ul>
                        <li><x-icon name="calendar" /> Founded Architive in {{ config('site.founded') }}</li>
                        <li><x-icon name="map-pin" /> Production studio in Pakistan</li>
                        <li><x-icon name="building" /> Architive LLC, Delaware, USA</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-8">
                <p class="eyebrow" data-reveal>Founder story</p>
                <h2 class="display-h" id="about-story" data-split>How <em>Architive Began</em></h2>
                <p class="lead-p" data-reveal>I started Architive in 2017 as a freelance architectural engineer on Fiverr and Upwork. In the beginning, it was simply me working directly with architects, interior designers and homeowners across different time zones.</p>
                <p class="lead-p" data-reveal>There was no single project that changed everything. Clients kept returning. A rendering request became a complete visual package. A small drafting task became ongoing CAD or Revit support. As the work grew, I built a team around the same approach: understand the information properly, ask when something is unclear and deliver work that is ready for the next stage.</p>
                <p class="lead-p" data-reveal>Along the way, I saw how often clients had to coordinate one person for CAD, another for BIM and someone else for rendering. Architive grew to bring those services together under one roof.</p>
                <p class="lead-p" data-reveal>Today, Architive has grown into a strong team supporting architecture firms, interior design studios, developers, contractors and homeowners worldwide. I remain closely involved in client communication, project scoping and delivery coordination.</p>
                <p class="signature-line" data-reveal>— Madiha Altaf, Founder and Architectural Engineer</p>
            </div>
        </div>
    </div>
</section>


{{-- WHAT WE DO --}}
<section class="section" aria-labelledby="about-what">
    <div class="wrap">
        <p class="eyebrow" data-reveal>What we do</p>
        <h2 class="display-h" id="about-what" data-split>Three Services, <em>One Team</em></h2>
        <p class="lead-p" data-reveal>Architive is an architectural production studio. We work from your drawings, sketches, scans and briefs, and you keep the design and the client relationship.</p>
        <ul>
            <li><a href="{{ pu('services.cad') }}"><b>CAD drafting.</b></a> Floor plans, elevations, sections and permit-support drawing sets, including <a href="{{ pu('services.pdf-to-cad') }}">PDF to CAD conversion</a>, <a href="{{ pu('services.floor-plan-drafting') }}">2D floor plan drafting</a> and <a href="{{ pu('services.as-built-drawings') }}">as-built drawings</a>.</li>
            <li><a href="{{ pu('services.bim') }}"><b>BIM and Revit.</b></a> Revit models and families, including <a href="{{ pu('services.cad-to-bim') }}">CAD to BIM conversion</a> and <a href="{{ pu('services.scan-to-bim') }}">scan to BIM</a> from your surveyor's point cloud.</li>
            <li><a href="{{ pu('services.visualization') }}"><b>Architectural visualization.</b></a> <a href="{{ pu('services.interior') }}">Interior</a> and <a href="{{ pu('services.exterior') }}">exterior</a> renderings, <a href="{{ pu('services.floorplans') }}">3D floor plans</a>, animation and 360-degree views.</li>
        </ul>
    </div>
</section>

{{-- HOW WE WORK --}}
<section class="section section--alt" aria-labelledby="about-how">
    <div class="wrap">
        <p class="eyebrow" data-reveal>How we work</p>
        <h2 class="display-h" id="about-how" data-split>Scope in Writing, <em>Then the Work</em></h2>
        <p class="lead-p" data-reveal>Every project starts with a written scope and quote, agreed before paid work begins. New clients can start with a free trial on one real task. The steps are on the <a href="{{ pu('process') }}">how it works</a> page, and the answers to common questions are in the <a href="{{ pu('faqs') }}">FAQs</a>.</p>
        <ul>
            <li><b>We work to your standards.</b> Your templates, layer names, Revit version and sheet standards, which you share at the start.</li>
            <li><b>Your professionals stay in charge.</b> We prepare drawings and models for review. Where local rules require signed or sealed drawings, your locally licensed professional signs them.</li>
            <li><b>Your files stay private.</b> A mutual NDA is available before detailed files are shared.</li>
            <li><b>Across time zones.</b> The studio is in Pakistan and the company is in Delaware, USA, so work can run while your team is offline.</li>
        </ul>
        <p class="lead-p" data-reveal>See <a href="{{ pu('collaborations.index') }}">project examples</a>, read our <a href="{{ pu('blog.index') }}">guides</a>, or <a href="{{ pu('contact') }}">send a brief</a>.</p>
    </div>
</section>

@include('partials.cta-band', ['title' => 'One Brief. <em>One Team.</em>', 'cta' => 'Start your project', 'ctaUrl' => pu('contact')])
@endsection
