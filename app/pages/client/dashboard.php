<?php
declare(strict_types=1);

$currency = $openInvoices !== [] ? (string) $openInvoices[0]['currency'] : (string) config('payments.currency', 'BDT');
?>
<section class="page-head">
  <div>
    <p class="eyebrow"><?= e($company['name'] ?? $user['company_name'] ?? 'Client company') ?><?= !empty($company['business_type']) ? ' · ' . e($company['business_type']) : '' ?></p>
    <h1>Welcome, <?= e($user['full_name']) ?></h1>
    <p class="sub">A summary of your services, requests, payments and documents. Open any service to work inside its dedicated dashboard.</p>
  </div>
  <div class="head-actions">
    <a class="btn gold" href="<?= url('/client/requests/new') ?>"><svg viewBox="0 0 24 24"><use href="#i-plus"/></svg>Request a Service</a>
  </div>
</section>

<section class="stat-grid" aria-label="Overview summary">
  <a class="stat" href="<?= url('/client/services') ?>">
    <div class="stat-top"><span class="stat-label">Active services</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg></span></div>
    <strong><?= (int) $counts['active'] ?></strong>
    <small>open service dashboards</small>
  </a>
  <a class="stat" href="<?= url('/client/requests') ?>">
    <div class="stat-top"><span class="stat-label">Pending requests</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= (int) $pendingRequests ?></strong>
    <small>awaiting the firm's review</small>
  </a>
  <a class="stat" href="<?= url('/client/billing') ?>">
    <div class="stat-top"><span class="stat-label">Outstanding payments</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span></div>
    <strong><?= (int) $summary['outstanding'] ?></strong>
    <small><?= $summary['outstanding'] > 0 ? e(money($summary['due_total'], $currency)) . ' payable' : 'Nothing due right now' ?></small>
  </a>
  <a class="stat" href="<?= url('/client/documents') ?>">
    <div class="stat-top"><span class="stat-label">Documents</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-folder"/></svg></span></div>
    <strong><?= (int) $documentCount ?></strong>
    <small>files shared with your company</small>
  </a>
</section>

<div class="grid-main">
  <div class="stack">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>Active services</h2>
          <p>Each service opens its own workspace with tools, records and billing.</p>
        </div>
        <a class="link" href="<?= url('/client/services') ?>"><?= $counts['active'] > 4 ? 'All ' . (int) $counts['active'] . ' services' : 'All services' ?></a>
      </div>
      <?php if ($services): ?>
        <ul class="ov-services">
          <?php foreach (array_slice($services, 0, 4) as $service): ?>
            <?php
            $status = client_service_status($service);
            $active = $status === 'active';
            $url = $active ? service_dashboard_url($service) : (!empty($service['id']) && !empty($service['request_id']) ? url('/client/requests/' . (int) $service['request_id']) : url('/client/requests'));
            ?>
            <li>
              <a class="ov-service" href="<?= e($url) ?>">
                <span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#<?= e($service['icon'] ?: 'i-scale') ?>"/></svg></span>
                <span class="meta">
                  <b><?= e($service['service_name']) ?></b>
                  <span>
                    <?= e($service['package_name'] ?? 'Custom scope') ?>
                    <?php if ($active && !empty($service['assigned_staff'])): ?> · <?= e($service['assigned_staff']) ?><?php endif; ?>
                    <?php if ($active && !empty($service['activation_date'])): ?> · started <?= e(format_date((string) $service['activation_date'])) ?><?php endif; ?>
                  </span>
                  <?php if ($active && (int) ($service['progress'] ?? 0) > 0): ?>
                    <span class="progress-track ov-progress" role="img" aria-label="<?= (int) $service['progress'] ?> percent complete"><span style="width: <?= (int) $service['progress'] ?>%"></span></span>
                  <?php endif; ?>
                </span>
                <span class="pill <?= e(service_status_tone($status)) ?>"><?= e(service_status_label($status)) ?></span>
                <svg class="ov-arrow" viewBox="0 0 24 24"><use href="#i-arrow"/></svg>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="svc-empty">
          <h3>No services yet</h3>
          <p>Choose a legal service, describe your requirements and the firm will review your request.</p>
          <a class="btn gold" href="<?= url('/explore-services') ?>">Explore Our Services</a>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head">
        <div>
          <h2>Recent activity</h2>
          <p>Service updates, payments, documents and messages.</p>
        </div>
        <a class="link" href="<?= url('/client/notifications') ?>">View all</a>
      </div>
      <?php if ($feed): ?>
        <ul class="feed">
          <?php foreach ($feed as $item): ?>
            <li<?= $item['unread'] ? ' class="is-new"' : '' ?>>
              <a href="<?= e($item['url']) ?>">
                <b><?= e($item['title']) ?></b>
                <span><?= e($item['detail']) ?> · <?= e(format_date($item['at'], 'd M Y')) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">Activity appears here when the firm reviews requests, shares documents or issues invoices.</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-head">
        <div><h2>Outstanding payments</h2><p>Invoices waiting for payment.</p></div>
      </div>
      <?php if ($openInvoices): ?>
        <ul class="list">
          <?php foreach ($openInvoices as $invoice): ?>
            <li>
              <span class="meta">
                <b><?= e($invoice['description']) ?></b>
                <span><?= e(invoice_reference((int) $invoice['id'])) ?><?php if (!empty($invoice['due_date'])): ?> · due <?= e(format_date((string) $invoice['due_date'])) ?><?php endif; ?></span>
              </span>
              <span class="pill <?= e(invoice_status_tone((string) $invoice['status'])) ?>"><?= e(money((string) $invoice['amount'], (string) $invoice['currency'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <a class="btn ghost" style="margin-top: 14px; width: 100%" href="<?= url('/client/billing') ?>">View invoices &amp; payments</a>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">You are up to date. New invoices appear here as soon as the firm issues them.</p>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head">
        <div><h2>Recent documents</h2><p>Latest files shared with your company.</p></div>
        <a class="link" href="<?= url('/client/documents') ?>">All</a>
      </div>
      <?php if ($documents): ?>
        <div>
          <?php foreach ($documents as $document): ?>
            <div class="doc">
              <span class="doc-icon"><svg viewBox="0 0 24 24"><use href="#i-doc"/></svg></span>
              <span class="meta">
                <b><?= e($document['original_name']) ?></b>
                <span><?= e($document['service_name']) ?> · <?= e(format_date((string) $document['created_at'])) ?></span>
              </span>
              <a class="icon-btn" href="<?= url('/client/requests/' . (int) $document['request_id'] . '/documents/' . (int) $document['id']) ?>" aria-label="Download <?= e($document['original_name']) ?>"><svg viewBox="0 0 24 24"><use href="#i-download"/></svg></a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">Documents uploaded by you or shared by the firm will appear here.</p>
      <?php endif; ?>
    </section>
  </div>
</div>
