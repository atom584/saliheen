<?php
declare(strict_types=1);

$connected = (bool) $connected;
$enabled = (bool) $enabled;
$enabledInput = (bool) $enabledInput;
$urlValid = (bool) $urlValid;
$statusLabel = match ($status) {
    'enabled' => 'Booking enabled',
    'disabled' => 'Booking disabled',
    default => 'Needs a valid link',
};
$statusClass = match ($status) {
    'enabled' => 'is-on',
    'disabled' => 'is-off',
    default => 'is-error',
};
$sourceLabel = match ($source) {
    'admin' => 'Saved in this panel',
    'config' => 'Configuration file fallback',
    default => 'No link configured',
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#702632">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Website Settings | Admin | Saliheen &amp; Associates</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('/images/saliheen-favicon.svg') ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= url('/images/saliheen-favicon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/portal.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/settings.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/services.css') ?>">
  <script src="<?= asset_url('/portal/portal.js') ?>" defer></script>
  <script src="<?= asset_url('/portal/account.js') ?>" defer></script>
</head>
<body class="portal admin">
  <a class="skip" href="#main">Skip to content</a>

  <svg aria-hidden="true" style="position: absolute; width: 0; height: 0; overflow: hidden">
    <symbol id="i-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M2.8 20c0-3.5 2.8-6.3 6.2-6.3s6.2 2.8 6.2 6.3"/><path d="M16.6 5.4a3.2 3.2 0 0 1 0 6"/><path d="M18.4 20c0-2.6-.9-4.7-2.5-5.9"/></symbol>
    <symbol id="i-building" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/><path d="M10 21v-3h4v3"/></symbol>
    <symbol id="i-scale" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M8 21h8"/><path d="M5 7l-3 6h6L5 7Z"/><path d="M19 7l-3 6h6l-3-6Z"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 12.2l3 3 5.2-6"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.4-3 7.9-7 9-4-1.1-7-4.6-7-9V6l7-3Z"/><path d="M9 12l2 2 4-4"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
    <symbol id="i-briefcase" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7"/><path d="M3 12h18"/></symbol>
    <symbol id="i-gavel" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h8"/><path d="M14.5 3.5l6 6-2.8 2.8-6-6 2.8-2.8Z"/><path d="M12 6l-6 6 3 3 6-6"/><path d="M9 15l-4 4"/></symbol>
    <symbol id="i-bank" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10l9-6 9 6"/><path d="M5 10v9M9 10v9M15 10v9M19 10v9"/><path d="M3 21h18"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></symbol>
    <symbol id="i-folder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></symbol>
    <symbol id="i-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7"/><path d="M2 20h20"/></symbol>
    <symbol id="i-package" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></symbol>
    <symbol id="i-card" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/></symbol>
    <symbol id="i-id" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2.3"/><path d="M6.3 16.2c.4-1.5 1.4-2.3 2.7-2.3s2.3.8 2.7 2.3"/><path d="M15 10h3M15 14h3"/></symbol>
    <symbol id="i-msg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H8l-4 4V5Z"/><path d="M8 9h8M8 12h5"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 0 1 12 0c0 4 1.4 5.6 2 6H4c.6-.4 2-2 2-6Z"/><path d="M10 19a2 2 0 0 0 4 0"/></symbol>
    <symbol id="i-history" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3.2 12a8.8 8.8 0 1 0 2.6-6.2"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/></symbol>
    <symbol id="i-cog" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></symbol>
    <symbol id="i-back" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    <symbol id="i-doc" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h4"/></symbol>
  </svg>

  <?php App\Core\View::partial("admin-sidebar", ["sidebarActive" => "settings"]); ?>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu" id="menuBtn" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar"><svg viewBox="0 0 24 24"><use href="#i-menu"/></svg></button>
      <div class="crumbs"><span>Admin</span><span>/</span><strong>Website Settings</strong></div>
      <div class="top-actions">
        <span class="chip <?= $status === 'enabled' ? 'ok' : 'preview' ?>"><?= e($statusLabel) ?></span>
        <div class="avatar" title="<?= e($admin['full_name']) ?>"><?= e($initials ?: 'SA') ?></div>
      </div>
    </header>

    <main class="workspace" id="main">
      <?= $flashHtml ?>

      <div class="page-head">
        <div>
          <p class="eyebrow">Administration</p>
          <h1>Website Settings</h1>
          <p class="sub">Control the appointment schedule clients use to book consultations from the website.</p>
        </div>
        <div class="head-actions">
          <a class="btn ghost" href="<?= url('/book#choose-service') ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><use href="#i-calendar"/></svg>Open booking page</a>
          <a class="btn ghost" href="<?= url('/admin/dashboard') ?>"><svg viewBox="0 0 24 24"><use href="#i-back"/></svg>Dashboard</a>
        </div>
      </div>

      <div class="settings-grid" id="booking">
        <section class="card" aria-labelledby="bookingHeading">
          <div class="card-head">
            <div>
              <h2 id="bookingHeading">Appointment Schedule</h2>
              <p>The Google Calendar appointment schedule used by the public booking page.</p>
            </div>
            <span class="status-pill <?= e($statusClass) ?>"><i></i><?= e($statusLabel) ?></span>
          </div>

          <?php if ($formError !== null): ?>
            <div class="settings-warning" role="alert"><?= e($formError) ?></div>
          <?php elseif (!$urlValid): ?>
            <div class="settings-warning" role="alert">
              The saved link is not a valid Google Calendar appointment schedule. Clients cannot book until it is replaced.
            </div>
          <?php endif; ?>

          <form class="settings-form" method="post" action="<?= url('/admin/settings') ?>#booking">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save-booking">
            <input type="hidden" name="booking_enabled" value="0">

            <div class="settings-toggle">
              <div>
                <p class="settings-toggle-title">Online booking</p>
                <p class="hint">When disabled, the booking page shows an appointment booking unavailable message.</p>
              </div>
              <label class="switch">
                <input id="bookingEnabled" name="booking_enabled" type="checkbox" value="1" <?= $enabledInput ? 'checked' : '' ?>>
                <span class="switch-track" aria-hidden="true"></span>
                <span class="switch-state"><span class="on">Enabled</span><span class="off">Disabled</span></span>
              </label>
            </div>

            <div class="field">
              <label for="bookingUrl">Google Calendar booking URL</label>
              <input id="bookingUrl" name="booking_calendar_url" type="text" inputmode="url" spellcheck="false"
                     value="<?= e($inputValue) ?>"
                     placeholder="https://calendar.google.com/calendar/appointments/schedules/…"
                     aria-describedby="bookingUrlHint">
              <p class="hint" id="bookingUrlHint">
                Paste the full <code>calendar.google.com/calendar/appointments/schedules/…</code> link or the short
                <code>calendar.app.google/…</code> link from the appointment schedule's sharing options.
              </p>
            </div>
            <div class="settings-actions">
              <button class="btn solid" type="submit"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg>Save Changes</button>
              <?php if ($connected): ?>
                <a class="btn ghost" href="<?= e($effectiveUrl) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg>Preview Link</a>
              <?php else: ?>
                <button class="btn ghost" type="button" disabled>Preview Link</button>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <aside class="settings-side">
          <section class="card" aria-labelledby="statusHeading">
            <div class="card-head">
              <div>
                <h2 id="statusHeading">Booking status</h2>
                <p>Where the booking page gets its calendar.</p>
              </div>
            </div>
            <dl class="status-list">
              <div><dt>Status</dt><dd><?= e($statusLabel) ?></dd></div>
              <div><dt>Public page</dt><dd><a class="link" href="<?= url('/book') ?>" target="_blank" rel="noopener">/book</a></dd></div>
              <div><dt>Link source</dt><dd><?= e($sourceLabel) ?></dd></div>
              <div><dt>Time zone</dt><dd><?= e($timezoneName) ?> (<?= e($timezoneLabel) ?>)</dd></div>
              <div><dt>Confirmation emails</dt><dd>Sent by Google Calendar</dd></div>
              <?php if ($lastUpdated !== null): ?>
                <div><dt>Last saved</dt><dd><?= e(format_date($lastUpdated, 'd M Y, H:i')) ?> (<?= e($timezoneName) ?>)</dd></div>
              <?php endif; ?>
            </dl>
            <?php if ($source === 'config' && $storedUrl === ''): ?>
              <p class="settings-note">A link configured in <code>app/config/booking.php</code> is currently in use. Saving a link here overrides it.</p>
            <?php elseif ($effectiveUrl === ''): ?>
              <p class="settings-note">No link is configured. Clients see email and phone options on the booking page until one is saved.</p>
            <?php elseif (!$connected): ?>
              <p class="settings-note">The saved link cannot be used for booking. Replace it with a Google Calendar appointment schedule link.</p>
            <?php endif; ?>
          </section>

          <section class="card settings-guide" aria-labelledby="stepsHeading">
            <div class="card-head">
              <div>
                <h2 id="stepsHeading">How to find the link</h2>
                <p>Google Calendar handles availability, double-booking checks and confirmations.</p>
              </div>
            </div>
            <ol class="settings-steps">
              <li>Open Google Calendar with the firm's account and go to <strong>Settings → Appointment schedules</strong>.</li>
              <li>Open the consultation schedule and confirm its time zone is <strong><?= e($timezoneName) ?></strong> with conflict checking on.</li>
              <li>Under sharing or website embed, copy the full <strong>calendar.google.com/calendar/appointments/schedules/…</strong> link.</li>
              <li>Paste it into the booking URL field and save. The public booking page updates immediately.</li>
            </ol>
          </section>
        </aside>
      </div>

      <div class="settings-grid" id="contact" style="margin-top: 22px">
        <section class="card" aria-labelledby="whatsappHeading">
          <div class="card-head">
            <div>
              <h2 id="whatsappHeading">WhatsApp chat</h2>
              <p>The number behind the floating WhatsApp button on every public page.</p>
            </div>
            <span class="status-pill is-on"><i></i>Button live</span>
          </div>

          <form class="settings-form" method="post" action="<?= url('/admin/settings') ?>#contact">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save-whatsapp">

            <div class="field">
              <label for="whatsappNumber">WhatsApp number</label>
              <input id="whatsappNumber" name="whatsapp_number" type="tel" inputmode="tel" maxlength="20"
                     value="<?= e($whatsappInput) ?>" placeholder="+880 1XXX XXXXXX"
                     aria-describedby="whatsappHint">
              <p class="hint" id="whatsappHint">
                Use international format with country code. Local numbers starting with <code>0</code> are
                converted automatically. Leave empty and save to return to the built-in number
                (<?= e(\App\Services\ContactSettings::display(\App\Services\ContactSettings::DEFAULT_WHATSAPP)) ?>).
              </p>
            </div>
            <div class="settings-actions">
              <button class="btn solid" type="submit"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg>Save number</button>
              <a class="btn ghost" href="https://wa.me/<?= e($whatsappEffective) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg>Open WhatsApp chat</a>
            </div>
          </form>
        </section>

        <aside class="settings-side">
          <section class="card" aria-labelledby="whatsappStatusHeading">
            <div class="card-head">
              <div>
                <h2 id="whatsappStatusHeading">Chat button status</h2>
                <p>What visitors see on the public website.</p>
              </div>
            </div>
            <dl class="status-list">
              <div><dt>Floating button</dt><dd>Shown on all public pages</dd></div>
              <div><dt>Number in use</dt><dd><?= e(\App\Services\ContactSettings::display($whatsappEffective)) ?></dd></div>
              <div><dt>Source</dt><dd><?= $whatsappIsDefault ? 'Built-in default' : 'Saved in this panel' ?></dd></div>
              <?php if (!$whatsappIsDefault && $whatsappUpdated !== null): ?>
                <div><dt>Last saved</dt><dd><?= e(format_date($whatsappUpdated, 'd M Y, H:i')) ?> (<?= e($timezoneName) ?>)</dd></div>
              <?php endif; ?>
            </dl>
            <p class="settings-note">Portal pages (client and admin) never show the chat button — it only appears on the public website.</p>
          </section>
        </aside>
      </div>

      <div class="settings-grid" id="payments" style="margin-top: 22px">
        <section class="card" aria-labelledby="paymentsHeading">
          <div class="card-head">
            <div>
              <h2 id="paymentsHeading">Payment collection</h2>
              <p>Manual bKash and bank details shown to clients on invoices. Every manual payment is verified by an administrator before an invoice is marked paid.</p>
            </div>
            <span class="status-pill <?= $paymentAvailability['bkash'] || $paymentAvailability['bank'] ? 'is-on' : 'is-off' ?>"><i></i><?= $paymentAvailability['bkash'] || $paymentAvailability['bank'] ? 'Collection open' : 'Not configured' ?></span>
          </div>

          <form class="settings-form request-form" method="post" action="<?= url('/admin/settings') ?>#payments">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save-payments">

            <div class="field">
              <label for="paymentBkash">Personal bKash number</label>
              <input id="paymentBkash" name="payment_bkash_number" type="text" inputmode="tel" maxlength="20"
                     value="<?= e($paymentBkash) ?>" placeholder="01XXXXXXXXX">
              <p class="hint">Clients send money to this number and submit the transaction ID for verification.</p>
            </div>

            <div class="field">
              <label for="paymentBank">Bank transfer details</label>
              <textarea id="paymentBank" name="payment_bank_details" rows="4" maxlength="1500" placeholder="Account name, bank, branch, account number, routing number"><?= e($paymentBank) ?></textarea>
            </div>

            <div class="field">
              <label for="paymentInstructions">Payment instructions</label>
              <textarea id="paymentInstructions" name="payment_instructions" rows="3" maxlength="1500" placeholder="Shown above the payment form on client invoices"><?= e($paymentInstructions) ?></textarea>
            </div>

            <div class="settings-actions">
              <button class="btn solid" type="submit"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg>Save payment details</button>
              <a class="btn ghost" href="<?= url('/admin/billing') ?>"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg>Billing &amp; Payments</a>
            </div>
          </form>
        </section>

        <aside class="settings-side">
          <section class="card" aria-labelledby="channelsHeading">
            <div class="card-head">
              <div>
                <h2 id="channelsHeading">Payment channels</h2>
                <p>Checkout options offered on client invoices.</p>
              </div>
            </div>
            <dl class="status-list">
              <div><dt>bKash</dt><dd><?= $paymentAvailability['bkash'] ? 'Available — ' . e($paymentBkash) : 'Not configured' ?></dd></div>
              <div><dt>Bank transfer</dt><dd><?= $paymentAvailability['bank'] ? 'Available' : 'Not configured' ?></dd></div>
              <div><dt>SSLCommerz</dt><dd><?= $paymentAvailability['sslcommerz'] ? 'Available' : 'Credentials not configured' ?></dd></div>
              <div><dt>Payment verification</dt><dd>Manual — administrator review</dd></div>
            </dl>
            <?php if (!$paymentAvailability['sslcommerz']): ?>
              <p class="settings-note">SSLCommerz checkout stays unavailable until store credentials are added to <code>app/config/config.local.php</code>. Manual bKash and bank payments continue to work.</p>
            <?php endif; ?>
          </section>

          <section class="card" aria-labelledby="verificationHeading">
            <div class="card-head">
              <div>
                <h2 id="verificationHeading">Verification rules</h2>
                <p>Applied to every submitted payment.</p>
              </div>
            </div>
            <ol class="settings-steps">
              <li>Client submits a manual payment with a transaction reference against an invoice.</li>
              <li>The invoice moves to <strong>Awaiting verification</strong>; no service is activated at this point.</li>
              <li>An administrator verifies or rejects the payment in Billing &amp; Payments.</li>
              <li>Verified payments mark the invoice paid. Approving a service request activates its workspace; payment verification does not change service access.</li>
            </ol>
          </section>
        </aside>
      </div>
    </main>
  </div>
</body>
</html>
