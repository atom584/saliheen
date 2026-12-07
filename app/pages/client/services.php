<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Services</p>
    <h1>My Services</h1>
    <p class="sub">Every service requested for <?= e($user['company_name'] ?? 'your company') ?>, with its status, assigned professional and progress. Active services open their own dedicated dashboard.</p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/client/requests') ?>">Request history</a>
    <a class="btn gold" href="<?= url('/client/requests/new') ?>"><svg viewBox="0 0 24 24"><use href="#i-plus"/></svg>Request a Service</a>
  </div>
</section>

<section class="stat-grid" aria-label="Service summary">
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Active services</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg></span></div>
    <strong><?= (int) $counts['active'] ?></strong>
    <small>open in your workspace</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Awaiting approval</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= (int) $counts['awaiting'] ?></strong>
    <small>with the firm for review</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Declined</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-close"/></svg></span></div>
    <strong><?= (int) $counts['rejected'] ?></strong>
    <small>closed by the firm</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Reserved</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg></span></div>
    <strong><?= (int) $counts['inactive'] ?></strong>
    <small>not yet activated</small>
  </article>
</section>

<section class="card">
  <div class="card-head">
    <div>
      <h2>Services for your company</h2>
      <p>Only the firm can activate a service. Once active, the assigned team and progress appear inside its dashboard.</p>
    </div>
    <a class="link" href="<?= url('/explore-services') ?>">Explore more services</a>
  </div>

  <?php if ($services): ?>
    <div class="selected-services-grid">
      <?php foreach ($services as $service): ?>
        <?php
        $status = client_service_status($service);
        $active = $status === 'active';
        $rejected = $status === 'rejected';
        $requestId = (int) ($service['request_id'] ?? 0);
        ?>
        <article class="svc-card">
          <div class="svc-card-top">
            <span class="svc-card-icon"><svg viewBox="0 0 24 24"><use href="#<?= e($service['icon'] ?: 'i-scale') ?>"/></svg></span>
            <span class="status-pill <?= e(service_status_tone($status)) ?>"><?= e(service_status_label($status)) ?></span>
          </div>
          <h3><?= e($service['service_name']) ?></h3>
          <p><?= e($service['package_summary'] ?: ($active ? 'Your service workspace is open.' : 'Awaiting review by the firm.')) ?></p>
          <div class="svc-meta">
            <?php if ($service['package_name']): ?><span>Package: <strong><?= e($service['package_name']) ?></strong></span><?php endif; ?>
            <?php if (!$rejected && !empty($service['assigned_staff'])): ?><span>Assigned: <strong><?= e($service['assigned_staff']) ?></strong></span><?php endif; ?>
            <?php if (!$rejected && !empty($service['activation_date'])): ?><span>Started: <strong><?= e(format_date((string) $service['activation_date'])) ?></strong></span><?php endif; ?>
            <?php if (!$active && !empty($service['request_date'])): ?><span>Requested: <strong><?= e(format_date((string) $service['request_date'])) ?></strong></span><?php endif; ?>
            <?php if (!$rejected && !empty($service['price'])): ?><span>Fee: <strong><?= e(money((string) $service['price'])) ?></strong></span><?php endif; ?>
          </div>
          <?php if ($active): ?>
            <div class="progress-track" style="margin: 0 0 12px" role="img" aria-label="<?= (int) ($service['progress'] ?? 0) ?> percent complete"><span style="width: <?= (int) ($service['progress'] ?? 0) ?>%"></span></div>
            <a class="btn-service" href="<?= e(service_dashboard_url($service)) ?>">Open Service Dashboard <svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg></a>
          <?php elseif ($rejected): ?>
            <span class="svc-waiting is-rejected">Request declined by the firm</span>
            <?php if ($requestId > 0): ?><a class="text-link" style="margin-top: 8px; display: inline-block" href="<?= url('/client/requests/' . $requestId) ?>">View request</a><?php endif; ?>
          <?php else: ?>
            <span class="svc-waiting">Awaiting firm approval</span>
            <?php if ($requestId > 0): ?><a class="text-link" style="margin-top: 8px; display: inline-block" href="<?= url('/client/requests/' . $requestId) ?>">View request</a><?php endif; ?>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="svc-empty">
      <h3>No services assigned yet</h3>
      <p>Choose a legal service from our catalogue and submit your requirements for the firm to review.</p>
      <a class="btn gold" href="<?= url('/explore-services') ?>">Explore Our Legal Services</a>
    </div>
  <?php endif; ?>
</section>

<section class="card" style="margin-top: 16px">
  <div class="card-head">
    <div><h2>Recent requests</h2><p>The latest requests your company submitted.</p></div>
    <a class="link" href="<?= url('/client/requests') ?>">Full history</a>
  </div>
  <?php if ($requests): ?>
    <div class="table-wrap">
      <table class="t t-stack">
        <thead><tr><th>Request</th><th>Service</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($requests as $request): ?>
            <tr>
              <td data-label="Request"><b><?= e(service_request_ref((int) $request['id'])) ?></b></td>
              <td data-label="Service"><?= e($request['service_name']) ?><span class="meta"><?= e($request['package_name'] ?? 'Custom scope') ?></span></td>
              <td data-label="Submitted"><?= e(format_date((string) $request['created_at'])) ?></td>
              <td data-label="Status"><span class="pill <?= e(match ($request['status']) {
                  'approved' => 'ok',
                  'rejected' => 'high',
                  'cancelled' => 'neutral',
                  'under_review' => 'info',
                  default => 'med',
              }) ?>"><?= e(request_status_label((string) $request['status'])) ?></span></td>
              <td data-label=""><a class="link" href="<?= url('/client/requests/' . (int) $request['id']) ?>">Open &rarr;</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="sub" style="font-size: 12px">No requests have been submitted yet.</p>
  <?php endif; ?>
</section>
