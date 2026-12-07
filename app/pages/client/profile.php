<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Company</p>
    <h1>Company Profile</h1>
    <p class="sub">The registered details your legal team uses when preparing documents, invoices and filings.</p>
  </div>
</section>

<div class="grid-main">
  <section class="card">
    <div class="card-head">
      <div>
        <h2>Registered company details</h2>
        <p>Keep these details current; the firm references them in engagements.</p>
      </div>
      <div style="display: flex; align-items: center; gap: 10px">
        <span class="pill info"><?= e(ucfirst((string) ($user['company_role'] ?? 'member'))) ?> access</span>
        <?php if ($isCompanyAdmin && !$editMode): ?>
          <a class="btn ghost" href="<?= url('/client/profile?edit=1') ?>">Edit details</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($isCompanyAdmin && $editMode): ?>
      <form class="request-form" method="post" action="<?= url('/client/profile') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field">
            <label for="company_name">Registered company name</label>
            <input id="company_name" name="company_name" type="text" maxlength="190" required value="<?= e((string) ($company['name'] ?? '')) ?>" />
          </div>
          <div class="field">
            <label for="business_type">Business type</label>
            <input id="business_type" name="business_type" type="text" maxlength="80" required value="<?= e((string) ($company['business_type'] ?? '')) ?>" />
          </div>
          <div class="field">
            <label for="country">Country of registration</label>
            <input id="country" name="country" type="text" maxlength="100" required value="<?= e((string) ($company['country'] ?? '')) ?>" />
          </div>
          <div class="field">
            <label for="contact_email">Company contact email</label>
            <input id="contact_email" name="contact_email" type="email" maxlength="190" value="<?= e((string) ($company['contact_email'] ?? '')) ?>" />
          </div>
          <div class="field">
            <label for="contact_phone">Company phone</label>
            <input id="contact_phone" name="contact_phone" type="tel" maxlength="40" value="<?= e((string) ($company['contact_phone'] ?? '')) ?>" />
          </div>
        </div>
        <p class="field-hint">Changing the registered company name changes how your firm addresses your matter. Your account email is managed separately under Account Settings.</p>
        <div class="form-actions">
          <button class="btn solid" type="submit">Save changes</button>
          <a class="btn ghost" href="<?= url('/client/profile') ?>">Cancel</a>
        </div>
      </form>
    <?php elseif ($isCompanyAdmin): ?>
      <dl class="profile-list">
        <div><dt>Company</dt><dd><?= e((string) ($company['name'] ?? '—')) ?></dd></div>
        <div><dt>Business type</dt><dd><?= e((string) ($company['business_type'] ?? '—')) ?></dd></div>
        <div><dt>Country</dt><dd><?= e((string) ($company['country'] ?? '—')) ?></dd></div>
        <div><dt>Contact email</dt><dd><?= e((string) ($company['contact_email'] ?? '—')) ?></dd></div>
        <div><dt>Phone</dt><dd><?= e((string) ($company['contact_phone'] ?? '—')) ?></dd></div>
      </dl>
      <p class="note">Use <strong>Edit details</strong> to update these registered company details.</p>
    <?php else: ?>
      <dl class="profile-list">
        <div><dt>Company</dt><dd><?= e((string) ($company['name'] ?? '—')) ?></dd></div>
        <div><dt>Business type</dt><dd><?= e((string) ($company['business_type'] ?? '—')) ?></dd></div>
        <div><dt>Country</dt><dd><?= e((string) ($company['country'] ?? '—')) ?></dd></div>
        <div><dt>Contact email</dt><dd><?= e((string) ($company['contact_email'] ?? '—')) ?></dd></div>
        <div><dt>Phone</dt><dd><?= e((string) ($company['contact_phone'] ?? '—')) ?></dd></div>
      </dl>
      <p class="note">Only the company administrator can change registered company details. Ask your administrator or the firm to update them.</p>
    <?php endif; ?>
  </section>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Registration</h2><p>How your company is recorded.</p></div></div>
      <dl class="profile-list">
        <div><dt>Client since</dt><dd><?= e(format_date($company['created_at'] ?? null, 'F Y')) ?></dd></div>
        <div><dt>Your role</dt><dd><?= e(ucfirst((string) ($user['company_role'] ?? 'member'))) ?></dd></div>
        <div><dt>Account holder</dt><dd><?= e($user['full_name']) ?></dd></div>
        <div><dt>Account email</dt><dd><?= e($user['email']) ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Where these details appear</h2></div></div>
      <ul class="feed">
        <li><b>Engagement documents</b><span>Your registered name, business type and country are used on engagements and filings.</span></li>
        <li><b>Invoices and receipts</b><span>Invoices are billed to this company, so billing details should stay accurate.</span></li>
        <li><b>Service dashboards</b><span>Each service workspace shows your company as the client on record.</span></li>
      </ul>
    </section>
  </div>
</div>
