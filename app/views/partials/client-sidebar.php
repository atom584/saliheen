<?php
declare(strict_types=1);

$sidebarActive = isset($sidebarActive) ? (string) $sidebarActive : 'dashboard';
$navState = static function (string $key) use ($sidebarActive): array {
    $active = $sidebarActive === $key;
    return [
        'class' => 'sb-link' . ($active ? ' active' : ''),
        'aria' => $active ? ' aria-current="page"' : '',
    ];
};

$portalUser = \App\Services\AuthService::currentUser();
$portalServices = [];
$portalUnread = 0;
if ($portalUser !== null && !empty($portalUser['company_id'])) {
    $portalServices = \App\Models\ClientService::forCompany((int) $portalUser['company_id']);
    $portalUnread = \App\Services\ClientPortalService::unreadCount(
        (int) $portalUser['company_id'],
        $portalUser['notifications_seen_at'] ?? null
    );
}
$csrf = csrf_token();
?>
  <aside class="sidebar" id="sidebar" aria-label="Client navigation">
    <div class="sb-brand">
      <a href="<?= url('/client/dashboard') ?>" aria-label="Saliheen &amp; Associates dashboard"><img src="<?= url('/images/saliheen-brand.svg') ?>" alt="Saliheen &amp; Associates" /></a>
      <button class="sb-close" id="sbClose" aria-label="Close navigation"><svg viewBox="0 0 24 24"><use href="#i-close"/></svg></button>
    </div>
    <nav class="sb-nav">
      <p class="sb-label">Workspace</p>
      <a class="<?= $navState('dashboard')['class'] ?>"<?= $navState('dashboard')['aria'] ?> href="<?= url('/client/dashboard') ?>"><svg viewBox="0 0 24 24"><use href="#i-grid"/></svg><span>Overview</span></a>
      <a class="<?= $navState('services')['class'] ?>"<?= $navState('services')['aria'] ?> href="<?= url('/client/services') ?>"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg><span>My Services</span></a>
      <a class="<?= $navState('requests')['class'] ?>"<?= $navState('requests')['aria'] ?> href="<?= url('/client/requests') ?>"><svg viewBox="0 0 24 24"><use href="#i-msg"/></svg><span>Service Requests</span></a>
      <a class="<?= $navState('profile')['class'] ?>"<?= $navState('profile')['aria'] ?> href="<?= url('/client/profile') ?>"><svg viewBox="0 0 24 24"><use href="#i-building"/></svg><span>Company Profile</span></a>

      <?php if ($portalServices !== []): ?>
        <p class="sb-label">Service dashboards</p>
        <?php foreach ($portalServices as $navService): ?>
          <?php $navIcon = (string) ($navService['icon'] ?: 'i-scale'); ?>
          <?php $navStatus = client_service_status($navService); ?>
          <?php if ($navStatus === 'active'): ?>
            <a class="sb-link" href="<?= e(service_dashboard_url($navService)) ?>"><svg viewBox="0 0 24 24"><use href="#<?= e($navIcon) ?>"/></svg><span><?= e($navService['name']) ?></span><small class="sb-state">Open</small></a>
          <?php else: ?>
            <span class="sb-link is-locked" aria-disabled="true" title="<?= e(service_status_label($navStatus)) ?>"><svg viewBox="0 0 24 24"><use href="#<?= e($navIcon) ?>"/></svg><span><?= e($navService['name']) ?></span><small class="sb-state"><?= e(service_status_label($navStatus)) ?></small></span>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>

      <p class="sb-label">Records &amp; support</p>
      <a class="<?= $navState('documents')['class'] ?>"<?= $navState('documents')['aria'] ?> href="<?= url('/client/documents') ?>"><svg viewBox="0 0 24 24"><use href="#i-folder"/></svg><span>Documents &amp; Reports</span></a>
      <a class="<?= $navState('messages')['class'] ?>"<?= $navState('messages')['aria'] ?> href="<?= url('/client/messages') ?>"><svg viewBox="0 0 24 24"><use href="#i-msg"/></svg><span>Messages &amp; Support</span></a>
      <a class="<?= $navState('notifications')['class'] ?>"<?= $navState('notifications')['aria'] ?> href="<?= url('/client/notifications') ?>"><svg viewBox="0 0 24 24"><use href="#i-bell"/></svg><span>Notifications</span><?php if ($portalUnread > 0): ?><small class="sb-state"><?= (int) $portalUnread ?></small><?php endif; ?></a>

      <p class="sb-label">Billing</p>
      <a class="<?= $navState('billing')['class'] ?>"<?= $navState('billing')['aria'] ?> href="<?= url('/client/billing') ?>"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg><span>Subscription &amp; Billing</span></a>

      <p class="sb-label">Account</p>
      <a class="<?= $navState('settings')['class'] ?>"<?= $navState('settings')['aria'] ?> href="<?= url('/client/settings') ?>"><svg viewBox="0 0 24 24"><use href="#i-cog"/></svg><span>Account Settings</span></a>
    </nav>
    <div class="sb-foot">
      <a class="sb-back" href="<?= url('/') ?>"><svg viewBox="0 0 24 24"><use href="#i-back"/></svg>Public website</a>
      <a class="sb-back" href="<?= url('/login') ?>" data-logout="<?= url('/api/auth/logout') ?>" data-login="<?= url('/login') ?>" data-csrf="<?= e($csrf) ?>">Sign out</a>
    </div>
  </aside>
  <div class="sb-scrim" id="scrim"></div>
