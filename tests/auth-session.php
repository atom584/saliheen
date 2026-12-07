<?php
declare(strict_types=1);

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }
}

namespace App\Models {
    final class User
    {
        public static array $rows = [];
        public static int $writes = 0;
        public static bool $failWrites = false;

        public static function find(int $id): ?array
        {
            return self::$rows[$id] ?? null;
        }

        public static function findByEmail(string $email): ?array
        {
            foreach (self::$rows as $user) {
                if ($user['email'] === $email) {
                    return $user;
                }
            }
            return null;
        }

        public static function updatePasswordHashById(int $id, string $hash): void
        {
            if (self::$failWrites) {
                throw new \RuntimeException('Fixture write failure');
            }
            self::$rows[$id]['password_hash'] = $hash;
            self::$writes++;
        }

        public static function updatePasswordHash(int $id, string $hash): void
        {
            if ((self::$rows[$id]['status'] ?? null) === 'active') {
                self::updatePasswordHashById($id, $hash);
            }
        }
    }

    final class EmailToken
    {
        public static array $tokens = [];

        public static function consume(string $token, string $purpose): ?int
        {
            $id = self::$tokens[$purpose][$token] ?? null;
            unset(self::$tokens[$purpose][$token]);
            return $id;
        }
    }

    final class AuditLog
    {
        public static array $events = [];

        public static function record(string $event, ?string $subjectType = null, ?int $subjectId = null, array $meta = []): void
        {
            self::$events[] = compact('event', 'subjectType', 'subjectId', 'meta');
        }
    }
}

namespace {
    use App\Controllers\Pages\Client\AccountController;
    use App\Models\AuditLog;
    use App\Models\EmailToken;
    use App\Models\User;
    use App\Services\AuthService;

    // Load only the units under test, never the application bootstrap or database.
    require __DIR__ . '/../app/Services/AuthService.php';
    require __DIR__ . '/../app/Middleware/AuthMiddleware.php';
    require __DIR__ . '/../app/Controllers/Pages/Client/AccountController.php';

    final class MemorySessions implements \SessionHandlerInterface
    {
        public array $data = [];

        public function open(string $path, string $name): bool { return true; }
        public function close(): bool { return true; }
        public function read(string $id): string { return $this->data[$id] ?? ''; }
        public function write(string $id, string $data): bool { $this->data[$id] = $data; return true; }
        public function destroy(string $id): bool { unset($this->data[$id]); return true; }
        public function gc(int $max_lifetime): int|false { return 0; }
    }

    final class Redirected extends \RuntimeException {}

    function redirect(string $path): never
    {
        throw new Redirected($path);
    }

    function flash(string $type, string $message): void
    {
        $GLOBALS['flashes'][] = [$type, $message];
    }

    function wants_json(): bool { return false; }

    function expect(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function startSession(array $data = []): string
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session_id('');
        session_start();
        $_SESSION = $data;
        return session_id();
    }

