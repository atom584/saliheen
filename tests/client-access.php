<?php
declare(strict_types=1);

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }

    final class TerminalOperation extends \RuntimeException
    {
        public function __construct(public string $kind, public array $details = [])
        {
            parent::__construct($kind);
        }
    }

    final class ClientAccessFixture
    {
        public static bool $wantsJson = false;
        public static int $status = 200;
        public static array $operations = [];
        public static array $flashes = [];

        public static function reset(?array $user = null, bool $wantsJson = false): void
        {
            \App\Services\AuthService::$user = $user;
            self::$wantsJson = $wantsJson;
            self::$status = 200;
            self::$operations = [];
            self::$flashes = [];
            $_SESSION = ['fixture' => 'preserved'];
        }
    }
}

namespace App\Services {
    final class AuthService
    {
        public static ?array $user = null;

        public static function currentUser(bool $refresh = false): ?array
        {
            return self::$user;
        }
    }
}

namespace App\Core {
    final class View
    {
        public static function render(string $template, array $variables = []): void
        {
            \ClientAccessFixture::$operations[] = ['view', $template];
            // Stop before the real middleware's exit without rendering any HTML.
            throw new \TerminalOperation('view', compact('template', 'variables'));
        }
    }
}

namespace App\Middleware {
    function http_response_code(int $code = 0): int
    {
        if ($code === 0) {
            return \ClientAccessFixture::$status;
        }
        $previous = \ClientAccessFixture::$status;
        \ClientAccessFixture::$status = $code;
        \ClientAccessFixture::$operations[] = ['status', $code];
        // The unchanged role-denial branches exit directly after setting 403.
        if ($code === 403) {
            throw new \TerminalOperation('forbidden');
        }
        return $previous;
    }
}

namespace {
    use App\Middleware\AuthMiddleware;
    use App\Middleware\GuestMiddleware;
    use App\Services\AuthService;

    // No bootstrap, real auth service, session handler, database, or HTTP requests.
    require __DIR__ . '/../app/Middleware/AuthMiddleware.php';
    require __DIR__ . '/../app/Middleware/GuestMiddleware.php';

    function wants_json(): bool
    {
        return ClientAccessFixture::$wantsJson;
    }

    function json_response(array $payload, int $status = 200): never
    {
        ClientAccessFixture::$status = $status;
        ClientAccessFixture::$operations[] = ['json', $status];
        throw new TerminalOperation('json', $payload);
    }

    function redirect(string $path): never
    {
        ClientAccessFixture::$operations[] = ['redirect', $path];
        throw new TerminalOperation('redirect', ['path' => $path]);
    }

    function flash(string $type, string $message): void
    {
        ClientAccessFixture::$flashes[] = [$type, $message];
    }

    // Template-only helpers model deployment beneath /a without loading config.
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function url(string $path = ''): string
    {
        return '/a/' . ltrim($path, '/');
    }

    function asset_url(string $path): string
    {
        return url($path) . '?v=fixture-assets';
    }

    function csrf_token(): string
    {
        return 'fixture-csrf-"<&';
    }

    function expect(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function terminal(callable $action, string $kind): TerminalOperation
    {
        try {
            $action();
        } catch (TerminalOperation $operation) {
            expect($operation->kind === $kind, 'Expected ' . $kind . ', got ' . $operation->kind);
            return $operation;
        }
        throw new \RuntimeException('Expected terminal operation: ' . $kind);
    }

    function expectActivity(int $started): void
    {
        expect(isset($_SESSION['last_activity']) && is_int($_SESSION['last_activity']), 'Authenticated access must record activity');
        expect($_SESSION['last_activity'] >= $started && $_SESSION['last_activity'] <= time(), 'Activity must use the current time');
        expect($_SESSION['fixture'] === 'preserved', 'Access checks must preserve unrelated session state');
    }

    function expectRecovery(array $user, array $preceding = []): void
    {
        $operation = terminal(static fn () => AuthMiddleware::requireClient(), 'view');
        expect(ClientAccessFixture::$status === 409, 'Missing company HTML must set HTTP 409');
        expect($operation->details === ['template' => 'auth/company-unavailable', 'variables' => ['user' => $user]], 'Recovery must receive the signed-in user');
        expect(ClientAccessFixture::$operations === array_merge($preceding, [['status', 409], ['view', 'auth/company-unavailable']]), 'Recovery must render once after 409, without any redirect or JSON');
        expect(ClientAccessFixture::$flashes === [], 'Recovery must not produce a sign-in flash');
        expect(AuthService::$user === $user, 'Recovery must retain the authenticated identity');
    }

    function attribute(string $tag, string $name): ?string
    {
        if (preg_match('/(?:^|\s)' . preg_quote($name, '/') . '\s*=\s*([\'"])(.*?)\1/is', $tag, $match) !== 1) {
            return null;
        }
        return html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    error_reporting(E_ALL);
    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new \ErrorException($message, 0, $severity, $file, $line);
    });
    $finished = false;
    register_shutdown_function(static function () use (&$finished): void {
        if (!$finished) {
            fwrite(STDERR, 'FAIL client-access suite exited before all tests completed' . PHP_EOL);
            exit(1);
        }
    });

