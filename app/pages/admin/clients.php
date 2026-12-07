<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Client portfolio</p>
    <h1>Client Management</h1>
    <p class="sub">Registered client companies, their portal accounts, active services and outstanding balances.</p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/admin/services') ?>#service-requests"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg>Service requests</a>
  </div>
</section>

<section class="stat-grid" aria-label="Client statistics">
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Client accounts</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-users"/></svg></span></div>
    <strong><?= (int) $stats['clients'] ?></strong>
    <small><?= (int) $stats['recent_clients'] ?> joined in the last 30 days</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Companies</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-building"/></svg></span></div>
    <strong><?= (int) $stats['companies'] ?></strong>
    <small><?= (int) $activeCompanies ?> with an active service</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Active services</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg></span></div>
    <strong><?= (int) $stats['active_services'] ?></strong>
    <small>across all client companies</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Awaiting review</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= (int) $pendingCompanies ?></strong>
    <small>companies with a pending service request</small>
  </article>
</section>

<section class="card" id="companies" aria-labelledby="companiesHeading">
  <div class="card-head">
    <div>
      <h2 id="companiesHeading">Client directory</h2>
      <p>Each account belongs to one company. Open a company's requests to review, invoice or activate services.</p>
    </div>
    <span class="pill info"><?= count($companies) ?> compan<?= count($companies) === 1 ? 'y' : 'ies' ?></span>
  </div>

  <?php if ($companies): ?>
    <div class="table-wrap">
      <table class="admin-table t-stack">
        <thead>
          <tr>
            <th>Company</th>
            <th>Portal account</th>
            <th>Services</th>
            <th>Requests</th>
            <th>Billing</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($companies as $company): ?>
            <?php
            $ownerName = trim((string) ($company['owner_name'] ?? ''));
            $verified = !empty($company['email_verified_at']);
            $ownerTone = ($company['owner_status'] ?? '') === 'active' ? 'ok' : 'high';
            $query = rawurlencode((string) $company['name']);
            ?>
            <tr>
              <td data-label="Company">
                <b><?= e($company['name']) ?></b>
                <span class="meta"><?= e($company['business_type'] ?: 'Business type not set') ?><?= !empty($company['country']) ? ' · ' . e($company['country']) : '' ?></span>
                <span class="meta">Registered <?= e(format_date($company['created_at'])) ?></span>
              </td>
              <td data-label="Account">
                <?php if ($ownerName !== ''): ?>
                  <b><?= e($ownerName) ?></b>
                  <span class="meta"><?= e((string) ($company['owner_email'] ?? '')) ?></span>
                  <span class="status-pill <?= e($ownerTone) ?>"><?= e(($company['owner_status'] ?? '') === 'active' ? 'Active' : 'Suspended') ?></span>
                  <?php if (!$verified): ?>
                    <span class="status-pill med">Email unverified</span>
                    <form method="post" action="<?= url('/admin/clients') ?>" style="margin-top: 8px">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="verify-email">
                      <input type="hidden" name="user_id" value="<?= (int) ($company['owner_id'] ?? 0) ?>">
                      <button class="btn ghost" type="submit">Verify email</button>
                    </form>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="meta">No client account linked</span>
                <?php endif; ?>
              </td>
              <td data-label="Services">
                <b><?= (int) $company['active_services'] ?> active</b>
                <span class="meta"><?= (int) $company['pending_services'] ?> pending approval</span>
              </td>
              <td data-label="Requests">
                <b><?= (int) $company['request_count'] ?></b>
                <span class="meta">service requests</span>
              </td>
              <td data-label="Billing">
                <b><?= e(money($company['paid_total'])) ?> paid</b>
                <span class="meta"><?= e(money($company['due_total'])) ?> outstanding</span>
              </td>
              <td data-label="">
                <a class="link" href="<?= url('/admin/services?q=' . $query) ?>#service-requests">View requests</a>
                <a class="link" href="<?= url('/admin/billing?q=' . $query) ?>#invoices">Billing</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="admin-note">No client companies are registered yet. Registrations from the public services pages appear here.</p>
  <?php endif; ?>
</section>
