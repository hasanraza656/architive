<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Admin notification for a website project enquiry (contact form).
 * Reply-To is the visitor, so "Reply" in the inbox answers them directly.
 */
class ContactEnquiry extends Mailable
{
    public const SERVICES = [
        'cad'           => 'CAD Drafting',
        'bim'           => 'BIM & Revit',
        'scan-bim'      => 'Scan-to-BIM',
        'visualization' => 'Architectural Visualization',
        'outsourcing'   => 'Ongoing Production Support',
        'unsure'        => 'Not Sure / Other',
    ];

    /** Icon for each service in the forms (x-icon names). */
    public const SERVICE_ICONS = ['cad' => 'file-text', 'bim' => 'box', 'scan-bim' => 'scan', 'visualization' => 'eye', 'outsourcing' => 'users', 'unsure' => 'message'];

    /** [label, icon] per service, for the option cards in every form. */
    public static function serviceOptions(): array
    {
        $o = [];
        foreach (self::SERVICES as $k => $label) {
            $o[$k] = [$label, self::SERVICE_ICONS[$k] ?? 'message'];
        }

        return $o;
    }

    /** Services that only exist as their own page/wizard (not offered in the general forms). */
    public const EXTRA_SERVICES = [
        'permit-revisions' => 'Permit revisions',
        'renovations' => 'Renovations',
    ];

    public static function serviceLabel(?string $key): ?string
    {
        return self::SERVICES[$key ?? ''] ?? self::EXTRA_SERVICES[$key ?? ''] ?? null;
    }

    public const AUDIENCES = [
        'firm'       => 'Architecture firm',
        'interior'   => 'Interior design studio',
        'developer'  => 'Developer / contractor',
        'homeowner'  => 'Homeowner',
    ];

    public function __construct(public array $enquiry, public array $meta = [])
    {
    }

    public function envelope(): Envelope
    {
        $service = self::serviceLabel($this->enquiry['service'] ?? null) ?? 'General enquiry';
        $ref = ! empty($this->meta['order']) ? ' ' . $this->meta['order']->number : '';

        return new Envelope(
            replyTo: [new Address($this->enquiry['email'], $this->enquiry['name'])],
            subject: (($ref !== '') ? 'New project request' . $ref : 'New project enquiry') . ': ' . $service . ' · ' . $this->enquiry['name']
                . (! empty($this->enquiry['nda']) ? ' · NDA REQUESTED' : ''),      // no detailed files are shared until the NDA is signed
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-enquiry',
            text: 'emails.contact-enquiry-text',
            with: [
                'e'        => $this->enquiry,
                'meta'     => $this->meta,
                'service'  => self::serviceLabel($this->enquiry['service'] ?? null),
                'audience' => self::AUDIENCES[$this->enquiry['audience'] ?? ''] ?? null,
                'siteName' => config('site.name'),
            ],
        );
    }
}