    $client = [
        'id' => 17, 'email' => 'client@example.test', 'role' => 'client',
        'status' => 'active', 'company_id' => 42,
        'password' => 'fixture-secret-password', 'password_hash' => 'fixture-secret-hash',
        'auth_password_fingerprint' => 'fixture-secret-fingerprint',
    ];
    $admin = array_replace($client, ['id' => 18, 'role' => 'admin', 'company_id' => null]);
    $modes = [
        'HTML' => [false, false],
        'explicit JSON' => [true, false],
        'inferred JSON' => [false, true],
    ];
    $tests = [];

    foreach (['NULL' => null, 'zero' => 0] as $label => $companyId) {
        $incomplete = array_replace($client, ['company_id' => $companyId]);
        $tests[$label . ' company HTML terminates at the 409 recovery view'] = static function () use ($incomplete): void {
            ClientAccessFixture::reset($incomplete);
            $started = time();
            expectRecovery($incomplete);
            expectActivity($started);
        };

        foreach (['explicit JSON' => [true, false], 'inferred JSON' => [false, true]] as $mode => [$explicit, $inferred]) {
            $tests[$label . ' company ' . $mode . ' retains profile_incomplete'] = static function () use ($incomplete, $explicit, $inferred): void {
                ClientAccessFixture::reset($incomplete, $inferred);
                $operation = terminal(static fn () => AuthMiddleware::requireClient($explicit), 'json');
                expect(ClientAccessFixture::$status === 409, 'Missing company JSON must return HTTP 409');
                expect($operation->details === ['ok' => false, 'error' => 'Company profile incomplete.', 'code' => 'profile_incomplete'], 'Incomplete-profile JSON contract must remain unchanged');
                expect(ClientAccessFixture::$operations === [['json', 409]], 'JSON must not render HTML or redirect');
                expect(ClientAccessFixture::$flashes === [], 'JSON must not set an HTML flash');
            };
        }

        $tests[$label . ' company guest-only redirect reaches recovery instead of looping'] = static function () use ($incomplete): void {
            ClientAccessFixture::reset($incomplete);
            $redirect = terminal(static fn () => GuestMiddleware::redirectIfSignedIn(), 'redirect');
            expect($redirect->details['path'] === '/client/dashboard', 'Signed-in client must leave the guest-only page for the dashboard');
            expectRecovery($incomplete, [['redirect', '/client/dashboard']]);
        };
    }

