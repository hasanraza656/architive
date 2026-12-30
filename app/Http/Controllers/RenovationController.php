<?php

namespace App\Http\Controllers;

use App\Rules\Recaptcha;
use App\Services\Leads\LeadService;
use App\Services\Orders\RequestService;
use App\Support\Attribution;
use App\Support\PermitFiles;
use App\Support\Portfolio;
use App\Support\RenovationCases;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Renovations service (/renovations/): kitchens, bathrooms, pantries and decks.
 *   show():  the page with its three-step form. Choices and upload rules come from config/renovation.php.
 *   store(): same pipeline as the other website forms: portal account + draft request with private files, e-mails to the team and the customer, lead record.
 *            A "submission" id made by the page keeps repeated clicks and retries from creating the same enquiry twice.
 */
class RenovationController extends Controller
{
    public function __construct(private RequestService $requests)
    {
    }

    public function show()
    {
        $cfg = config('renovation');

        return view('pages.renovations', [
            'cfg' => $cfg,
            'js' => [
                'max_files' => $cfg['max_files'], 'max_file_mb' => $cfg['max_file_mb'], 'allowed_extensions' => $cfg['allowed_extensions'],
                'max_post_mb' => PermitFiles::maxPostMb($cfg), 'endpoint' => route('renovations.send'), 'email' => config('site.email'),
            ],
            'countries' => array_column(config('countries'), 0),
            'captchaKey' => config('services.recaptcha.site_key'),
            'work' => ['kitchen' => Portfolio::img('viz/kitchen-plan'), 'patio' => Portfolio::img('viz/ranch-house-rear')],
            'markup' => Portfolio::cadPairs()[0],
            'cases' => RenovationCases::all(),
            'seo' => $cfg['public'] ? [] : ['robots' => 'noindex,nofollow'],
        ]);
    }

