@extends('layouts.app')

@section('content')
@php
    use App\Support\Content;
    $items = ['Floor plans, reflected ceiling plans and space plans', 'Interior and exterior elevations', 'Building, wall and detail sections', 'Door and window schedules', 'PDF, sketch and scan to DWG', 'As-built and renovation drawings', 'Redline and revision updates', 'Construction and shop-drawing support from approved information'];
@endphp
@include('partials.service-schema', ['svcName' => 'CAD Drafting and Permit Drawing Support', 'svcType' => 'Architectural CAD drafting', 'svcDesc' => config('seo.pages')['services.cad']['description'], 'svcItems' => $items])

@include('partials.svc-head', [
    'eyebrow' => 'CAD drafting and permit support',
    'title' => 'Your Redlines Should Not Be <em>Waiting Tomorrow Morning.</em>',
    'lead' => 'Send the sketches, PDFs, surveys or markups. Receive organized, editable AutoCAD drawings set up around your title block, layers, conventions and next project stage.',
    'items' => ['Plans, elevations and sections', 'PDF, sketch and scan to DWG', 'Permit-support drawing packages', 'As-built, renovation and redline updates'],
    'image' => ['key' => 'cad/adu-both-after', 'alt' => 'Dimensioned AutoCAD plans of an ADU drawn from marked-up concept plans', 'sheet' => true],
    'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'cad']), 'topic' => 'CAD Drafting',
    'note' => 'Where local regulations require drawings to be signed or sealed, we prepare the package for review by your locally licensed professional.',
])

@include('partials.sample-reel', ['category' => 'cad', 'limit' => 12])

{{-- AUTOCAD BEFORE / AFTER (client's own slides, cut into panels) --}}
<section class="section" id="autocad" aria-labelledby="cad-autocad">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>AutoCAD drafting samples</p>
                <h2 class="display-h mb-0" id="cad-autocad" data-split>From Sketch and Markup <em>to Scaled AutoCAD</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Hand sketches, surveys and marked-up plans turned into dimensioned, scaled drawings. Drag the slider to compare.</p>
        </div>
        <div class="cadpairs">
            @foreach (\App\Support\Portfolio::cadPairs() as $pair)
                @include('partials.cad-pair', ['pair' => $pair])
            @endforeach
        </div>
    </div>
</section>

<section class="section pt-0"><div class="wrap"><p class="note-line text-center">Got city comments on a permit set? <a href="{{ pu('permit-revisions') }}">Get a permit revision estimate</a>. Does your team draft in Rayon? See our <a href="{{ pu('services.rayon') }}">Rayon CAD drafting services</a>, or turn plans into <a href="{{ pu('services.floorplans') }}">3D floor plans</a>.</p></div></section>

{{-- DEPTH: what we draft, what you send, how it runs, questions --}}
<section class="section" id="cad-detail" aria-labelledby="cad-detail-h">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow" data-reveal>How CAD drafting works with us</p>
                <h2 class="display-h mb-0" id="cad-detail-h" data-split>What You Send, <em>What You Get Back</em></h2>
            </div>
            <p class="lead-p mb-0" data-reveal style="max-width: 46ch">Architive drafts 2D architectural drawings for architects, builders and design studios. You keep design control. We take the drawing hours.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-6" data-reveal>
                <h3>What you can send us</h3>
                <p>Hand sketches, photos of marked-up plans, PDFs, scans, survey notes, or an existing DWG that needs cleaning and updating. If a drawing is hard to read, we ask before we guess.</p>
                <p>Tell us your title block, layer names, line weights, text style and any office template. We build the drawing around your standard, so it drops into your set without a rework pass.</p>
                <h3>What we draft</h3>
                <ul>
                    <li>Floor plans, reflected ceiling plans and space plans</li>
                    <li>Interior and exterior elevations</li>
                    <li>Building, wall and detail sections</li>
                    <li>Door, window and finish schedules</li>
                    <li>PDF, sketch and scan to editable DWG</li>
                    <li>As-built and renovation drawings from site information</li>
                    <li>Redline and revision updates on an existing set</li>
                </ul>
            </div>
            <div class="col-lg-6" data-reveal>
                <h3>How a job runs</h3>
                <ol>
                    <li><strong>You send the files and the standard.</strong> Sketches, PDFs or DWGs, plus your template or an example sheet.</li>
                    <li><strong>We confirm scope in writing.</strong> You see what will be drawn, at what scale and in which file format, and get a written quote before any paid work starts.</li>
                    <li><strong>We draft and check.</strong> Dimensions, layers and sheet set-up are checked against your notes.</li>
                    <li><strong>You receive editable files.</strong> DWG and PDF, ready for your team to continue, issue or send to the next consultant.</li>
                    <li><strong>You mark up, we revise.</strong> Changes come back as a clear list so nothing is missed.</li>
                </ol>
                <p>New to us? You can try one real plan of up to 1,000 sq ft free first. See the <a href="{{ pu('free-trial') }}">free trial</a>.</p>
                <p class="note-line">Where local rules require signed or sealed drawings, we prepare the package for review by your locally licensed professional.</p>
            </div>
        </div>
    </div>
</section>

<section class="section pt-0" id="cad-faq" aria-labelledby="cad-faq-h">
    <div class="wrap">
        <h2 class="display-h" id="cad-faq-h" data-split>CAD Drafting <em>Questions</em></h2>
        <div class="row g-4">
            <div class="col-lg-6" data-reveal>
                <h3>Which software do you draft in?</h3>
                <p>Read our guide: <a href="{{ pu('blog.show', ['slug' => 'outsource-2d-cad-drafting-guide']) }}">how to outsource 2D CAD drafting and check the result</a>.</p>
                <p>More detail: <a href="{{ pu('services.pdf-to-cad') }}">PDF to CAD conversion</a> <a href="{{ pu('services.floor-plan-drafting') }}">2D floor plan drafting</a> and <a href="{{ pu('services.as-built-drawings') }}">as-built drawings</a>.</p>
                <p>AutoCAD for 2D drawings, and Revit when the project is BIM. We can also work in Rayon. See <a href="{{ pu('services.bim') }}">Revit BIM and Scan-to-BIM</a> and <a href="{{ pu('services.rayon') }}">Rayon drafting</a>.</p>
                <h3>Can you follow our drawing standards?</h3>
                <p>Yes. Send your template, layer list or a finished sheet and we match it: title block, layers, line weights, text and dimension styles.</p>
            </div>
            <div class="col-lg-6" data-reveal>
                <h3>Can you work from a hand sketch or a PDF?</h3>
                <p>Yes. Sketches, marked-up PDFs and scans are the most common starting point. Clear dimensions and notes speed things up. Anything unclear comes back to you as a question.</p>
                <h3>Do you stamp or seal drawings?</h3>
                <p>No. We prepare drawings for review. Your locally licensed professional signs and seals them where the law requires it.</p>
                <h3>How do I start?</h3>
                <p>Send your files through the <a href="{{ pu('contact', [], ['service' => 'cad']) }}">contact form</a> and we reply with a written scope and quote.</p>
            </div>
        </div>
    </div>
</section>

@include('partials.cta-band', ['title' => 'Send Your Drawings <em>or Markups.</em>', 'cta' => 'Start a project', 'ctaUrl' => pu('contact', [], ['service' => 'cad'])])
@endsection