    foreach ($modes as $mode => [$explicit, $inferred]) {
        $tests['linked client returns normally for ' . $mode] = static function () use ($client, $explicit, $inferred): void {
            ClientAccessFixture::reset($client, $inferred);
            $started = time();
            expect(AuthMiddleware::requireClient($explicit) === $client, 'Linked client must receive the unchanged user array');
            expect(ClientAccessFixture::$operations === [] && ClientAccessFixture::$status === 200, 'Linked client must not redirect, render, or change status');
            expectActivity($started);
        };

        $tests['guests retain login protection for ' . $mode] = static function () use ($explicit, $inferred): void {
            foreach (['requireLogin', 'requireClient', 'requireAdmin'] as $method) {
                ClientAccessFixture::reset(null, $inferred);
                $operation = terminal(static fn () => AuthMiddleware::$method($explicit), $explicit || $inferred ? 'json' : 'redirect');
                if ($explicit || $inferred) {
                    expect(ClientAccessFixture::$status === 401, $method . ' must return JSON 401 for guests');
                    expect($operation->details === ['ok' => false, 'error' => 'Please sign in to continue.'], 'Guest JSON contract must remain unchanged');
                    expect(ClientAccessFixture::$operations === [['json', 401]], 'Guest JSON must not render or redirect');
                    expect(ClientAccessFixture::$flashes === [], 'Guest JSON must not flash');
                } else {
                    expect($operation->details['path'] === '/login', $method . ' must redirect guests to login');
                    expect(ClientAccessFixture::$operations === [['redirect', '/login']], 'Guests must not see recovery');
                    expect(ClientAccessFixture::$flashes === [['error', 'Please sign in to continue.']], 'Guest HTML must keep the sign-in flash');
                }
                expect($_SESSION === ['fixture' => 'preserved'], 'Guest denial must not record authenticated activity');
            }
        };

        $tests['admin without company is rejected from client access for ' . $mode] = static function () use ($admin, $explicit, $inferred): void {
            ClientAccessFixture::reset($admin, $inferred);
            $operation = terminal(static fn () => AuthMiddleware::requireClient($explicit), $explicit || $inferred ? 'json' : 'forbidden');
            expect(ClientAccessFixture::$status === 403, 'Role denial must take precedence over missing-company recovery');
            expect(ClientAccessFixture::$operations === [[$explicit || $inferred ? 'json' : 'status', 403]], 'Role denial must not redirect or render recovery');
            if ($explicit || $inferred) {
                expect($operation->details === ['ok' => false, 'error' => 'Client access only.'], 'Client role JSON denial must remain unchanged');
            }
        };

        $tests['admin access does not require a company for ' . $mode] = static function () use ($admin, $explicit, $inferred): void {
            ClientAccessFixture::reset($admin, $inferred);
            $started = time();
            expect(AuthMiddleware::requireAdmin($explicit) === $admin, 'Admin must retain access without a company');
            expect(ClientAccessFixture::$operations === [] && ClientAccessFixture::$status === 200, 'Admin success must not produce recovery or a response');
            expectActivity($started);
        };

        $tests['client remains excluded from admin access for ' . $mode] = static function () use ($client, $explicit, $inferred): void {
            ClientAccessFixture::reset(array_replace($client, ['company_id' => null]), $inferred);
            $operation = terminal(static fn () => AuthMiddleware::requireAdmin($explicit), $explicit || $inferred ? 'json' : 'forbidden');
            expect(ClientAccessFixture::$status === 403, 'Client must remain excluded from admin access');
            expect(ClientAccessFixture::$operations === [[$explicit || $inferred ? 'json' : 'status', 403]], 'Admin denial must not render company recovery');
            if ($explicit || $inferred) {
                expect($operation->details === ['ok' => false, 'error' => 'Administrator access only.'], 'Admin role JSON denial must remain unchanged');
            }
        };
    }

    $tests['login-only access permits an authenticated incomplete client'] = static function () use ($client): void {
        $incomplete = array_replace($client, ['company_id' => null]);
        ClientAccessFixture::reset($incomplete);
        expect(AuthMiddleware::requireLogin() === $incomplete, 'Company linkage must not become a login requirement');
        expect(ClientAccessFixture::$operations === [], 'Login-only access must not trigger recovery');
    };

    $tests['guest middleware lets unauthenticated visitors continue'] = static function (): void {
        ClientAccessFixture::reset();
        expect(GuestMiddleware::redirectIfSignedIn() === null, 'Guest middleware must return normally for guests');
        expect(ClientAccessFixture::$operations === [] && $_SESSION === ['fixture' => 'preserved'], 'Guest middleware must not mutate or redirect a guest');
    };

    $tests['guest middleware preserves linked-client and admin destinations'] = static function () use ($client, $admin): void {
        foreach ([[$client, '/client/dashboard'], [$admin, '/admin/dashboard']] as [$user, $destination]) {
            ClientAccessFixture::reset($user);
            $operation = terminal(static fn () => GuestMiddleware::redirectIfSignedIn(), 'redirect');
            expect($operation->details['path'] === $destination, 'Signed-in role must retain its dashboard destination');
            expect(ClientAccessFixture::$operations === [['redirect', $destination]], 'Guest middleware must only redirect');
        }
    };

