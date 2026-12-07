<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Updates</p>
    <h1>Notifications</h1>
    <p class="sub">Service decisions, payment reminders, shared documents and messages for <?= e($user['company_name'] ?? 'your company') ?>.</p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/client/dashboard') ?>">Overview</a>
    <?php if ($unread > 0): ?>
      <form method="post" action="<?= url('/client/notifications/read') ?>">
        <?= csrf_field() ?>
        <button class="btn gold" type="submit">Mark all as read</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<section class="card">
  <div class="card-head">
    <div>
      <h2>All notifications</h2>
      <p><?= $unread > 0 ? (int) $unread . ' unread update' . ($unread === 1 ? '' : 's') : 'You are up to date.' ?></p>
    </div>
    <span class="pill <?= $unread > 0 ? 'med' : 'ok' ?>"><?= $unread > 0 ? (int) $unread . ' new' : 'All read' ?></span>
  </div>

  <?php if ($feed): ?>
    <ul class="notif-list">
      <?php foreach ($feed as $item): ?>
        <li class="notif-row<?= $item['unread'] ? ' is-new' : '' ?>">
          <a href="<?= e($item['url']) ?>">
            <span class="notif-icon"><svg viewBox="0 0 24 24"><use href="#<?= e($item['icon'] ?: 'i-bell') ?>"/></svg></span>
            <span class="meta">
              <b><?= e($item['title']) ?><?php if ($item['unread']): ?> <span class="pill med">New</span><?php endif; ?></b>
              <span><?= e($item['detail']) ?></span>
              <span class="meta-sub"><?= e($item['category']) ?> · <?= e(format_date((string) $item['at'], 'd M Y, H:i')) ?></span>
            </span>
            <svg class="ov-arrow" viewBox="0 0 24 24"><use href="#i-arrow"/></svg>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="svc-empty">
      <h3>Nothing new</h3>
      <p>Updates about your requests, invoices, documents and messages will appear here.</p>
    </div>
  <?php endif; ?>
</section>

<p class="note">Notifications are generated from your company's own requests, invoices, documents and messages. They never include another client's records.</p>
