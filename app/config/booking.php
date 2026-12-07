<?php
declare(strict_types=1);

// Google Calendar appointment scheduling for /book.
//
// Setup:
// 1. In Google Calendar, create an appointment schedule on the firm's calendar.
//    Set its time zone to Asia/Dhaka, enable email confirmations, and keep
//    "Check for conflicts" on so a booked slot closes for every service.
// 2. Open the schedule and use "Share booking page". Either the long schedule
//    URL (https://calendar.google.com/calendar/appointments/schedules/...) or
//    the short calendar.app.google link is accepted.
// 3. Paste it into Admin → Website Settings → Appointment Schedule. The saved
//    value is stored in the database and overrides `calendar_url` below. Use
//    `calendar_url` (or SA_BOOKING_URL) as a deployment fallback. Until a link
//    is saved, /book shows the firm's contact details instead of a calendar;
//    nothing is simulated or stored locally.
//
// Per-service schedules are optional. A service without its own entry uses
// `calendar_url`. Keys must match BookingController::SERVICES.

return [
    'booking' => [
        'calendar_url' => '',
        'services' => [
            'corporate-governance' => '',
            'legal-cyber-risk' => '',
            'labor-law-governance' => '',
            'compliance-supervision' => '',
            'board-decision-support' => '',
            'disciplinary-adr' => '',
            'legal-financial-advisory' => '',
        ],
    ],
];
