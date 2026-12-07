<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Account</p>
    <h1>Account Settings</h1>
    <p class="sub">Your personal details, sign-in credentials and how your account is connected to <?= e($user['company_name'] ?? 'your company') ?>.</p>
  </div>
</section>

<div class="grid-main">
  <div class="stack">
    <section class="card" id="personal">
      <div class="card-head">
        <div><h2>Personal details</h2><p>Used on your account and messages to the firm.</p></div>
        <div style="display: flex; align-items: center; gap: 10px">
          <span class="pill info"><?= e(ucfirst((string) ($user['company_role'] ?? 'member'))) ?></span>
          <?php if (!$editMode): ?>
            <a class="btn ghost" href="<?= url('/client/settings?edit=1#personal') ?>">Edit details</a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($editMode): ?>
        <form class="request-form" method="post" action="<?= url('/client/settings/profile') ?>" autocomplete="off">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="field">
              <label for="full_name">Full name</label>
              <input id="full_name" name="full_name" type="text" maxlength="160" required value="<?= e($user['full_name']) ?>" />
            </div>
            <div class="field">
              <label for="designation">Designation</label>
              <input id="designation" name="designation" type="text" maxlength="120" value="<?= e((string) ($user['designation'] ?? '')) ?>" />
            </div>
            <div class="field">
              <label for="country">Country</label>
              <input id="country" name="country" type="text" maxlength="100" value="<?= e((string) ($user['country'] ?? '')) ?>" />
            </div>
            <div class="field">
              <label for="phone">Phone</label>
              <input id="phone" name="phone" type="tel" maxlength="40" value="<?= e((string) ($user['phone'] ?? '')) ?>" />
            </div>
            <div class="field">
              <label for="whatsapp">WhatsApp</label>
              <input id="whatsapp" name="whatsapp" type="tel" maxlength="40" value="<?= e((string) ($user['whatsapp'] ?? '')) ?>" />
            </div>
          </div>
          <p class="field-hint">Your sign-in email cannot be changed here. Contact the firm if it needs to be updated.</p>
          <div class="form-actions">
            <button class="btn solid" type="submit">Save changes</button>
            <a class="btn ghost" href="<?= url('/client/settings#personal') ?>">Cancel</a>
          </div>
        </form>
      <?php else: ?>
        <dl class="profile-list">
          <div><dt>Full name</dt><dd><?= e((string) $user['full_name']) ?></dd></div>
          <div><dt>Designation</dt><dd><?= e((string) (($user['designation'] ?? '') !== '' ? $user['designation'] : '—')) ?></dd></div>
          <div><dt>Country</dt><dd><?= e((string) (($user['country'] ?? '') !== '' ? $user['country'] : '—')) ?></dd></div>
          <div><dt>Phone</dt><dd><?= e((string) (($user['phone'] ?? '') !== '' ? $user['phone'] : '—')) ?></dd></div>
          <div><dt>WhatsApp</dt><dd><?= e((string) (($user['whatsapp'] ?? '') !== '' ? $user['whatsapp'] : '—')) ?></dd></div>
        </dl>
        <p class="note">Use <strong>Edit details</strong> to update your personal information. Your sign-in email is managed separately.</p>
      <?php endif; ?>
    </section>

    <section class="card" id="password">
      <div class="card-head">
        <div><h2>Password</h2><p>Choose a strong password you do not use elsewhere.</p></div>
        <span class="pill <?= $passwordEnabled ? 'ok' : 'neutral' ?>"><?= $passwordEnabled ? 'Password sign-in' : 'Provider sign-in' ?></span>
      </div>
      <?php if ($passwordEnabled): ?>
        <form class="request-form" method="post" action="<?= url('/client/settings/password') ?>" autocomplete="off">
          <?= csrf_field() ?>
          <div class="field">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" />
          </div>
          <div class="form-grid">
            <div class="field">
              <label for="password">New password</label>
              <input id="password" name="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password" />
            </div>
            <div class="field">
              <label for="password_confirm">Confirm new password</label>
              <input id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="72" required autocomplete="new-password" />
            </div>
          </div>
          <p class="field-hint">At least 8 characters, including one letter and one number. You will stay signed in on this device.</p>
          <div class="form-actions">
            <button class="btn solid" type="submit">Update password</button>
          </div>
        </form>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">This account signs in with <?= e(ucfirst((string) ($user['auth_provider'] ?? 'email'))) ?>. Password changes are not available for provider accounts.</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Account summary</h2></div></div>
      <dl class="profile-list">
        <div><dt>Account holder</dt><dd><?= e($user['full_name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Company</dt><dd><?= e($user['company_name'] ?? '—') ?></dd></div>
        <div><dt>Company role</dt><dd><?= e(ucfirst((string) ($user['company_role'] ?? 'member'))) ?></dd></div>
        <div><dt>Email verified</dt><dd><?= e(format_date($user['email_verified_at'] ?? null)) ?></dd></div>
        <div><dt>Last sign-in</dt><dd><?= e(format_date($lastSignIn, 'd M Y, H:i')) ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Preferences</h2><p>Kept in the portal, not by email.</p></div></div>
      <ul class="feed">
        <li><b>In-portal notifications</b><span>Service updates, payment reminders, document shares and messages appear under Notifications and the bell icon.</span></li>
        <li><b>Email contact</b><span>Account and verification email is sent to <strong><?= e($user['email']) ?></strong>.</span></li>
        <li><b>Security</b><span>Changing your password keeps this session signed in and does not affect other devices.</span></li>
      </ul>
    </section>
  </div>
</div>