    function resumeUser(string $id): ?array
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session_id($id);
        session_start();
        // A refresh models the empty static cache at the start of a new PHP request.
        return AuthService::currentUser(true);
    }

    function expectGuest(): void
    {
        expect(AuthService::currentUser() === null, 'Session must not resolve a user');
        foreach (['user_id', 'auth_password_fingerprint', 'authenticated_at', 'last_activity'] as $key) {
            expect(!array_key_exists($key, $_SESSION), 'Rejected session must clear ' . $key);
        }
    }

    function expectSameBinding(array $session, string $id): void
    {
        $current = $_SESSION;
        unset($session['last_activity'], $current['last_activity']);
        expect($current === $session && session_id() === $id, 'Rejected password change must not rotate or rebind');
    }

    function submitPassword(string $current, string $new, ?string $confirm = null): string
    {
        $_POST = ['current_password' => $current, 'password' => $new, 'password_confirm' => $confirm ?? $new];
        try {
            AccountController::password();
        } catch (Redirected $redirect) {
            return $redirect->getMessage();
        }
        throw new \RuntimeException('Password action must redirect');
    }

    error_reporting(E_ALL);
    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new \ErrorException($message, 0, $severity, $file, $line);
    });
    ini_set('session.use_cookies', '0');
    ini_set('session.use_strict_mode', '0');
    ini_set('session.cache_limiter', '');
    $sessions = new MemorySessions();
    session_set_save_handler($sessions, true);

    $password = 'CurrentPassword1';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $base = [
        'id' => 1, 'email' => 'first@example.test', 'password_hash' => $hash,
        'status' => 'active', 'role' => 'client', 'company_id' => 10,
        'auth_provider' => 'email', 'email_verified_at' => '2026-01-01 00:00:00',
    ];
    $fixtures = [
        1 => $base,
        2 => array_replace($base, ['id' => 2, 'email' => 'second@example.test']),
        3 => array_replace($base, ['id' => 3, 'email' => 'google@example.test', 'auth_provider' => 'google', 'password_hash' => null]),
        4 => array_replace($base, ['id' => 4, 'email' => 'apple@example.test', 'auth_provider' => 'apple', 'password_hash' => '']),
    ];

    $tests = [];
    $tests['normal login binds the password and rotates the session'] = static function () use ($password, $hash, $sessions): void {
        expectGuest();
        $oldId = session_id();
        $result = AuthService::authenticate(' FIRST@EXAMPLE.TEST ', $password);
        expect($result['ok'], 'Valid password must authenticate');
        expect(session_id() !== $oldId, 'Login must rotate the session ID');
        expect(!isset($sessions->data[$oldId]), 'Login must delete the old session');
        expect($_SESSION['user_id'] === 1, 'Login must set the user ID');
        expect(is_int($_SESSION['authenticated_at']) && is_int($_SESSION['last_activity']), 'Login must set timestamps');
        expect(preg_match('/^[a-f0-9]{64}$/', $_SESSION['auth_password_fingerprint']) === 1, 'Login must set a nonempty fingerprint');
        expect(!in_array($hash, $_SESSION, true) && !in_array($password, $_SESSION, true), 'Session must not contain the hash or password');
        expect(AuthService::currentUser()['id'] === 1, 'New session must resolve');
        expect(AuthService::currentUser()['id'] === 1, 'Cached session must resolve');
        expect(resumeUser(session_id())['id'] === 1, 'Session must resolve on the next request');
        expect(User::$writes === 0, 'Current hashes must not be rewritten');
    };

    $tests['legacy sessions fail closed without losing unrelated session data'] = static function (): void {
        $_SESSION = ['user_id' => 1, 'authenticated_at' => 1, 'last_activity' => 2, 'csrf' => 'fixture-csrf'];
        expectGuest();
        expect($_SESSION['csrf'] === 'fixture-csrf', 'Revocation must preserve unrelated session state');
    };

    $tests['missing and malformed fingerprints cannot bypass a cached user'] = static function (): void {
        foreach ([null, '', [], 123, false, str_repeat('0', 64)] as $invalid) {
            AuthService::login(User::find(1));
            expect(AuthService::currentUser()['id'] === 1, 'Fixture must warm the cache');
            $_SESSION['auth_password_fingerprint'] = $invalid;
            expectGuest();
        }
        AuthService::login(User::find(1));
        AuthService::currentUser();
        unset($_SESSION['auth_password_fingerprint']);
        expectGuest();
    };

    $tests['cached identity cannot survive a removed or swapped session user'] = static function (): void {
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $_SESSION['user_id'] = 2;
        expectGuest();
        AuthService::login(User::find(1));
        AuthService::currentUser();
        unset($_SESSION['user_id']);
        expectGuest();
    };

    $tests['database hash changes revoke the session on its next request'] = static function (): void {
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $id = session_id();
        User::updatePasswordHashById(1, password_hash('ExternalChange2', PASSWORD_DEFAULT));
        expect(resumeUser($id) === null, 'Changed DB hash must reject the old fingerprint');
        expectGuest();
    };

    $tests['deleted and suspended users cannot resume their sessions'] = static function (): void {
        AuthService::login(User::find(1));
        AuthService::currentUser();
        User::$rows[1]['status'] = 'suspended';
        expect(resumeUser(session_id()) === null, 'Suspended user must be rejected');
        expectGuest();
        AuthService::login(User::find(2));
        AuthService::currentUser();
        unset(User::$rows[2]);
        expect(resumeUser(session_id()) === null, 'Deleted user must be rejected');
        expectGuest();
    };

    $tests['login replaces cached identity and logout destroys authentication'] = static function () use ($sessions): void {
        AuthService::login(User::find(1));
        AuthService::currentUser();
        AuthService::login(User::find(2));
        expect(AuthService::currentUser()['id'] === 2, 'Login must clear the previous cached identity');
        $id = session_id();
        AuthService::logout();
        expect(session_status() === PHP_SESSION_NONE, 'Logout must destroy the active session');
        expect(!isset($sessions->data[$id]), 'Logout must remove stored session data');
        expect($_SESSION === [], 'Logout must clear all session state');
        expectGuest();
        startSession();
        AuthService::login(User::find(1));
        expect(AuthService::currentUser()['id'] === 1, 'Login after logout must work');
    };

    $tests['OAuth null and empty hashes are bound without bypassing validation'] = static function (): void {
        $fingerprints = [];
        foreach ([3, 4] as $userId) {
            AuthService::login(User::find($userId));
            $fingerprints[] = $_SESSION['auth_password_fingerprint'];
            expect(AuthService::currentUser()['id'] === $userId, 'OAuth-only user must resolve');
            expect(resumeUser(session_id())['id'] === $userId, 'OAuth session must survive a new request');
            $saved = $_SESSION;
            unset($_SESSION['auth_password_fingerprint']);
            expectGuest();
            $_SESSION = $saved;
            User::updatePasswordHashById($userId, password_hash('OAuthReset2', PASSWORD_DEFAULT));
            expect(AuthService::currentUser(true) === null, 'Setting an OAuth password must revoke the old session');
        }
        expect($fingerprints[0] !== $fingerprints[1], 'Empty-password fingerprints must be user-specific');
    };

    $tests['rehash login binds the newly persisted hash and revokes old sessions'] = static function () use ($password): void {
        User::$rows[1]['password_hash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
        $oldHash = User::$rows[1]['password_hash'];
        expect(password_needs_rehash($oldHash, PASSWORD_DEFAULT), 'Fixture must require rehash');
        AuthService::login(User::find(1));
        $oldSession = session_id();
        $oldFingerprint = $_SESSION['auth_password_fingerprint'];
        AuthService::currentUser();
        startSession();
        $result = AuthService::authenticate('first@example.test', $password);
        expect($result['ok'], 'Rehash login must succeed');
        expect(User::$rows[1]['password_hash'] !== $oldHash, 'Rehash must persist a new hash');
        expect($result['user']['password_hash'] === User::$rows[1]['password_hash'], 'Authentication result must use the new hash');
        expect($_SESSION['auth_password_fingerprint'] !== $oldFingerprint, 'Login must not bind the stale hash');
        expect(AuthService::currentUser()['id'] === 1, 'Rehashed session must resolve immediately');
        expect(resumeUser(session_id())['id'] === 1, 'Rehashed session must resolve next request');
        expect(resumeUser($oldSession) === null, 'Rehash must invalidate older sessions');
    };

    $tests['failed authentication never creates a password-bound session'] = static function () use ($password): void {
        $cases = [
            ['first@example.test', 'WrongPassword1', 'invalid_credentials'],
            ['missing@example.test', $password, 'invalid_credentials'],
            ['google@example.test', $password, 'provider_only'],
            ['apple@example.test', $password, 'provider_only'],
        ];
        User::$rows[2]['status'] = 'suspended';
        $cases[] = ['second@example.test', $password, 'suspended'];
        User::$rows[1]['email_verified_at'] = null;
        $cases[] = ['first@example.test', $password, 'unverified'];
        foreach ($cases as [$email, $attempt, $code]) {
            $result = AuthService::authenticate($email, $attempt);
            expect(!$result['ok'] && $result['code'] === $code, 'Authentication failure code must be preserved');
            expectGuest();
        }
        expect(User::$writes === 0, 'Failed authentication must not update a hash');
    };

    $tests['password reset revokes every previous session including the cached caller'] = static function (): void {
        AuthService::login(User::find(1));
        $otherSession = session_id();
        startSession();
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $oldFingerprint = $_SESSION['auth_password_fingerprint'];
        EmailToken::$tokens['reset']['valid-reset'] = 1;
        $user = AuthService::resetPassword('valid-reset', 'ResetPassword2');
        expect($user !== null && password_verify('ResetPassword2', $user['password_hash']), 'Reset must persist the new password');
        expect($_SESSION['auth_password_fingerprint'] === $oldFingerprint, 'Reset must not rebind the caller');
        expectGuest();
        expect(resumeUser($otherSession) === null, 'Reset must revoke other sessions');
        expect(AuthService::authenticate('first@example.test', 'ResetPassword2')['ok'], 'New password must allow a new login');
        expect(AuthService::currentUser()['id'] === 1, 'Fresh login after reset must resolve');
        expect(AuthService::resetPassword('valid-reset', 'AnotherPassword3') === null, 'Reset token must not be reusable');
    };

    $tests['invalid resets and resets of another user retain the current session'] = static function (): void {
        AuthService::login(User::find(2));
        AuthService::currentUser();
        $session = $_SESSION;
        expect(AuthService::resetPassword('invalid', 'ResetPassword2') === null, 'Invalid token must fail');
        expect(User::$writes === 0 && $_SESSION === $session, 'Invalid reset must not change credentials or session');
        EmailToken::$tokens['reset']['other-reset'] = 1;
        AuthService::resetPassword('other-reset', 'ResetPassword2');
        expect(AuthService::currentUser()['id'] === 2, 'Reset must not revoke another user');
        expect($_SESSION === $session, 'Another user reset must not rebind this session');
    };

    $tests['account password change validates the current password before rebinding'] = static function () use ($hash): void {
        AuthService::login(User::find(1));
        $otherSession = session_id();
        startSession();
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $id = session_id();
        $session = $_SESSION;
        expect(submitPassword('Incorrect1', 'NewPassword2') === '/client/settings#password', 'Invalid current password must redirect to password settings');
        expect(User::$rows[1]['password_hash'] === $hash && User::$writes === 0, 'Invalid current password must not update the DB');
        expectSameBinding($session, $id);
        expect($GLOBALS['flashes'][0][0] === 'error', 'Invalid current password must report an error');
        expect(AuthService::currentUser()['id'] === 1, 'Initiating session must remain valid');
        expect(resumeUser($otherSession)['id'] === 1, 'Other session must remain valid');
    };

    $tests['account password policy failures cannot update or rebind'] = static function () use ($password): void {
        AuthService::login(User::find(1));
        $id = session_id();
        $session = $_SESSION;
        foreach ([['short1', 'short1'], [str_repeat('a', 73), str_repeat('a', 73)], ['abcdefgh', 'abcdefgh'], ['12345678', '12345678'], ['NewPassword2', 'Mismatch3']] as [$new, $confirm]) {
            submitPassword($password, $new, $confirm);
            expect(User::$writes === 0, 'Invalid new password must not alter credentials');
            expectSameBinding($session, $id);
        }
    };

    $tests['account password change retains only the initiating rotated session'] = static function () use ($password, $hash, $sessions): void {
        AuthService::login(User::find(1));
        $otherSession = session_id();
        startSession();
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $_SESSION['csrf'] = 'fixture-csrf';
        $oldId = session_id();
        $oldFingerprint = $_SESSION['auth_password_fingerprint'];
        expect(submitPassword($password, 'NewPassword2') === '/client/settings#password', 'Successful update must return to settings');
        $newId = session_id();
        expect($newId !== $oldId && !isset($sessions->data[$oldId]), 'Password change must rotate and delete the old session ID');
        expect(User::$rows[1]['password_hash'] !== $hash && password_verify('NewPassword2', User::$rows[1]['password_hash']), 'Password change must persist the new hash');
        expect($_SESSION['auth_password_fingerprint'] !== $oldFingerprint, 'Initiating session must be rebound');
        expect($_SESSION['csrf'] === 'fixture-csrf', 'Rebinding must preserve unrelated session data');
        expect(AuthService::currentUser()['password_hash'] === User::$rows[1]['password_hash'], 'Password change must invalidate the old cached user');
        expect(resumeUser($newId)['id'] === 1, 'Initiating session must survive its next request');
        $visible = json_encode([$GLOBALS['flashes'], AuditLog::$events], JSON_THROW_ON_ERROR);
        foreach ([$hash, User::$rows[1]['password_hash'], $oldFingerprint, $_SESSION['auth_password_fingerprint']] as $secret) {
            expect(!str_contains($visible, $secret), 'Password hashes and fingerprints must not enter messages or audit metadata');
        }
        expect(resumeUser($otherSession) === null, 'Other session must be revoked');
        expectGuest();
    };

    $tests['OAuth account settings cannot create a local password'] = static function (): void {
        foreach ([3, 4] as $id) {
            AuthService::login(User::find($id));
            $session = $_SESSION;
            $sessionId = session_id();
            expect(submitPassword('', 'NewPassword2') === '/client/settings', 'OAuth-only account must reject password settings');
            expect(User::$writes === 0, 'OAuth rejection must not update credentials');
            expectSameBinding($session, $sessionId);
            expect(AuthService::currentUser()['id'] === $id, 'OAuth session must remain valid');
        }
    };

    $tests['failed password persistence cannot rebind the current session'] = static function () use ($password, $hash): void {
        AuthService::login(User::find(1));
        AuthService::currentUser();
        $session = $_SESSION;
        $id = session_id();
        User::$failWrites = true;
        try {
            submitPassword($password, 'NewPassword2');
            throw new \RuntimeException('Expected fixture write failure');
        } catch (\RuntimeException $error) {
            expect($error->getMessage() === 'Fixture write failure', 'Persistence failure must propagate');
        }
        expect(User::$rows[1]['password_hash'] === $hash, 'Failed write must retain the original hash');
        expectSameBinding($session, $id);
        expect(AuthService::currentUser()['id'] === 1, 'Failed write must retain the valid current session');
    };

    $failures = 0;
    $output = [];
    foreach ($tests as $name => $test) {
        try {
            startSession();
            User::$rows = $fixtures;
            User::$writes = 0;
            User::$failWrites = false;
            EmailToken::$tokens = [];
            AuditLog::$events = [];
            $GLOBALS['flashes'] = [];
            $_POST = [];
            AuthService::currentUser(true);
            $test();
            $output[] = 'PASS ' . $name;
        } catch (\Throwable $error) {
            $failures++;
            $output[] = 'FAIL ' . $name . ': ' . $error->getMessage();
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    restore_error_handler();
    fwrite(STDOUT, implode(PHP_EOL, $output) . PHP_EOL);
    fwrite(STDOUT, sprintf('%d tests, %d failures%s', count($tests), $failures, PHP_EOL));
    exit($failures === 0 ? 0 : 1);
}
