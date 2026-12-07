<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#702632">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Admin Dashboard | Saliheen &amp; Associates</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('/images/saliheen-favicon.svg') ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= url('/images/saliheen-favicon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/portal.css') ?>">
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
    <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></symbol>
    <symbol id="i-doc" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h4"/></symbol>
    <symbol id="i-back" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  </svg>

  <?php App\Core\View::partial("admin-sidebar", ["sidebarActive" => "dashboard"]); ?>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu" id="menuBtn" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar"><svg viewBox="0 0 24 24"><use href="#i-menu"/></svg></button>
      <div class="crumbs"><span>Admin</span><span>/</span><strong>Dashboard</strong></div>
      <div class="top-actions">
        <div class="avatar" title="<?= e($admin['full_name']) ?>"><?= e($initials ?: 'SA') ?></div>
      </div>
    </header>

    <main class="workspace" id="main">
      <?= $flashHtml ?>
      <div class="page-head">
        <div>
          <p class="eyebrow">Legal governance operations</p>
          <h1>Welcome back, <?= e(strtok($admin['full_name'], ' ')) ?></h1>
          <p class="sub">Here's the live service overview for Saliheen &amp; Associates.</p>
        </div>
        <div class="head-actions">
          <a class="btn solid" href="<?= url('/admin/services') ?>#service-requests"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg>Review <?= (int) $stats['pending_requests'] ?> request<?= (int) $stats['pending_requests'] === 1 ? '' : 's' ?></a>
        </div>
      </div>

      <section class="stat-grid" aria-label="Key statistics">
        <article class="stat">
          <div class="stat-top"><span class="stat-label">Registered clients</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-users"/></svg></span></div>
          <strong><?= (int) $stats['clients'] ?></strong>
          <small><span class="delta up"><?= (int) $stats['recent_clients'] ?></span> joined in 30 days</small>
        </article>
        <article class="stat">
          <div class="stat-top"><span class="stat-label">Payments to verify</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span></div>
          <strong><?= (int) $pendingPayments ?></strong>
          <small><a href="<?= url('/admin/billing') ?>#pending">Verify payments</a></small>
        </article>
        <article class="stat">
          <div class="stat-top"><span class="stat-label">Active service assignments</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg></span></div>
          <strong><?= (int) $stats['active_services'] ?></strong>
          <small>across all client companies</small>
        </article>
        <article class="stat">
          <div class="stat-top"><span class="stat-label">Pending service requests</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-calendar"/></svg></span></div>
          <strong><?= (int) $stats['pending_requests'] ?></strong>
          <small>waiting for your review</small>
        </article>
      </section>

      <div class="grid-main admin-overview-grid">
        <section class="card">
          <div class="card-head">
            <div>
              <h2>Recent service requests</h2>
              <p>Latest client requests for additional services.</p>
            </div>
            <a class="link" href="<?= url('/admin/services') ?>#service-requests">All requests</a>
          </div>
          <?php if ($recentRequests): ?>
            <div class="table-wrap recent-requests-table">
              <table class="t t-stack">
                <thead><tr><th>Request ID</th><th>Client</th><th>Service</th><th>Requested</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($recentRequests as $request): ?>
                    <tr>
                      <td data-label="Request"><a class="link" href="<?= url('/admin/requests/' . (int) $request['id']) ?>"><?= e(service_request_ref((int) $request['id'])) ?></a></td>
                      <td data-label="Client"><b><?= e($request['client_name']) ?></b><span class="meta"><?= e($request['company_name']) ?></span></td>
                      <td data-label="Service"><?= e($request['service_name']) ?></td>
                      <td data-label="Requested"><?= e(format_date($request['created_at'])) ?></td>
                      <td data-label="Status"><span class="pill <?= e(match ($request['status']) {
                          'approved' => 'ok',
                          'rejected' => 'high',
                          'under_review' => 'info',
                          default => 'med',
                      }) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
                      <td data-label=""><a class="link" href="<?= url('/admin/requests/' . (int) $request['id']) ?>"><?= in_array($request['status'], ['pending', 'under_review'], true) ? 'Review &amp; approve' : 'Open' ?></a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="sub" style="font-size: 12px">No service requests have been submitted yet. New requests appear here for review and approval.</p>
          <?php endif; ?>
        </section>

        <div class="stack">
          <section class="card">
            <div class="card-head">
              <div><h2>Pending approvals</h2><p>Awaiting firm review.</p></div>
              <span class="pill info"><?= count($pending) ?></span>
            </div>
            <?php if ($pending): ?>
              <ul class="feed">
                <?php foreach (array_slice($pending, 0, 5) as $row): ?>
                  <li>
                    <b><?= e($row['client_name']) ?> — <?= e($row['service_name']) ?></b>
                    <span><?= e($row['company_name']) ?> · <?= e(format_date($row['created_at'])) ?></span>
                    <a class="link" href="<?= url('/admin/requests/' . (int) $row['id']) ?>">Review &amp; approve &rarr;</a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="sub" style="font-size: 12px">No requests are awaiting review.</p>
            <?php endif; ?>
          </section>

          <section class="card">
            <div class="card-head">
              <div><h2>Recent registrations</h2><p>Newest client accounts.</p></div>
            </div>
            <?php if ($analytics['recent']): ?>
              <ul class="feed">
                <?php foreach (array_slice($analytics['recent'], 0, 4) as $row): ?>
                  <li><b><?= e($row['company_name']) ?></b><span><?= e($row['full_name']) ?> · <?= e(format_date($row['created_at'])) ?><?= !empty($row['services']) ? ' · ' . e($row['services']) : '' ?></span></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="sub" style="font-size: 12px">No client accounts have been registered yet.</p>
            <?php endif; ?>
          </section>
        </div>
      </div>

      <p class="note">Figures on this page are read live from the portal database.</p>
    </main>
  </div>
</body>
</html>
