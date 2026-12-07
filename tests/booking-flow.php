<?php
declare(strict_types=1);

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }

    final class BookingFlowFixture
    {
        public const SERVICES = [
            'corporate-governance' => 'Online Corporate Governance',
            'legal-cyber-risk' => 'Legal Cyber Risk',
            'labor-law-governance' => 'Labor Law Governance',
            'compliance-supervision' => 'Compliance Supervision',
            'board-decision-support' => 'Board Decision Support',
            'disciplinary-adr' => 'Disciplinary Proceedings & ADR',
            'legal-financial-advisory' => 'Legal & Financial Advisory',
        ];
        public const SAVED_URL = 'https://calendar.app.google/SavedSchedule123';
        public const FALLBACK_URL = 'https://calendar.google.com/calendar/appointments/schedules/Fallback123';
        public const SERVICE_URL = 'https://calendar.google.com/calendar/u/0/appointments/schedules/Service123';

        public static array $config = [];
        public static int $databaseAttempts = 0;
    }
}

namespace App\Models {
    final class Setting
    {
        public static array $rows = [];
        public static array $reads = [];
        public static int $writes = 0;

        public static function find(string $key): ?array
        {
            self::$reads[] = $key;
            return self::$rows[$key] ?? null;
        }

        public static function put(string $key, string $value, ?int $userId = null): void
        {
            self::$writes++;
            throw new \RuntimeException('Booking GET must not write settings');
        }

        public static function forget(string $key): void
        {
            self::$writes++;
            throw new \RuntimeException('Booking GET must not delete settings');
        }
    }
}

namespace App\Core {
    final class View
    {
        public static array $calls = [];

        public static function page(string $template, array $variables = [], string $layout = 'public'): void
        {
            \expect($template === 'public/book' && $layout === 'public', 'Controller must render the public booking page');
            self::$calls[] = compact('template', 'variables', 'layout');
            // Render the real page, but never the application layout or bootstrap.
            extract($variables, EXTR_SKIP);
            require __DIR__ . '/../app/pages/public/book.php';
        }
    }
}

namespace {
    use App\Controllers\Pages\PublicSite\BookingController;
    use App\Core\View;
    use App\Models\Setting;
    use App\Services\BookingSettings;

    function expect(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function db(): never
    {
        BookingFlowFixture::$databaseAttempts++;
        throw new \RuntimeException('Database access is forbidden in this suite');
    }

    // In-memory helpers: no environment, application bootstrap, or persisted config.
    function config(?string $key = null, mixed $default = null): mixed
    {
        $value = BookingFlowFixture::$config;
        if ($key === null) {
            return $value;
        }
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function url(string $path = ''): string
    {
        $base = trim((string) config('base_path', ''), '/');
        return ($base === '' ? '' : '/' . $base) . '/' . ltrim($path, '/');
    }

    function timezone_label(string $name): string
    {
        expect($name === 'Asia/Dhaka', 'Controller must pass the configured timezone to its label helper');
        return 'UTC+06:00';
    }

    // Fail closed if a future change tries to load a real model/database/service.
    spl_autoload_register(static function (string $class): never {
        throw new \RuntimeException('Unexpected dependency in isolated booking suite: ' . $class);
    }, true, true);

    error_reporting(E_ALL);
    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new \ErrorException($message, 0, $severity, $file, $line);
    });
    $finished = false;
    register_shutdown_function(static function () use (&$finished): void {
        if (!$finished) {
            fwrite(STDERR, 'FAIL booking-flow suite exited before all tests completed' . PHP_EOL);
            exit(1);
        }
    });

    require __DIR__ . '/../app/Services/BookingSettings.php';
    require __DIR__ . '/../app/Controllers/Pages/PublicSite/BookingController.php';

