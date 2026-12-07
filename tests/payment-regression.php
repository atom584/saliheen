<?php
declare(strict_types=1);

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }
}

namespace PaymentRegression {
    final class Fixtures
    {
        public static Connection $db;
        public static array $config = [];
        public static array $responses = [];
        public static array $requests = [];
        public static array $mail = [];
        public static array $audit = [];
        public static mixed $duringTransport = null;

        public static function reset(): void
        {
            self::$db = new Connection();
            self::$db->invoices[1] = [
                'id' => 1, 'company_id' => 2, 'request_id' => 3, 'status' => 'sent',
                'amount' => '100.00', 'currency' => 'BDT', 'paid_at' => null,
            ];
            self::$config = [
                'payments.currency' => 'BDT', 'payments.sslcommerz.store_id' => 'test-store',
                'payments.sslcommerz.store_password' => 'test-password', 'payments.sslcommerz.sandbox' => true,
            ];
            self::$responses = self::$requests = self::$mail = self::$audit = [];
            self::$duringTransport = null;
        }

        public static function payment(string $method = 'sslcommerz', string $status = 'initiated'): int
        {
            $id = count(self::$db->payments) + 1;
            self::$db->payments[$id] = [
                'id' => $id, 'invoice_id' => 1, 'company_id' => 2, 'user_id' => 4,
                'method' => $method, 'status' => $status, 'amount' => '100.00', 'currency' => 'BDT',
                'gateway_tran_id' => $method === 'sslcommerz' ? 'SA-test-' . $id : null,
                'transaction_ref' => null, 'gateway_val_id' => null, 'gateway_payload' => null,
            ];
            return $id;
        }

        public static function respond(mixed $payload, int $http = 200): void
        {
            self::$responses[] = ['body' => is_array($payload) ? json_encode($payload) : $payload, 'http' => $http];
        }

        public static function valid(int $id = 1, array $override = []): array
        {
            return array_replace([
                'status' => 'VALID', 'tran_id' => self::$db->payments[$id]['gateway_tran_id'],
                'amount' => '100.00', 'currency' => 'BDT',
            ], $override);
        }

        public static function callback(int $id = 1, array $override = []): array
        {
            return \App\Services\PaymentService::handleCallback(array_replace([
                'tran_id' => self::$db->payments[$id]['gateway_tran_id'], 'val_id' => 'validation-test', 'status' => 'VALID',
            ], $override));
        }

        public static function state(): array
        {
            return [self::$db->invoices, self::$db->payments, self::$db->messages, self::$mail, self::$audit, self::$db->paidWrites, self::$db->verifiedWrites];
        }
    }

    final class Connection
    {
        public array $invoices = [];
        public array $payments = [];
        public array $messages = [];
        public array $queries = [];
        public array $locks = [];
        public int $paidWrites = 0;
        public int $verifiedWrites = 0;
        private ?array $snapshot = null;

        public function beginTransaction(): void
        {
            check($this->snapshot === null, 'Nested transaction');
            $this->snapshot = [$this->invoices, $this->payments, $this->messages, $this->paidWrites, $this->verifiedWrites];
        }

        public function inTransaction(): bool { return $this->snapshot !== null; }
        public function commit(): void { $this->snapshot = null; $this->locks = []; }
        public function rollBack(): void
        {
            check($this->snapshot !== null, 'Rollback outside transaction');
            [$this->invoices, $this->payments, $this->messages, $this->paidWrites, $this->verifiedWrites] = $this->snapshot;
            $this->commit();
        }
        public function prepare(string $sql): Statement { return new Statement($this, $sql); }
        public function query(string $sql): Statement { $stmt = $this->prepare($sql); $stmt->execute(); return $stmt; }
        public function lastInsertId(): string { return (string) max(array_keys($this->payments)); }

        public function lock(string $table, int $id): void
        {
            check($this->inTransaction(), 'Lock outside transaction');
            if ($table === 'payments' && isset($this->payments[$id])) {
                $this->requireLock('invoices', (int) $this->payments[$id]['invoice_id']);
            }
            $this->locks[$table . ':' . $id] = true;
        }
        public function requireLock(string $table, int $id): void
        {
            check(isset($this->locks[$table . ':' . $id]), 'Missing ' . $table . ' lock for ' . $id);
        }
    }

