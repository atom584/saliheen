<?php
declare(strict_types=1);

$awaiting = (int) $counts['pending'] + (int) $counts['under_review'];
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Client portal</p>
    <h1>Service Requests</h1>
    <p class="sub">Track every service request submitted for <?= e($user['company_name'] ?? 'your company') ?>, review the firm's responses and open each request thread for documents and invoices.</p>
  </div>
  <div class="head-actions">
    <a class="btn gold" href="<?= url('/client/requests/new') ?>"><svg viewBox="0 0 24 24"><use href="#i-plus"/></svg>Request a Service</a>
  </div>
</section>

<section class="stat-grid" aria-label="Request summary">
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Total requests</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-msg"/></svg></span></div>
    <strong><?= (int) $paginator->total() ?></strong>
    <small>submitted by your company</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Awaiting firm review</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= $awaiting ?></strong>
    <small>pending or under review</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Approved</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg></span></div>
    <strong><?= (int) $counts['approved'] ?></strong>
    <small>reviewed and accepted</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Active services</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg></span></div>
    <strong><?= (int) $activeServices ?></strong>
    <small>open in your workspace</small>
  </article>
</section>

<section class="card">
  <div class="card-head">
    <div>
      <h2>Request history</h2>
      <p>Each request keeps a reference, thread, document set and invoices.</p>
    </div>
    <a class="link" href="<?= url('/explore-services') ?>">Explore services</a>
  </div>

  <?php if ($requests): ?>
    <div class="table-wrap">
      <table class="t t-stack">
        <thead>
          <tr><th>Request ID</th><th>Service</th><th>Submitted</th><th>Documents</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $request): ?>
            <tr>
              <td data-label="Request"><a class="req-ref" href="<?= url('/client/requests/' . (int) $request['id']) ?>"><?= e(service_request_ref((int) $request['id'])) ?></a></td>
              <td data-label="Service">
                <b><?= e($request['service_name']) ?></b>
                <span class="meta"><?= e($request['package_name'] ?? 'Custom scope') ?><?php if ((int) $request['document_count'] > 0): ?> · <?= (int) $request['document_count'] ?> document<?= (int) $request['document_count'] === 1 ? '' : 's' ?><?php endif; ?></span>
              </td>
              <td data-label="Submitted"><?= e(format_date($request['created_at'])) ?></td>
              <td data-label="Documents"><?= (int) $request['document_count'] ?></td>
              <td data-label="Status"><span class="pill <?= e(match ($request['status']) {
                  'approved' => 'ok',
                  'rejected' => 'high',
                  'cancelled' => 'neutral',
                  'under_review' => 'info',
                  default => 'med',
              }) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
              <td data-label=""><a class="link" href="<?= url('/client/requests/' . (int) $request['id']) ?>">Open &rarr;</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php App\Core\View::partial('pager', ['paginator' => $paginator, 'label' => 'Service request pages']); ?>
  <?php else: ?>
    <div class="svc-empty">
      <h3>No requests yet</h3>
      <p>Choose a service from our catalogue, describe your requirements and attach any supporting documents.</p>
      <a class="btn gold" href="<?= url('/explore-services') ?>">Explore Our Legal Services</a>
    </div>
  <?php endif; ?>
</section>

<p class="note">Requests are reviewed by the firm before a service is activated. Invoices and payment records stay attached to each request.</p>
