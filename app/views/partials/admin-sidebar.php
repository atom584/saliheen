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
$csrf = csrf_token();
?>
  <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
    <div class="sb-brand">
      <a href="<?= url('/admin/dashboard') ?>" aria-label="Saliheen &amp; Associates admin dashboard"><img src="<?= url('/images/saliheen-brand-light.svg') ?>" alt="Saliheen &amp; Associates" /></a>
      <button class="sb-close" id="sbClose" aria-label="Close navigation"><svg viewBox="0 0 24 24"><use href="#i-close"/></svg></button>
    </div>
    <nav class="sb-nav">
      <p class="sb-label">Overview</p>
      <a class="<?= $navState('dashboard')['class'] ?>"<?= $navState('dashboard')['aria'] ?> href="<?= url('/admin/dashboard') ?>"><svg viewBox="0 0 24 24"><use href="#i-grid"/></svg><span>Dashboard</span></a>

      <p class="sb-label">Operations</p>
      <a class="<?= $navState('services')['class'] ?>"<?= $navState('services')['aria'] ?> href="<?= url('/admin/services') ?>"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg><span>Service Management</span></a>
      <a class="<?= $navState('clients')['class'] ?>"<?= $navState('clients')['aria'] ?> href="<?= url('/admin/clients') ?>"><svg viewBox="0 0 24 24"><use href="#i-users"/></svg><span>Clients</span></a>

      <p class="sb-label">Commercial</p>
      <a class="<?= $navState('catalogue')['class'] ?>"<?= $navState('catalogue')['aria'] ?> href="<?= url('/admin/catalogue') ?>"><svg viewBox="0 0 24 24"><use href="#i-package"/></svg><span>Service Packages</span></a>
      <a class="<?= $navState('billing')['class'] ?>"<?= $navState('billing')['aria'] ?> href="<?= url('/admin/billing') ?>"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg><span>Billing &amp; Payments</span></a>

      <p class="sb-label">Administration</p>
      <a class="<?= $navState('settings')['class'] ?>"<?= $navState('settings')['aria'] ?> href="<?= url('/admin/settings') ?>"><svg viewBox="0 0 24 24"><use href="#i-cog"/></svg><span>Website Settings</span></a>
    </nav>
    <div class="sb-foot">
      <a class="sb-back" href="<?= url('/') ?>"><svg viewBox="0 0 24 24"><use href="#i-back"/></svg>Public website</a>
      <a class="sb-back" href="<?= url('/admin-login') ?>" data-logout="<?= url('/api/auth/logout') ?>" data-login="<?= url('/admin-login') ?>" data-csrf="<?= e($csrf) ?>">Sign out</a>
    </div>
  </aside>
  <div class="sb-scrim" id="scrim"></div>