    final class Statement
    {
        private array $rows = [];
        public function __construct(private Connection $db, private string $sql) {}
        public function fetch(): array|false { return array_shift($this->rows) ?? false; }
        public function fetchAll(): array { return $this->rows; }
        public function fetchColumn(): mixed { return $this->rows === [] ? false : reset($this->rows[0]); }

        public function execute(array $params = []): void
        {
            $sql = preg_replace('/\s+/', ' ', trim($this->sql));
            $this->db->queries[] = $sql;
            $id = (int) ($params[':id'] ?? 0);
            if (str_starts_with($sql, 'INSERT INTO payments')) {
                $this->db->requireLock('invoices', (int) $params[':invoice']);
                $id = count($this->db->payments) + 1;
                $this->db->payments[$id] = [
                    'id' => $id, 'invoice_id' => $params[':invoice'], 'company_id' => $params[':company'],
                    'user_id' => $params[':user'], 'method' => $params[':method'], 'amount' => $params[':amount'],
                    'currency' => $params[':currency'], 'status' => $params[':status'],
                    'payer_reference' => $params[':payer'], 'transaction_ref' => $params[':transaction'],
                    'note' => $params[':note'], 'gateway_tran_id' => $params[':gateway'],
                    'gateway_val_id' => null, 'gateway_payload' => null,
                ];
                $this->db->lock('payments', $id);
            } elseif ($sql === 'SELECT * FROM invoices WHERE id = :id FOR UPDATE') {
                $this->db->lock('invoices', $id);
                $this->rows = isset($this->db->invoices[$id]) ? [$this->db->invoices[$id]] : [];
            } elseif ($sql === 'SELECT * FROM payments WHERE id = :id FOR UPDATE') {
                $this->db->lock('payments', $id);
                $this->rows = isset($this->db->payments[$id]) ? [$this->db->payments[$id]] : [];
            } elseif (str_contains($sql, 'WHERE gateway_tran_id = :tran')) {
                $this->rows = array_values(array_filter($this->db->payments, fn ($p) => $p['gateway_tran_id'] === $params[':tran']));
            } elseif (str_contains($sql, 'WHERE p.id = :id LIMIT 1')) {
                $this->rows = isset($this->db->payments[$id]) ? [$this->db->payments[$id] + ['submitted_email' => 'client@example.test']] : [];
            } elseif (str_contains($sql, 'WHERE i.id = :id LIMIT 1')) {
                $this->rows = isset($this->db->invoices[$id]) ? [$this->db->invoices[$id]] : [];
            } elseif (str_starts_with($sql, 'UPDATE payments SET transaction_ref')) {
                check(str_contains($sql, "AND status = 'initiated'"), 'Checkout persistence must not overwrite a callback');
                if ($this->db->payments[$id]['status'] === 'initiated') {
                    $this->db->payments[$id]['transaction_ref'] = $params[':ref'];
                }
            } elseif (str_starts_with($sql, 'UPDATE payments SET status')) {
                $this->db->requireLock('payments', $id);
                $this->db->payments[$id]['status'] = $params[':status'];
                if ($params[':payload'] !== null) { $this->db->payments[$id]['gateway_payload'] = $params[':payload']; }
                if ($params[':status'] === 'verified') { $this->db->verifiedWrites++; }
            } elseif (str_starts_with($sql, 'UPDATE payments SET gateway_val_id')) {
                $this->db->requireLock('payments', $id);
                $this->db->payments[$id]['gateway_val_id'] = $params[':val'];
                $this->db->payments[$id]['gateway_payload'] = $params[':payload'];
            } elseif (str_starts_with($sql, 'UPDATE invoices SET status')) {
                $this->db->requireLock('invoices', $id);
                $status = $params[':status'] ?? 'paid';
                $this->db->invoices[$id]['status'] = $status;
                if ($status === 'paid') {
                    $this->db->paidWrites++;
                    $this->db->invoices[$id]['paid_at'] = 'paid-once-' . $this->db->paidWrites;
                }
            } elseif (str_starts_with($sql, 'SELECT id FROM payments WHERE invoice_id')) {
                check(str_ends_with($sql, 'FOR UPDATE'), 'Pending advice must use a current locking read');
                $this->db->requireLock('invoices', $id);
                $this->rows = array_values(array_filter($this->db->payments, fn ($p) => $p['invoice_id'] === $id && $p['status'] === 'submitted'
                    && (!str_contains($sql, "method IN ('bkash', 'bank')") || in_array($p['method'], ['bkash', 'bank'], true))));
            } elseif (str_contains($sql, "WHERE p.status = 'submitted'")) {
                $this->rows = array_values(array_filter($this->db->payments, fn ($p) => $p['status'] === 'submitted'
                    && (!str_contains($sql, "p.method IN ('bkash', 'bank')") || in_array($p['method'], ['bkash', 'bank'], true))));
            } elseif (str_contains($sql, 'AS awaiting_amount')) {
                check(str_contains($sql, "p.status = 'submitted' AND p.method IN ('bkash', 'bank')"), 'Awaiting totals must exclude online attempts');
                $manual = array_filter($this->db->payments, fn ($p) => $p['status'] === 'submitted' && in_array($p['method'], ['bank', 'bkash'], true));
                $this->rows = [['awaiting_amount' => array_sum(array_column($manual, 'amount'))]];
            } elseif (str_starts_with($sql, 'SELECT COUNT(*) FROM payments p')) {
                check(str_contains($sql, "p.method IN ('bkash', 'bank')"), 'Submitted history count must exclude online attempts');
                $this->rows = [[0 => count(array_filter($this->db->payments, fn ($p) => $p['status'] === $params[':status'] && in_array($p['method'], ['bank', 'bkash'], true)))]];
            } elseif (str_contains($sql, 'AS pending_payments')) {
                check(str_contains($sql, "pay.status = 'submitted' AND pay.method IN ('bkash', 'bank')"), 'Invoice pending count must exclude online attempts');
            } elseif (str_contains($sql, 'AS payment_count')) {
                check(str_contains($sql, "p2.status = 'verified' OR (p2.status = 'submitted' AND p2.method IN ('bkash', 'bank'))"), 'Invoice payment count must exclude unvalidated online attempts');
            } elseif (str_contains($sql, 'AS pending_verification') || str_contains($sql, 'AS awaiting')) {
                check(str_contains($sql, "status = 'awaiting_verification' AND EXISTS ( SELECT 1 FROM payments p WHERE p.invoice_id = invoices.id AND p.status = 'submitted' AND p.method IN ('bkash', 'bank')"), 'Invoice summary must require pending manual advice');
            } else {
                throw new \RuntimeException('Unhandled fixture SQL: ' . $sql);
            }
        }
    }