    $tests['recovery template escapes identity and retains prefixed secure actions'] = static function () use ($client): void {
        $user = array_replace($client, [
            'company_id' => null,
            'email' => 'client+<script>alert("identity")</script>&\'@example.test',
        ]);
        $path = __DIR__ . '/../app/pages/auth/company-unavailable.php';
        expect(is_file($path), 'Recovery template must exist');
        ob_start();
        try {
            require $path;
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $escapedEmail = htmlspecialchars($user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        expect(str_contains($html, $escapedEmail) && !str_contains($html, $user['email']), 'Recovery must display only the escaped user email');
        foreach (['password', 'password_hash', 'auth_password_fingerprint'] as $key) {
            expect(!str_contains($html, $user[$key]), 'Recovery must not expose ' . $key);
        }
        expect(preg_match('/<input\b[^>]*(?:type|name)\s*=\s*[\'"]password[\'"]/i', $html) === 0, 'Recovery must not ask for a password');

        preg_match_all('/<(?:a|link|script|img|form)\b[^>]*>/i', $html, $tags);
        $hasAccountScript = false;
        foreach ($tags[0] as $tag) {
            foreach (['href', 'src', 'action', 'data-api'] as $name) {
                $value = attribute($tag, $name);
                if ($value === null || preg_match('/^(?:#|[a-z][a-z0-9+.-]*:)/i', $value) === 1) {
                    continue;
                }
                expect(str_starts_with($value, '/a/'), $name . ' must respect the /a deployment prefix: ' . $value);
            }
            if (preg_match('/^<script\b/i', $tag) === 1 && attribute($tag, 'src') === '/a/portal/account.js?v=fixture-assets') {
                $hasAccountScript = true;
            }
        }
        expect($hasAccountScript, 'Recovery must load versioned account.js for data-api submission');

        preg_match_all('/<a\b([^>]*)>(.*?)<\/a>/is', $html, $links, PREG_SET_ORDER);
        $hasRetry = false;
        foreach ($links as $link) {
            if (attribute($link[1], 'href') === '/a/client/dashboard' && preg_match('/\b(?:retry|try again)\b/i', strip_tags($link[2])) === 1) {
                $hasRetry = true;
            }
            expect(attribute($link[1], 'href') !== '/a/api/auth/logout.php', 'Logout must not be a GET link');
        }
        expect($hasRetry, 'Retry must link to the prefixed client dashboard');

        preg_match_all('/<form\b([^>]*)>(.*?)<\/form>/is', $html, $forms, PREG_SET_ORDER);
        $logoutForms = 0;
        foreach ($forms as $form) {
            if (attribute($form[1], 'data-api') !== '/a/api/auth/logout.php') {
                continue;
            }
            $logoutForms++;
            expect(strtolower(attribute($form[1], 'method') ?? '') === 'post', 'Logout form must use POST');
            expect(attribute($form[1], 'action') === '/a/api/auth/logout.php', 'Logout action must use the prefixed endpoint');
            expect(attribute($form[1], 'data-csrf') === csrf_token(), 'Logout JS must receive an escaped CSRF token');
            preg_match_all('/<input\b[^>]*>/i', $form[2], $inputs);
            $hasCsrf = false;
            foreach ($inputs[0] as $input) {
                if (attribute($input, 'name') === '_csrf') {
                    $hasCsrf = attribute($input, 'type') === 'hidden' && attribute($input, 'value') === csrf_token();
                }
            }
            expect($hasCsrf, 'Logout form must include the hidden CSRF token');
            expect(preg_match('/<(?:button|input)\b[^>]*\btype\s*=\s*[\'"]submit[\'"]/i', $form[2]) === 1, 'Logout form must have a submit control');
        }
        expect($logoutForms === 1, 'Recovery must provide one data-api logout form');
    };

    $failures = 0;
    $output = [];
    foreach ($tests as $name => $test) {
        ob_start();
        try {
            ClientAccessFixture::reset();
            $test();
            expect(ob_get_contents() === '', 'Middleware must not emit unexpected HTML or JSON');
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
