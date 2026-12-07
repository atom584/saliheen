<?php
declare(strict_types=1);

namespace App\Controllers\Pages\PublicSite;

use App\Core\View;
use App\Services\BookingSettings;

final class BookingController
{
    /** @var array<string, array{title: string, summary: string}> */
    private const SERVICES = [
        'corporate-governance' => [
            'title' => 'Online Corporate Governance',
            'summary' => 'Board papers, minutes, registers and annual returns handled online.',
        ],
        'legal-cyber-risk' => [
            'title' => 'Legal Cyber Risk',
            'summary' => 'Data, e-signature and digital-trust protocols aligned with Bangladesh requirements.',
        ],
        'labor-law-governance' => [
            'title' => 'Labor Law Governance',
            'summary' => 'Employment contracts, workplace policy and ongoing labour compliance.',
        ],
        'compliance-supervision' => [
            'title' => 'Compliance Supervision',
            'summary' => 'Statutory filings, licences and compliance calendars monitored for you.',
        ],
        'board-decision-support' => [
            'title' => 'Board Decision Support',
            'summary' => 'Short, clear board notes on the decision, the risk and the recommended course.',
        ],
        'disciplinary-adr' => [
            'title' => 'Disciplinary Proceedings & ADR',
            'summary' => 'Support for internal disciplinary proceedings, mediation and arbitration.',
        ],
        'legal-financial-advisory' => [
            'title' => 'Legal & Financial Advisory',
            'summary' => 'Legal input on financing, investment and financial decisions.',
        ],
    ];

    public static function handle(): void
    {
        $requested = isset($_GET['service']) && is_string($_GET['service']) ? $_GET['service'] : '';
        $selected = array_key_exists($requested, self::SERVICES) ? $requested : '';

        $enabled = BookingSettings::isEnabled();
        $configuredUrl = BookingSettings::effectiveUrl($selected);
        $bookingUrl = $configuredUrl !== '' && BookingSettings::isBookingUrl($configuredUrl) ? $configuredUrl : '';
        $bookingAvailable = $enabled && $bookingUrl !== '';
        $bookingInvalid = $enabled && $configuredUrl !== '' && $bookingUrl === '';
        $timezoneName = (string) config('timezone', 'Asia/Dhaka');

        View::page('public/book', [
            'title' => 'Book a Consultation | Saliheen & Associates',
            'description' => 'Reserve a consultation with Saliheen & Associates. Choose a legal service and continue to the firm\'s Google Calendar booking page.',
            'bodyClass' => 'booking-page',
            'canonical' => '/book',
            'footerVariant' => 'compact',
            'headerCta' => 'BOOK A CONSULTATION',
            'headerCtaHref' => '/book#choose-service',
            'styles' => ['/css/styles.css', '/css/booking.css'],
            'services' => self::SERVICES,
            'selected' => $selected,
            'selectedService' => $selected !== '' ? self::SERVICES[$selected] : null,
            'bookingEnabled' => $enabled,
            'bookingAvailable' => $bookingAvailable,
            'bookingInvalid' => $bookingInvalid,
            'bookingUrl' => $bookingUrl,
            'timezoneName' => $timezoneName,
            'timezoneLabel' => timezone_label($timezoneName),
        ], 'public');
    }
}
