<?php
declare(strict_types=1);

$crumbLabel = isset($crumbLabel) ? (string) $crumbLabel : 'Dashboard';
$crumbSection = isset($crumbSection) ? (string) $crumbSection : 'Client';

$topbarUser = \App\Services\AuthService::currentUser();
$topbarUnread = 0;
if ($topbarUser !== null && !empty($topbarUser['company_id'])) {
    $topbarUnread = \App\Services\ClientPortalService::unreadCount(
        (int) $topbarUser['company_id'],
        $topbarUser['notifications_seen_at'] ?? null
    );
}
?>
    <header class="topbar">
      <button class="icon-btn menu" id="menuBtn" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar"><svg viewBox="0 0 24 24"><use href="#i-menu"/></svg></button>
      <div class="crumbs"><span><?= e($crumbSection) ?></span><span>/</span><strong><?= e($crumbLabel) ?></strong></div>
      <div class="top-actions">
        <a class="icon-btn bell" href="<?= url('/client/notifications') ?>" aria-label="Notifications<?= $topbarUnread > 0 ? ' (' . (int) $topbarUnread . ' unread)' : '' ?>"><svg viewBox="0 0 24 24"><use href="#i-bell"/></svg><?php if ($topbarUnread > 0): ?><span class="dot"></span><?php endif; ?></a>
        <?php require __DIR__ . '/client-avatar.php'; ?>
      </div>
    </header>