    public function caseStudy(string $slug)
    {
        $case = RenovationCases::find($slug);
        abort_unless($case !== null, 404);

        return view('pages.renovation-case', [
            'slug' => $slug,
            'case' => $case,
            'cases' => RenovationCases::all(),
            'seo' => [
                'title' => $case['seo'][0],
                'description' => $case['seo'][1],
                'image' => "assets/img/og/reno-{$case['img']}.jpg",
                'type' => 'article',
            ] + (config('renovation.public') ? [] : ['robots' => 'noindex,nofollow']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // Honeypot: real visitors never fill this hidden field. Pretend success, store nothing.
        if ($request->filled('website')) {
            return response()->json(['ok' => true, 'message' => 'Thank you. We have received your renovation enquiry.']);
        }

        $cfg = config('renovation');

        // PHP throws the whole request away when it is bigger than post_max_size: say so plainly instead of "fields missing"
        if (empty($_POST) && empty($_FILES) && (int) $request->server('CONTENT_LENGTH') > 0) {
            return response()->json(['ok' => false, 'message' => 'Your files are bigger than this server accepts in one go (about ' . PermitFiles::maxPostMb($cfg) . ' MB in total). Please remove or compress some.'], 413);
        }

        // the same submission again (double click, or a retry after the answer got lost): give the first answer back, create nothing
        $key = preg_match('/^[a-z0-9-]{16,64}$/i', (string) $request->input('submission')) ? 'renovation-enquiry:' . $request->input('submission') : null;
        if ($key && is_array($done = Cache::get($key))) {
            return response()->json($done);
        }

        $in = fn (string $k) => Rule::in(array_keys($cfg[$k]));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:160'],
            'role' => ['required', $in('roles')],
            'type' => ['required', $in('types')],
            'country' => ['required', Rule::in(array_column(config('countries'), 0))],
            'state' => ['nullable', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:120'],
            'deadline' => ['nullable', 'date', 'after_or_equal:-2 days'],        // a little slack: visitors in other time zones can be a day behind
            'support' => ['required', 'array', 'max:5'],
            'support.*' => ['string', $in('support')],
            'description' => ['required', 'string', 'max:3000'],
            'area' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'area_unit' => ['nullable', $in('area_units')],
            'budget' => ['nullable', 'string', 'max:80'],
            'editable' => ['nullable', $in('editable')],
            'details_available' => ['nullable', $in('details_available')],
            'deck_work' => ['nullable', $in('deck_work')],
            'deck_plan' => ['nullable', Rule::in(['yes', 'no'])],
            'permit_authority' => ['nullable', 'string', 'max:120'],
            'permit_stage' => ['nullable', $in('permit_stage')],
            'permit_notes' => ['nullable', 'string', 'max:1000'],
            'link' => ['nullable', 'url:http,https', 'max:300'],
            'measured' => ['nullable', $in('measured')],
            'consent' => ['accepted'],
            'attribution' => ['nullable', 'string', 'max:3000'],
            'files' => ['nullable', 'array', 'max:' . $cfg['max_files']],
            'files.*' => ['bail', 'file', function ($attr, $file, $fail) use ($cfg) {
                if ($problem = PermitFiles::problem($file, $cfg)) {
                    $fail($problem);
                }
            }],
            // without keys the check is skipped in local/testing only (see Recaptcha); elsewhere it is mandatory
            'g-recaptcha-response' => [
                (! config('services.recaptcha.secret_key') && app()->environment('local', 'testing')) ? 'nullable' : 'required',
                new Recaptcha,
            ],
        ], [
            'role.required' => 'Please tell us who you are.',
            'type.required' => 'Please choose what you are renovating.',
            'support.required' => 'Please choose at least one kind of support.',
            'description.required' => 'Please describe your renovation in a few words.',
            'link.url' => 'Please paste the full link, starting with https://',
            'consent.accepted' => 'Please tick the privacy box so we can review your enquiry.',
            'files.max' => 'You can attach up to ' . $cfg['max_files'] . ' files.',
            'files.*.uploaded' => 'A file could not be uploaded. It may be bigger than the server allows.',
            'g-recaptcha-response.required' => 'Please tick “I’m not a robot” to continue.',
        ]);

        // one at a time per submission id, so two quick clicks cannot both get past the check above
        $lock = $key ? Cache::lock($key . ':lock', 60) : null;
        if ($lock && ! $lock->get()) {
            return response()->json(['ok' => false, 'busy' => true, 'message' => 'Your enquiry is already being sent. Please wait a moment.'], 409);
        }

        try {
            if ($key && is_array($done = Cache::get($key))) {
                return response()->json($done);
            }

            return $this->createEnquiry($request, $data, $key);
        } finally {
            $lock?->release();
        }
    }

    private function createEnquiry(Request $request, array $data, ?string $key): JsonResponse
    {
        $files = array_values($request->file('files', []));
        // ad click ids only when the visitor allowed ad measurement (the form sends ads_consent); utm_* tags are basic attribution
        $consent = $request->input('ads_consent') === '1';
        $attr = Attribution::clean($data['attribution'] ?? null, $consent);

        $enquiry = [
            'service' => 'renovations', 'company' => $data['company'] ?? null, 'deadline' => $data['deadline'] ?? null,
            'audience' => ['homeowner' => 'homeowner', 'contractor' => 'developer', 'designer' => 'interior'][$data['role']] ?? null,
            'message' => $this->summary($data, $files),
        ];
        Log::info('Renovation enquiry received', ['type' => $data['type'], 'country' => $data['country'], 'files' => count($files)]);   // no personal details in the log

        try {
            $customer = $this->requests->customerFor($data['name'], $data['email']);
            if (! $customer) {
                return response()->json(['ok' => false, 'errors' => ['email' => ['Please use a different e-mail address for this enquiry.']], 'message' => 'Please use a different e-mail address for this enquiry.'], 422);
            }
            $order = $this->requests->create($customer, $enquiry, $files, 'website');
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => 'Sorry, we could not send your enquiry just now. Your answers are still here, so please try again in a moment.'], 500);
        }

        $answer = [
            'ok' => true,
            'message' => 'Thank you. We have received your renovation enquiry ' . $order->number . '. Our team will review your information and confirm the scope, deliverables and quotation. We will contact you if anything else is needed.',
            'request' => $order->number,
            'portal_url' => route('customer.login', ['email' => $order->customer->email]),
        ];
        if ($key) {
            Cache::put($key, $answer, now()->addHours(6));
        }

        $this->requests->notifyAdmin($order, [], [
            'ip' => $request->ip(), 'page' => pu('renovations', [], [], true), 'at' => now()->format('j M Y, H:i T'),
            'source' => Attribution::lines($attr ? json_encode($attr) : null),
        ]);
        $this->requests->notifyCustomer($order);
        $this->recordLead($request, $order, $data, $attr, $consent);

        return response()->json($answer);
    }