    function check(bool $condition, string $message): void
    {
        if (!$condition) { throw new \RuntimeException($message); }
    }
}

namespace App\Database {
    final class Database
    {
        public static function connection(): \PaymentRegression\Connection { return \PaymentRegression\Fixtures::$db; }
    }
}

namespace App\Models {
    final class AuditLog
    {
        public static function record(mixed ...$args): void { \PaymentRegression\Fixtures::$audit[] = $args; }
    }
    final class ServiceRequestMessage
    {
        public static function create(mixed ...$args): void
        {
            \PaymentRegression\check(\PaymentRegression\Fixtures::$db->inTransaction(), 'Message outside transaction');
            \PaymentRegression\Fixtures::$db->messages[] = $args;
        }
    }
}

namespace App\Services {
    final class MailService
    {
        public static function paymentVerified(mixed ...$args): void { \PaymentRegression\Fixtures::$mail[] = $args; }
    }
    function function_exists(string $name): bool { return $name === 'curl_init' || \function_exists($name); }
    function curl_init(string $url): object { return (object) ['url' => $url, 'options' => [], 'response' => null]; }
    function curl_setopt_array(object $handle, array $options): bool { $handle->options = $options; return true; }
    function curl_setopt(object $handle, int $option, mixed $value): bool { $handle->options[$option] = $value; return true; }
    function curl_exec(object $handle): string|false
    {
        \PaymentRegression\check(!\PaymentRegression\Fixtures::$db->inTransaction(), 'Network I/O must not hold database locks');
        \PaymentRegression\check(\PaymentRegression\Fixtures::$responses !== [], 'Unexpected transport request; real network is forbidden');
        $handle->response = array_shift(\PaymentRegression\Fixtures::$responses);
        \PaymentRegression\Fixtures::$requests[] = [$handle->url, $handle->options];
        if (\PaymentRegression\Fixtures::$duringTransport !== null) {
            $hook = \PaymentRegression\Fixtures::$duringTransport;
            \PaymentRegression\Fixtures::$duringTransport = null;
            $hook();
        }
        return $handle->response['body'];
    }
    function curl_error(object $handle): string { return $handle->response['body'] === false ? 'Test transport unavailable' : ''; }
    function curl_getinfo(object $handle, int $option): int { return $handle->response['http']; }
    function curl_close(object $handle): void {}
    function file_get_contents(mixed ...$args): never { throw new \RuntimeException('Unexpected stream transport'); }
}