    function capture(callable $action): string
    {
        ob_start();
        try {
            $action();
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    function renderTemplate(array $variables): string
    {
        return capture(static function () use ($variables): void {
            extract($variables, EXTR_SKIP);
            require __DIR__ . '/../app/pages/public/book.php';
        });
    }

    function renderBooking(array $query = [], array $settings = [], array $booking = [], string $basePath = ''): array
    {
        // This config file only returns defaults; loading it does not initialize the app.
        $defaults = require __DIR__ . '/../app/config/booking.php';
        BookingFlowFixture::$config = array_replace($defaults, [
            'booking' => array_replace($defaults['booking'] ?? [], $booking),
            'env' => 'production', 'timezone' => 'Asia/Dhaka', 'base_path' => $basePath,
        ]);
        BookingFlowFixture::$databaseAttempts = 0;
        Setting::$rows = [];
        foreach ($settings as $key => $value) {
            Setting::$rows[$key] = ['setting_value' => $value, 'updated_by' => null, 'updated_at' => '2026-01-01 00:00:00'];
        }
        Setting::$reads = [];
        Setting::$writes = 0;
        View::$calls = [];
        $_GET = $query;
        $_POST = [];
        $_SESSION = ['fixture' => 'untouched'];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $before = Setting::$rows;
        $html = capture(static fn () => BookingController::handle());
        expect(count(View::$calls) === 1, 'Controller must render exactly once');
        expect(Setting::$rows === $before && Setting::$writes === 0, 'Rendering must leave settings unchanged');
        expect(BookingFlowFixture::$databaseAttempts === 0, 'Rendering must not request a database connection');
        expect($_SESSION === ['fixture' => 'untouched'] && $_POST === [], 'Rendering must not create local booking/session data');
        expect(in_array(BookingSettings::KEY_ENABLED, Setting::$reads, true), 'Controller must read enabled settings through BookingSettings');
        expect(in_array(BookingSettings::KEY_URL, Setting::$reads, true), 'Controller must read saved URL through BookingSettings');
        return ['html' => $html, 'variables' => View::$calls[0]['variables']];
    }

    function attribute(string $tag, string $name): ?string
    {
        if (preg_match('/(?:^|\s)' . preg_quote($name, '/') . '\s*=\s*([\'"])(.*?)\1/is', $tag, $match) !== 1) {
            return null;
        }
        return html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    function hasAttribute(string $tag, string $name): bool
    {
        return preg_match('/\s' . preg_quote($name, '/') . '(?=\s|=|\/?>)/i', $tag) === 1;
    }

    function hasClass(string $tag, string $class): bool
    {
        return in_array($class, preg_split('/\s+/', attribute($tag, 'class') ?? '') ?: [], true);
    }

    function classTags(string $html, string $class): array
    {
        preg_match_all('/<[a-z][a-z0-9]*\b[^>]*>/i', $html, $tags);
        return array_values(array_filter($tags[0], static fn (string $tag): bool => hasClass($tag, $class)));
    }

    function elements(string $html, string $tag): array
    {
        preg_match_all('/<' . $tag . '\b([^>]*)>(.*?)<\/' . $tag . '>/is', $html, $matches, PREG_SET_ORDER);
        return $matches;
    }

    function calendarLinks(string $html): array
    {
        return array_values(array_filter(elements($html, 'a'), static function (array $link): bool {
            $href = attribute($link[1], 'href') ?? '';
            return hasClass($link[1], 'booking-continue-button')
                || str_contains($href, 'calendar.app.google') || str_contains($href, 'calendar.google.com');
        }));
    }

    function expectState(array $page, string $selected, bool $available, string $expectedUrl = ''): void
    {
        ['html' => $html, 'variables' => $variables] = $page;
        $selection = $selected === '';
        expect($variables['selected'] === $selected, 'Controller must validate the requested service');
        expect($variables['bookingAvailable'] === $available, 'Controller availability must match settings and URL validity');
        expect(count(elements($html, 'h1')) === 1, 'Every booking state must render exactly one h1');
        expect(count(classTags($html, 'booking-hero')) === ($selection ? 1 : 0), 'Hero must appear only during service selection');
        expect(count(classTags($html, 'booking-flow')) === ($selection ? 1 : 0), 'Service selection and scheduling must be mutually exclusive');
        expect(count(classTags($html, 'booking-schedule')) === ($selection ? 0 : 1), 'Scheduling must appear only after valid selection');
        expect(count(classTags($html, 'booking-continue-panel')) === (!$selection && $available ? 1 : 0), 'Focused step two must appear only when booking is available');
        expect(count(classTags($html, 'booking-unconfigured')) === (!$selection && !$available ? 1 : 0), 'Unavailable step two must replace the calendar panel');
        expect(preg_match('/<(?:iframe|script)\b/i', $html) === 0, 'Page must not embed a scheduler or run appointment scripts');
        expect(count(classTags($html, 'booking-dev-note')) === 0, 'Production visitors must not see developer configuration notes');
        expect(str_contains($html, 'Asia/Dhaka') && str_contains($html, 'UTC+06:00'), 'Booking must show configured timezone information');

        $forms = elements($html, 'form');
        $links = calendarLinks($html);
        expect(count($links) === (!$selection && $available ? 1 : 0), 'Only available step two may contain a calendar link');
        $changeLinks = array_values(array_filter(elements($html, 'a'), static fn (array $link): bool => stripos(strip_tags($link[2]), 'CHANGE SERVICE') !== false));
        expect(count($changeLinks) === ($selection ? 0 : 1), 'Every selected state must offer exactly one Change service link');

        if ($selection) {
            expect($variables['selectedService'] === null, 'Selection page must not receive a selected service');
            expect(count($forms) === 1 && hasClass($forms[0][1], 'booking-service-form'), 'Selection page must contain one service form');
            expect(strtolower(attribute($forms[0][1], 'method') ?? '') === 'get', 'Continue must use GET, not create an appointment');
            expect(attribute($forms[0][1], 'action') === url('/book'), 'Form action must preserve the deployment prefix and open the focused page from the top');
            expect(attribute(classTags($html, 'booking-flow')[0], 'id') === 'choose-service', 'Selection must expose the Change service target');
            preg_match_all('/<input\b[^>]*>/i', $forms[0][2], $inputs);
            $slugs = [];
            foreach ($inputs[0] as $input) {
                expect(attribute($input, 'type') === 'radio' && attribute($input, 'name') === 'service', 'Form must only request a service selection');
                expect(hasAttribute($input, 'required') && !hasAttribute($input, 'checked'), 'Initial/reset selection must be required and unchecked');
                $slugs[] = attribute($input, 'value');
            }
            expect($slugs === array_keys(BookingFlowFixture::SERVICES), 'All seven valid services must be offered exactly once');
            foreach (BookingFlowFixture::SERVICES as $title) {
                expect(str_contains($html, e($title)), 'Selection must show the escaped service name: ' . $title);
            }
            $buttons = elements($forms[0][2], 'button');
            expect(count($buttons) === 1 && attribute($buttons[0][1], 'type') === 'submit', 'Continue must submit the selected service');
            expect(str_contains($buttons[0][2], 'CONTINUE'), 'Selection submit must be labelled Continue');
            expect(hasAttribute($buttons[0][0], 'disabled') === !$available, 'Continue must be disabled when calendar booking is unavailable');
            $notices = classTags($html, 'booking-unavailable-inline');
            expect(count($notices) === ($available ? 0 : 1), 'Unavailable selection must explain why Continue is disabled');
            if (!$available) {
                expect(attribute($notices[0], 'role') === 'status', 'Unavailable selection notice must be accessible');
                expect(str_contains($html, 'Appointment booking is currently unavailable.') && str_contains($html, 'Email or call the firm'), 'Selection must honestly explain unavailability and the alternative');
            }
            return;
        }

        expect($forms === [], 'Step two must not repeat selection or create a local appointment form');
        expect($variables['selectedService'] === $variables['services'][$selected], 'Controller must pass the selected service details');
        expect(attribute(classTags($html, 'booking-schedule')[0], 'id') === 'schedule', 'Continue destination must exist on step two');
        expect(attribute($changeLinks[0][1], 'href') === url('/book') . '#choose-service', 'Change service must reset the query and respect the deployment prefix');
        if ($available) {
            expect(str_contains($html, 'Step two') && str_contains($html, 'Choose Your Date and Time.'), 'Continue must visibly advance to scheduling');
            expect(count(classTags($html, 'booking-selected')) === 1 && str_contains($html, e($variables['selectedService']['title'])), 'Step two must display the selected service');
            expect(strpos($html, classTags($html, 'booking-continue-panel')[0]) < strpos($html, '<h1'), 'Step-two h1 must be inside the focused panel');
            expect(attribute($links[0][1], 'href') === $expectedUrl, 'Calendar anchor must use the effective URL unchanged');
            expect(attribute($links[0][1], 'target') === '_blank', 'Calendar must open in a new tab');
            $rel = preg_split('/\s+/', attribute($links[0][1], 'rel') ?? '') ?: [];
            expect(in_array('noopener', $rel, true) && in_array('noreferrer', $rel, true), 'External calendar link must protect the opener');
            expect(str_contains($html, 'your selection is not sent to Google automatically'), 'Step two must not claim that the service was sent or an appointment created');
        } else {
            expect(str_contains(strip_tags(elements($html, 'h1')[0][2]), 'unavailable'), 'Unavailable step two must have an honest heading');
            $hrefs = array_map(static fn (array $link): ?string => attribute($link[1], 'href'), elements($html, 'a'));
            expect(count(array_filter($hrefs, static fn (?string $href): bool => str_starts_with($href ?? '', 'mailto:'))) === 1, 'Unavailable step two must offer email');
            expect(count(array_filter($hrefs, static fn (?string $href): bool => str_starts_with($href ?? '', 'tel:'))) === 1, 'Unavailable step two must offer telephone contact');
            expect(str_contains($html, 'Email or call the firm'), 'Unavailable step two must explain how to arrange a time');
        }
    }

    $tests = [];
    $tests['booking defaults are nested for dotted config lookups'] = static function (): void {
        $defaults = require __DIR__ . '/../app/config/booking.php';
        BookingFlowFixture::$config = $defaults;
        expect(config('booking.calendar_url', null) === '', 'Existing empty calendar_url must be nested under booking');
        $services = config('booking.services', null);
        expect(is_array($services) && array_keys($services) === array_keys(BookingFlowFixture::SERVICES), 'Nested config must retain all seven service keys');
        expect(array_filter($services, static fn (mixed $value): bool => $value !== '') === [], 'Default service URLs must remain empty');
        expect(!array_key_exists('calendar_url', $defaults) && !array_key_exists('services', $defaults), 'Booking settings must not remain at the config root');
        expect(BookingSettings::fallbackUrl() === '', 'Empty defaults must not invent a calendar URL');
    };

    foreach (['root' => '', '/a' => '/a'] as $deployment => $basePath) {
        $tests[$deployment . ' no selection shows only hero and service form'] = static function () use ($basePath): void {
            expectState(renderBooking([], ['booking_calendar_url' => BookingFlowFixture::SAVED_URL], [], $basePath), '', true);
        };

        foreach (BookingFlowFixture::SERVICES as $slug => $title) {
            $tests[$deployment . ' Continue advances ' . $slug] = static function () use ($basePath, $slug, $title): void {
                $page = renderBooking(['service' => $slug], ['booking_calendar_url' => BookingFlowFixture::SAVED_URL], [], $basePath);
                expect($page['variables']['selectedService']['title'] === $title, 'Controller must select the matching service name');
                expectState($page, $slug, true, BookingFlowFixture::SAVED_URL);
            };
        }

        foreach (['empty' => '', 'unknown' => 'not-a-service', 'case mismatch' => 'Corporate-Governance', 'empty array' => [], 'array value' => ['corporate-governance'], 'nested array' => ['service' => ['legal-cyber-risk']]] as $label => $requested) {
            $tests[$deployment . ' ' . $label . ' service resets to selection'] = static function () use ($basePath, $requested): void {
                $page = renderBooking(['service' => $requested], [], [
                    'calendar_url' => BookingFlowFixture::FALLBACK_URL,
                    'services' => ['not-a-service' => BookingFlowFixture::SERVICE_URL],
                ], $basePath);
                expectState($page, '', true);
                expect($page['variables']['bookingUrl'] === BookingFlowFixture::FALLBACK_URL, 'Invalid selection must not resolve an arbitrary per-service schedule');
            };
        }
    }

    // Each settings case exercises selection and step two at both deployment roots.
    $cases = [
        'no settings or URL' => [[], [], false, false, false, ''],
        'explicit enable with missing URL' => [['booking_enabled' => '1'], [], true, false, false, ''],
        'explicit disable overrides saved URL' => [['booking_enabled' => '0', 'booking_calendar_url' => BookingFlowFixture::SAVED_URL], [], false, false, false, BookingFlowFixture::SAVED_URL],
        'explicit disable overrides configured fallback' => [['booking_enabled' => '0'], ['calendar_url' => BookingFlowFixture::FALLBACK_URL], false, false, false, BookingFlowFixture::FALLBACK_URL],
        'invalid saved URL does not silently use fallback' => [['booking_enabled' => '1', 'booking_calendar_url' => 'https://example.test/schedule'], ['calendar_url' => BookingFlowFixture::FALLBACK_URL], true, false, true, ''],
        'invalid configured fallback' => [['booking_enabled' => '1'], ['calendar_url' => 'javascript:alert(1)'], true, false, true, ''],
        'invalid URL cannot auto-enable booking' => [['booking_calendar_url' => 'https://calendar.google.com/calendar/not-a-schedule'], [], false, false, false, ''],
        'valid saved URL wins over global and service fallback' => [['booking_calendar_url' => '  ' . BookingFlowFixture::SAVED_URL . '  '], ['calendar_url' => BookingFlowFixture::FALLBACK_URL, 'services' => ['corporate-governance' => BookingFlowFixture::SERVICE_URL]], true, true, false, BookingFlowFixture::SAVED_URL],
        'configured global fallback auto-enables booking' => [[], ['calendar_url' => BookingFlowFixture::FALLBACK_URL], true, true, false, BookingFlowFixture::FALLBACK_URL],
        'blank saved URL uses configured fallback' => [['booking_calendar_url' => '   '], ['calendar_url' => '  ' . BookingFlowFixture::FALLBACK_URL . '  '], true, true, false, BookingFlowFixture::FALLBACK_URL],
    ];
    foreach ($cases as $name => [$settings, $booking, $enabled, $available, $invalid, $effectiveUrl]) {
        $tests[$name] = static function () use ($settings, $booking, $enabled, $available, $invalid, $effectiveUrl): void {
            foreach (['', '/a'] as $basePath) {
                foreach (['', 'corporate-governance'] as $selected) {
                    $page = renderBooking($selected === '' ? [] : ['service' => $selected], $settings, $booking, $basePath);
                    expect($page['variables']['bookingEnabled'] === $enabled, 'Enabled state must honor saved settings before fallback inference');
                    expect($page['variables']['bookingInvalid'] === $invalid, 'Invalid and missing/disabled URLs must remain distinct');
                    expect($page['variables']['bookingUrl'] === $effectiveUrl, 'Controller must filter invalid URLs and preserve valid effective URLs');
                    expectState($page, $selected, $available, $effectiveUrl);
                }
            }
        };
    }

    $tests['service fallback uses the selected schedule and global fallback for other services'] = static function (): void {
        foreach (['', '/a'] as $basePath) {
            foreach (array_keys(BookingFlowFixture::SERVICES) as $slug) {
                $page = renderBooking(['service' => $slug], [], [
                    'calendar_url' => BookingFlowFixture::FALLBACK_URL,
                    'services' => ['corporate-governance' => BookingFlowFixture::SERVICE_URL],
                ], $basePath);
                expectState($page, $slug, true, $slug === 'corporate-governance' ? BookingFlowFixture::SERVICE_URL : BookingFlowFixture::FALLBACK_URL);
            }
        }
    };

    $tests['malformed Google URLs never render a calendar link'] = static function (): void {
        foreach (['https://calendar.app.google.evil.test/Abcd1234', 'https://calendar.app.google/abc', 'https://calendar.google.com/calendar/appointments', 'ftp://calendar.app.google/Abcd1234', 'not a URL'] as $invalidUrl) {
            foreach (['', 'corporate-governance'] as $selected) {
                $page = renderBooking(['service' => $selected], ['booking_enabled' => '1', 'booking_calendar_url' => $invalidUrl]);
                expect($page['variables']['bookingInvalid'] === true && $page['variables']['bookingUrl'] === '', 'Malformed URL must be rejected: ' . $invalidUrl);
                expectState($page, $selected, false);
            }
        }
    };

    $tests['calendar URL is escaped without changing its destination'] = static function (): void {
        $url = 'https://calendar.app.google/Escape123?note="><script>alert(1)</script>&guest=O\'Reilly';
        foreach (['saved', 'fallback'] as $source) {
            $page = renderBooking(['service' => 'disciplinary-adr'], $source === 'saved' ? ['booking_calendar_url' => $url] : [], $source === 'fallback' ? ['calendar_url' => $url] : []);
            expectState($page, 'disciplinary-adr', true, $url);
            expect(str_contains($page['html'], e($url)) && !str_contains($page['html'], $url), 'Calendar href must escape quotes, ampersands, and markup from ' . $source);
        }
    };

    $tests['real template escapes service names and summaries in both steps'] = static function (): void {
        $slug = 'corporate-governance';
        $title = 'Legal <script>alert("name")</script> & O\'Reilly';
        $summary = 'Advice <img src=x onerror="alert(1)"> & "details"';
        foreach (['', $slug] as $selected) {
            $page = renderBooking(['service' => $selected], ['booking_calendar_url' => BookingFlowFixture::SAVED_URL]);
            // Controller names are fixed constants; hostile names are template-only fixtures.
            $variables = $page['variables'];
            $variables['services'][$slug] = ['title' => $title, 'summary' => $summary];
            if ($selected !== '') {
                $variables['selectedService'] = $variables['services'][$slug];
            }
            $html = renderTemplate($variables);
            expect(count(elements($html, 'h1')) === 1, 'Escaped-name rendering must retain one h1');
            expect(str_contains($html, e($title)) && !str_contains($html, $title), 'Service titles must be escaped in each step');
            if ($selected === '') {
                expect(str_contains($html, e($summary)) && !str_contains($html, $summary), 'Service summaries must be escaped');
            } else {
                expect(substr_count($html, e($title)) === 2, 'Selected title and calendar-note reminder must both be escaped');
            }
            expect(preg_match('/<(?:script|img)\b/i', $html) === 0, 'Hostile names must not create executable HTML');
        }
    };

    $failures = 0;
    $output = [];
    foreach ($tests as $name => $test) {
        ob_start();
        try {
            $test();
            expect(ob_get_contents() === '', 'Tests must capture all rendered HTML');
            $output[] = 'PASS ' . $name;
        } catch (\Throwable $error) {
            $failures++;
            $output[] = 'FAIL ' . $name . ': ' . $error->getMessage();
        } finally {
            ob_end_clean();
        }
    }
    restore_error_handler();
    fwrite(STDOUT, implode(PHP_EOL, $output) . PHP_EOL);
    fwrite(STDOUT, sprintf('%d tests, %d failures%s', count($tests), $failures, PHP_EOL));
    $finished = true;
    exit($failures === 0 ? 0 : 1);
}
