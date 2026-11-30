@extends('layouts.app')

@section('content')
<section class="legal-hero"><div class="wrap wrap--narrow">
    @include('partials.breadcrumbs')
    <p class="eyebrow">Legal</p>
    <h1 class="display-h">Privacy <em>Policy</em></h1>
    <p class="mono-note">Last updated: November 2026</p>
</div></section>

<section class="section legal">
    <div class="wrap wrap--narrow">
        <p class="lead-p">{{ config('site.legal_name') }} ("Architive", "we", "us") respects your privacy. This policy explains what information we collect through this website, how we use it and the choices you have.</p>

        <h2>Information we collect</h2>
        <p>We collect only what you choose to send us: your name, email address, company, role, project details, target deadline and any links to files or references you include in the enquiry form or in an email to {{ config('site.email') }}.</p>

        <h2>How we use it</h2>
        <ul>
            <li>To reply to your enquiry and recommend a practical scope.</li>
            <li>To prepare a written quotation and, if you proceed, to carry out the agreed work.</li>
            <li>To keep a record of our communication with you.</li>
        </ul>
        <p>We do not sell your personal information.</p>

        <h2>Project files and confidentiality</h2>
        <p>Detailed project files are shared only through a transfer method confirmed with you. If you ask for it, we will review and sign a mutual NDA before detailed project information is shared. Project access is limited to the assigned team.</p>
        <p>Drawings, city comment letters and other files you upload through our enquiry forms (including the Permit Revisions form) are stored privately. They are not public and are opened only by our team and the people working on your request, and they may be copied to Architive's private cloud storage (Google Drive) as a backup. We do not send uploaded files to third-party artificial intelligence services; if that ever changes, we will update this policy first and ask you. You can ask us to delete your uploaded files, or your request, at any time using the email address below.</p>

        <h2>Cookies and local storage</h2>
        <p>Apart from the third-party services described below (Google Analytics, Google Ads, Meta, ChatGPT Ads, Google reCAPTCHA and Tawk.to live chat), this website stores a few items in your browser's local storage: your light or dark theme choice; for visitors in the EU and the UK, your answer to our cookie notice, so the site does not ask again; and, if you arrived from an ad or a link with campaign tags, that campaign's name and the page you landed on, which are sent with your enquiry so we know which ad brought it. If advertising measurement is allowed for you (see below), the ad click identifiers from the link you used (for example a Google or Meta click ID) are stored the same way. These items are deleted after 90 days and are not used by us to track you across other websites. If you decline advertising cookies, the click identifiers are not stored.</p>

        <h2>Analytics and advertising (Google Analytics and Google Ads)</h2>
        <p>We use Google Ads to show ads for our services and to measure which ads lead to enquiries. When you send an enquiry or tap our phone, email or WhatsApp link, Google Ads is told that a conversion happened. To match it to the ad you clicked, your email address may be shared with Google in a scrambled (hashed) form, never in readable form. Google may also use your visit to show you our ads again later; you can control this in Google's <a href="https://adssettings.google.com" target="_blank" rel="noopener">ad settings</a>. The same consent rules as for analytics below apply.</p>
        <p>We use Google Analytics 4 to see which pages are read, where visitors come from and whether enquiries are sent, so we can improve the site. We do not share your enquiry details with it. If you are in the European Union or the United Kingdom, we ask first: analytics cookies stay off until you press Accept, and you can change your mind with Cookie settings in the footer. Elsewhere we do not show a notice, and analytics is on; you can switch it off with the Google add-on linked below. Without your consent, Google may still receive limited, cookie-free signals such as the page viewed. Google processes this information under its own <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">privacy policy</a>. You can also block it with Google's <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">browser add-on</a>.</p>

        <h2>Advertising on Meta and ChatGPT, and measurement from our server</h2>
        <p>We advertise on Meta (Facebook and Instagram) and on ChatGPT, and we use the Meta Pixel and the OpenAI (ChatGPT Ads) pixel to measure which ads lead to enquiries. They tell those services that a page was viewed, that a service page was opened, that an enquiry was sent, or that someone tapped our WhatsApp, phone or email link. They may set or read their own cookies and identifiers in your browser. We use a Google Tag Manager container to load some of these tags; it does not collect extra information on its own.</p>
        <p>To make this measurement reliable, our server also sends the same enquiry or WhatsApp-tap event directly to Meta and to OpenAI (Meta Conversions API and the OpenAI conversions interface). That message can contain the page address, the time, your IP address and browser type, the Meta or OpenAI ad identifiers from your browser, and, for an enquiry, your email address in a scrambled (hashed) form, never in readable form. It never contains your message, your name, your phone number or your files. Each event is sent once: the browser and server copies carry the same event number so the services can recognise them as one.</p>
        <p>We respect your choice. If you are in the European Union or the United Kingdom, none of this advertising measurement happens, in your browser or from our server, until you press Accept in the cookie notice. If you decline, or later withdraw consent with Cookie settings in the footer, nothing is sent to Google Ads, Meta or OpenAI about your visit or your enquiry, and we do not keep their click identifiers. Elsewhere we do not show a notice and advertising measurement is on; you can control how Meta uses your information in your <a href="https://www.facebook.com/adpreferences/ad_settings" target="_blank" rel="noopener">Meta ad settings</a>, in Google's ad settings linked above, and in the privacy controls of your ChatGPT account, or ask us to exclude you using the email address below. These services process information under their own policies, including the <a href="https://www.facebook.com/privacy/policy/" target="_blank" rel="noopener">Meta privacy policy</a> and the <a href="https://openai.com/policies/privacy-policy/" target="_blank" rel="noopener">OpenAI privacy policy</a>.</p>

        <h2>Enquiry records and our client database</h2>
        <p>Each enquiry creates a record with a unique request number: your name, email, company, the service you chose, your message, the date and time, the page you came from and the campaign tags of the link you used (such as source, campaign and ad name). We keep this basic campaign information with the enquiry so we know which marketing worked; it does not depend on advertising cookies. We keep advertising identifiers (such as Google, Meta or OpenAI click IDs) only if advertising measurement was allowed for you. We may copy the enquiry record to a private Google Sheets customer-tracking sheet (Google Workspace) that only our team can open, to manage replies, quotes and follow-up. The sheet is not used for advertising, and your name, email address, message or files are never sent to Google Analytics. Later we may tell Google Ads or Meta, using the click identifiers above, that an enquiry became a qualified lead or a paid project, so that our advertising can be measured; this is done only for enquiries where advertising measurement was allowed.</p>
        <h2>Spam protection (Google reCAPTCHA)</h2>
        <p>Our enquiry form is protected by Google reCAPTCHA (the "I'm not a robot" check) to stop automated spam. reCAPTCHA is only loaded where there is an enquiry form (the contact page, the enquiry pop-up and the Permit Revisions page). It may set cookies and collect technical information such as your IP address and how you interact with the check, which is sent to Google for that purpose. Google's use of this information is governed by the <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Google Privacy Policy</a> and <a href="https://policies.google.com/terms" target="_blank" rel="noopener">Terms of Service</a>.</p>

        <h2>Live chat (Tawk.to)</h2>
        <p>This website offers a live chat powered by Tawk.to. When the chat loads or you use it, Tawk.to may set cookies and process technical information (such as your IP address, browser and the page you are viewing) and anything you type into the chat, including a name or email address if you share one. This is used to deliver the chat and let our team reply to you. Tawk.to handles this information under its own <a href="https://www.tawk.to/privacy-policy/" target="_blank" rel="noopener">privacy policy</a>.</p>

        <h2>Email notifications</h2>
        <p>When you send an enquiry, the details you entered are emailed to our team so we can reply to you. We do not add you to any mailing list.</p>

        <h2>Sharing</h2>
        <p>We share information only with the people and service providers who need it to respond to you or deliver the agreed work (for example our email, file storage and customer-tracking tools), with the advertising services described above to the extent they receive the measurement events described there, and where required by law.</p>

        <h2>Retention</h2>
        <p>We keep enquiry and project records for as long as needed to respond, deliver the work and meet legal or accounting obligations, then delete or anonymize them.</p>

        <h2>Your choices</h2>
        <p>You may ask us to access, correct or delete the personal information we hold about you by emailing <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

        <h2>Contact</h2>
        <p>{{ config('site.legal_name') }}, Newark, Delaware, USA · <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></p>
    </div>
</section>
@endsection