namespace {
    use App\Models\Invoice;
    use App\Models\Payment;
    use App\Services\BillingService;
    use App\Services\PaymentService;
    use PaymentRegression\Fixtures as F;
    use function PaymentRegression\check;

    function config(string $key, mixed $default = null): mixed { return F::$config[$key] ?? $default; }
    function absolute_url(string $path): string { return 'https://portal.example.test' . $path; }
    function invoice_reference(int $id): string { return 'INV-' . $id; }
    function payment_method_label(string $method): string { return $method; }

    foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_TIMEOUT', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_SSL_VERIFYPEER', 'CURLOPT_SSL_VERIFYHOST', 'CURLOPT_USERAGENT', 'CURLOPT_POST', 'CURLOPT_POSTFIELDS', 'CURLINFO_HTTP_CODE'] as $index => $constant) {
        if (!defined($constant)) { define($constant, 10000 + $index); }
    }
    require __DIR__ . '/../app/Models/Payment.php';
    require __DIR__ . '/../app/Models/Invoice.php';
    require __DIR__ . '/../app/Services/PaymentSettings.php';
    require __DIR__ . '/../app/Services/BillingService.php';
    require __DIR__ . '/../app/Services/PaymentService.php';

    $tests = [];
    $user = ['id' => 4, 'company_id' => 2, 'email' => 'client@example.test'];
    $admin = ['id' => 5];
    $checkout = ['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/checkout', 'sessionkey' => 'test-session'];

    $tests['manual actions refuse online attempts, including legacy submitted'] = function () use ($admin, $user): void {
        check(!BillingService::submitManualPayment(F::$db->invoices[1], $user, 'sslcommerz', 'TEST-123', '')['ok'], 'Online advice accepted as manual submission');
        check(F::$db->payments === [], 'Invalid manual method created a payment');
        foreach (['initiated', 'submitted', 'failed', 'verified'] as $status) {
            F::reset(); F::payment('sslcommerz', $status);
            $before = F::state();
            check(!BillingService::verifyPayment(1, $admin)['ok'], 'Online attempt manually verified');
            check(!BillingService::rejectPayment(1, $admin, 'test')['ok'], 'Online attempt manually rejected');
            check(F::state() === $before, 'Manual gateway refusal changed state');
        }
    };
    $tests['missing credentials are unavailable without writes or transport'] = function () use ($user): void {
        F::$config['payments.sslcommerz.store_password'] = '';
        $before = F::state();
        check(!PaymentService::startSslcommerz(F::$db->invoices[1], $user, 'Test')['ok'], 'Unconfigured gateway available');
        check(F::state() === $before && F::$requests === [], 'Unconfigured start had side effects');
        F::payment(); $before = F::state();
        check(!F::callback()['ok'] && F::state() === $before && F::$requests === [], 'Unconfigured callback had side effects');
    };
    $tests['checkout initiation and retry leave invoice open for manual advice'] = function () use ($user, $checkout): void {
        F::$config['payments.currency'] = 'USD';
        for ($i = 0; $i < 2; $i++) {
            F::respond($checkout);
            check(PaymentService::startSslcommerz(F::$db->invoices[1], $user, 'Test')['ok'], 'Checkout retry unavailable');
            check(F::$db->invoices[1]['status'] === 'sent', 'Checkout blocked invoice');
        }
        check(count(F::$db->payments) === 2, 'Missing separate online attempts');
        check(F::$db->payments[1]['gateway_tran_id'] !== F::$db->payments[2]['gateway_tran_id'], 'Transaction reference reused');
        foreach (F::$db->payments as $payment) {
            check($payment['status'] === 'initiated' && $payment['currency'] === 'BDT', 'Incorrect online attempt state/currency');
        }
        check(Payment::pendingForAdmin() === [], 'Online attempt entered manual queue');
        check(BillingService::submitManualPayment(F::$db->invoices[1], $user, 'bank', 'BANK-123', '')['ok'], 'Checkout blocked manual advice');
        check(count(Payment::pendingForAdmin()) === 1, 'Manual queue missing advice');
    };
    $tests['unavailable checkout remains recoverable and invalid redirect is refused'] = function () use ($user): void {
        foreach ([false, ['status' => 'FAILED'], ['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sslcommerz.com.evil.test/pay']] as $response) {
            F::reset(); F::respond($response);
            check(!PaymentService::startSslcommerz(F::$db->invoices[1], $user, 'Test')['ok'], 'Bad checkout accepted');
            check(F::$db->invoices[1]['status'] === 'sent' && F::$db->payments[1]['status'] === 'initiated', 'Uncertain checkout became definitive failure');
        }
    };
    $tests['stale manual submit and checkout cannot overwrite paid or pending invoices'] = function () use ($user): void {
        foreach (['paid', 'void', 'draft', 'awaiting_verification'] as $status) {
            F::reset(); $stale = F::$db->invoices[1]; F::$db->invoices[1]['status'] = $status;
            $before = F::state();
            check(!BillingService::submitManualPayment($stale, $user, 'bank', 'BANK-123', '')['ok'], 'Stale advice accepted');
            check(!PaymentService::startSslcommerz($stale, $user, 'Test')['ok'], 'Stale checkout accepted');
            check(F::state() === $before && F::$requests === [], 'Stale request changed state');
        }
    };
    $tests['concurrent manual submissions re-read invoice and only first succeeds'] = function () use ($user): void {
        $stale = F::$db->invoices[1];
        check(BillingService::submitManualPayment($stale, $user, 'bkash', 'BKASH-123', '')['ok'], 'First advice refused');
        $before = F::state();
        check(!BillingService::submitManualPayment($stale, $user, 'bank', 'BANK-456', '')['ok'], 'Second advice accepted');
        check(F::state() === $before, 'Duplicate advice wrote state');
    };
    $tests['public failure, cancellation and missing validation cannot change state'] = function (): void {
        F::payment('sslcommerz', 'submitted'); F::$db->invoices[1]['status'] = 'awaiting_verification';
        foreach (['FAILED', 'CANCELLED', 'CANCELED', 'VALID'] as $status) {
            $before = F::state();
            check(!F::callback(1, ['status' => $status, 'val_id' => ''])['ok'], 'Unvalidated status accepted');
            check(F::state() === $before, 'Public callback changed state');
        }
        check(!PaymentService::handleCallback(['tran_id' => 'unknown', 'val_id' => 'test'])['ok'], 'Unknown transaction accepted');
        check(F::$requests === [], 'Unusable callback performed transport');
    };
    $tests['invalid provider fields and transport failures leave every state unchanged'] = function (): void {
        $overrides = [
            ['status' => 'INVALID'], ['status' => 'FAILED'], ['tran_id' => 'another-transaction'],
            ['amount' => '99.99'], ['amount' => '100.01'], ['amount' => '100.001'], ['amount' => null],
            ['amount' => '1e2'], ['amount' => []], ['currency' => 'USD'], ['currency' => ''], ['currency' => null],
        ];
        foreach (['sent', 'awaiting_verification', 'paid', 'void'] as $status) {
            F::reset(); F::payment(); F::$db->invoices[1]['status'] = $status;
            foreach ($overrides as $override) {
                F::respond(F::valid(1, $override)); $before = F::state();
                check(!F::callback()['ok'], 'Invalid validation accepted: ' . json_encode($override));
                check(F::state() === $before, 'Invalid callback mutated state');
            }
            foreach ([[false, 200], ['not-json', 200], ['true', 200], [F::valid(), 503], [F::valid(), 302]] as [$payload, $http]) {
                F::respond($payload, $http); $before = F::state();
                check(!F::callback()['ok'], 'Failed transport accepted');
                check(F::state() === $before, 'Failed transport mutated state');
            }
        }
    };
    $tests['authoritative success verifies once; duplicate callback has no side effects'] = function (): void {
        F::payment();
        F::respond(F::valid());
        check(F::callback(1, ['status' => 'CANCELLED', 'amount' => '1', 'currency' => 'USD'])['ok'], 'Authoritative response not used');
        check(F::$db->payments[1]['status'] === 'verified' && F::$db->invoices[1]['status'] === 'paid', 'Success not persisted');
        check(F::$db->paidWrites === 1 && F::$db->verifiedWrites === 1 && count(F::$db->messages) === 1 && count(F::$mail) === 1 && count(F::$audit) === 1, 'Success notifications/writes incorrect');
        $before = F::state(); F::respond(F::valid(1, ['status' => 'VALIDATED']));
        check(F::callback()['ok'] && F::state() === $before, 'Duplicate callback wrote state');
        check(!F::callback(1, ['status' => 'FAILED', 'val_id' => ''])['ok'] && F::state() === $before, 'Forged callback undid success');
    };
    $tests['validation retry and legacy submitted or failed attempts can recover'] = function (): void {
        foreach (['initiated', 'submitted', 'failed'] as $status) {
            F::reset(); F::payment('sslcommerz', $status);
            F::$db->invoices[1]['status'] = 'awaiting_verification';
            F::respond(false); check(!F::callback()['ok'], 'Transport failure accepted');
            F::respond(F::valid()); check(F::callback()['ok'], 'Retry failed to recover');
            check(F::$db->invoices[1]['status'] === 'paid', 'Recovery failed to mark invoice paid');
        }
    };
    $tests['callback rechecks payment/invoice after concurrent validated callback'] = function (): void {
        F::payment(); F::respond(F::valid()); F::respond(F::valid());
        F::$duringTransport = static function (): void { check(F::callback()['ok'], 'Competing callback failed'); };
        check(F::callback()['ok'], 'Outer callback not idempotent');
        check(F::$db->paidWrites === 1 && F::$db->verifiedWrites === 1 && count(F::$db->messages) === 1 && count(F::$mail) === 1, 'Concurrent callbacks duplicated side effects');
    };
    $tests['another successful attempt cannot pay an already-paid invoice again'] = function (): void {
        F::payment(); F::payment(); F::respond(F::valid(1)); F::respond(F::valid(2));
        check(F::callback(1)['ok'], 'First payment failed'); $before = F::state();
        check(!F::callback(2)['ok'] && F::state() === $before, 'Second attempt rewrote a paid invoice');
    };
    $tests['concurrent manual verification prevents callback from rewriting paid invoice'] = function () use ($admin): void {
        F::payment(); F::payment('bank', 'submitted'); F::$db->invoices[1]['status'] = 'awaiting_verification';
        F::respond(F::valid());
        F::$duringTransport = static function () use ($admin): void { check(BillingService::verifyPayment(2, $admin)['ok'], 'Manual verification failed'); };
        check(!F::callback()['ok'], 'Callback rewrote concurrent manual payment');
        check(F::$db->paidWrites === 1 && F::$db->verifiedWrites === 1 && count(F::$db->messages) === 1, 'Concurrent payment duplicated paid writes');
    };
    $tests['callback rechecks changed amount, currency and closed invoice'] = function (): void {
        foreach ([['amount' => '101.00'], ['currency' => 'USD'], ['status' => 'void'], ['status' => 'paid']] as $change) {
            F::reset(); F::payment(); F::respond(F::valid());
            F::$duringTransport = static function () use ($change): void { F::$db->invoices[1] = array_replace(F::$db->invoices[1], $change); };
            check(!F::callback()['ok'], 'Callback accepted stale invoice');
            check(F::$db->paidWrites === 0 && F::$db->payments[1]['status'] === 'initiated', 'Callback changed closed/mismatched invoice');
        }
        foreach ([['amount' => '99.00'], ['currency' => 'USD'], ['status' => 'rejected']] as $change) {
            F::reset(); F::payment(); F::$db->payments[1] = array_replace(F::$db->payments[1], $change); F::respond(F::valid());
            $before = F::state(); check(!F::callback()['ok'] && F::state() === $before, 'Callback ignored attempt mismatch/status');
        }
    };
    $tests['checkout response arriving after callback cannot downgrade verification'] = function () use ($user, $checkout): void {
        F::respond($checkout);
        F::$duringTransport = static function (): void { F::respond(F::valid()); check(F::callback()['ok'], 'Early callback failed'); };
        check(PaymentService::startSslcommerz(F::$db->invoices[1], $user, 'Test')['ok'], 'Checkout failed');
        check(F::$db->payments[1]['status'] === 'verified' && F::$db->invoices[1]['status'] === 'paid' && F::$db->paidWrites === 1, 'Late checkout downgraded payment');
    };
    $tests['manual verification remains supported and cannot pay closed invoices'] = function () use ($admin): void {
        foreach (['bank', 'bkash'] as $method) {
            F::reset(); F::payment($method, 'submitted'); F::$db->invoices[1]['status'] = 'awaiting_verification';
            check(BillingService::verifyPayment(1, $admin)['ok'], 'Manual advice verification failed');
            $before = F::state(); check(!BillingService::verifyPayment(1, $admin)['ok'] && F::state() === $before, 'Duplicate manual verification wrote state');
        }
        foreach (['paid', 'void', 'draft'] as $status) {
            F::reset(); F::payment('bank', 'submitted'); F::$db->invoices[1]['status'] = $status; $before = F::state();
            check(!BillingService::verifyPayment(1, $admin)['ok'] && F::state() === $before, 'Manual advice paid a closed invoice');
        }
    };
    $tests['manual rejection only waits for other manual advice and preserves closed invoices'] = function () use ($admin): void {
        foreach (['awaiting_verification', 'paid', 'void'] as $status) {
            F::reset(); F::payment('bank', 'submitted'); F::payment('sslcommerz', 'submitted'); F::$db->invoices[1]['status'] = $status;
            check(BillingService::rejectPayment(1, $admin, 'Not received')['ok'], 'Manual rejection failed');
            check(F::$db->invoices[1]['status'] === ($status === 'awaiting_verification' ? 'sent' : $status), 'Rejection corrupted invoice state');
        }
        F::reset(); F::payment('bank', 'submitted'); F::payment('bkash', 'submitted'); F::$db->invoices[1]['status'] = 'awaiting_verification';
        check(BillingService::rejectPayment(1, $admin, '')['ok'] && F::$db->invoices[1]['status'] === 'awaiting_verification', 'Other manual advice ignored');
    };
    $tests['admin receipt uses locked invoice and refuses gateway/closed invoices'] = function () use ($admin): void {
        $stale = F::$db->invoices[1];
        check(!BillingService::recordAdminReceipt($stale, $admin, 'sslcommerz', 'TEST-123', '')['ok'], 'Gateway receipt accepted');
        check(BillingService::recordAdminReceipt($stale, $admin, 'bank', 'BANK-123', '')['ok'], 'Offline receipt refused');
        $before = F::state();
        check(!BillingService::recordAdminReceipt($stale, $admin, 'bank', 'BANK-123', '')['ok'] && F::state() === $before, 'Stale admin receipt duplicated payment');
        F::reset(); $stale = F::$db->invoices[1]; F::$db->invoices[1]['status'] = 'void'; $before = F::state();
        check(!BillingService::recordAdminReceipt($stale, $admin, 'bkash', 'BKASH-123', '')['ok'] && F::state() === $before, 'Receipt paid void invoice');
    };
    $tests['manual queue, amounts and invoice counts exclude legacy submitted gateway attempts'] = function (): void {
        F::payment('sslcommerz', 'submitted'); F::payment('bank', 'submitted'); F::payment('bkash', 'submitted');
        check(count(Payment::pendingForAdmin()) === 2, 'Manual queue includes gateway attempt');
        check(Payment::historyTotals(null)['awaiting_amount'] === 200.0, 'Awaiting amount includes gateway attempt');
        check(Payment::historyCount(null, ['status' => 'submitted']) === 2, 'Submitted count includes gateway attempt');
        Invoice::adminList(); Invoice::forRequest(3); Invoice::companySummary(2); Invoice::adminSummary();
    };

    $failures = 0;
    foreach ($tests as $name => $test) {
        F::reset();
        try {
            $test();
            check(!F::$db->inTransaction(), 'Transaction left open');
            check(F::$responses === [], 'Unused fake transport response');
            print 'PASS ' . $name . PHP_EOL;
        } catch (\Throwable $error) {
            $failures++;
            fwrite(STDERR, 'FAIL ' . $name . ': ' . $error->getMessage() . PHP_EOL . $error->getTraceAsString() . PHP_EOL);
        }
    }
    print count($tests) . ' payment regression groups, ' . $failures . ' failures; isolated fixtures only.' . PHP_EOL;
    exit($failures === 0 ? 0 : 1);
}