    /** Lead record + Google Sheets copy (same as the permit wizard). Never affects the enquiry. */
    private function recordLead(Request $request, $order, array $data, ?array $attr, bool $consent): void
    {
        try {
            if (! Schema::hasTable('leads')) {
                return;
            }
            $leads = app(LeadService::class);
            $lead = $leads->capture($order, ['country' => $data['country'], 'phone' => $data['phone'] ?? null], $request, 'quote', $attr, $consent,
                LeadService::looksLikeTest($request, $data['email']), 'renovations_form');
            if ($lead) {
                $leads->syncSoon($lead);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The readable summary the team sees (e-mail, portal request, first chat message). Built from the validated answers only. */
    private function summary(array $d, array $files): string
    {
        $L = fn (string $list, ?string $k) => config("renovation.{$list}")[$k ?? ''] ?? null;
        $permit = in_array('permit', $d['support'], true);
        $lines = ['RENOVATION ENQUIRY'];
        $add = function (string $label, $value) use (&$lines) {
            if ($value !== null && $value !== '') {
                $lines[] = "{$label}: {$value}";
            }
        };

        $add('Project', $L('types', $d['type']));
        $add('I am a', $L('roles', $d['role']));
        $add('Location', implode(', ', array_filter([$d['city'], $d['state'] ?? null, $d['country']])));
        $add('Phone', $d['phone'] ?? null);
        $add('Support needed', implode(', ', array_filter(array_map(fn ($s) => $L('support', $s), $d['support']))));
        if (! empty($d['area'])) {
            $add('Approximate area', rtrim(rtrim(number_format((float) $d['area'], 1), '0'), '.') . ' ' . ($L('area_units', $d['area_unit'] ?? 'sqft') ?? 'sq ft'));
        }
        $add('Budget range', $d['budget'] ?? null);
        $add('Editable file', $L('editable', $d['editable'] ?? null));
        if ($d['type'] === 'deck') {
            $add('Deck work', $L('deck_work', $d['deck_work'] ?? null));
            $add('Survey or existing plan available', isset($d['deck_plan']) ? ucfirst($d['deck_plan']) : null);
        } else {
            $add('Existing dimensions and fixture or appliance details', $L('details_available', $d['details_available'] ?? null));
        }
        if ($permit) {
            $add('Permit authority', $d['permit_authority'] ?? null);
            $add('Permit stage', $L('permit_stage', $d['permit_stage'] ?? null));
            $add('Permit comments or local requirements', isset($d['permit_notes']) ? trim($d['permit_notes']) : null);
        }
        $add('Measurements available', $L('measured', $d['measured'] ?? null));
        $add('Desired date', $d['deadline'] ?? null);
        $add('Reference link', $d['link'] ?? null);
        $add('Files', $files ? implode(', ', array_map(fn ($f) => mb_substr(preg_replace('/[\r\n\t]+/', ' ', $f->getClientOriginalName()), 0, 120), $files)) : 'none attached yet');
        $lines[] = '';
        $lines[] = trim($d['description']);

        return implode("\n", $lines);
    }
}
