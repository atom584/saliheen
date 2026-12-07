<?php
declare(strict_types=1);

$pageTitle = isset($title) && is_string($title) ? $title : 'Admin';
$sidebarActive = isset($sidebarActive) ? (string) $sidebarActive : 'dashboard';
$crumbLabel = isset($crumbLabel) && is_string($crumbLabel) ? $crumbLabel : 'Admin';
$crumbChip = isset($crumbChip) && is_string($crumbChip) ? $crumbChip : 'Portal connected';
$crumbChipTone = isset($crumbChipTone) && is_string($crumbChipTone) ? $crumbChipTone : 'ok';
$extraCss = isset($extraCss) && is_array($extraCss) ? $extraCss : [];
$flashHtml = render_flash_alerts();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#702632">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> | Admin | Saliheen &amp; Associates</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('/images/saliheen-favicon.svg') ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= url('/images/saliheen-favicon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/portal.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/services.css') ?>">
  <?php foreach ($extraCss as $css): ?>
  <link rel="stylesheet" href="<?= e(asset_url('/' . ltrim((string) $css, '/'))) ?>">
  <?php endforeach; ?>
  <script src="<?= asset_url('/portal/portal.js') ?>" defer></script>
  <script src="<?= asset_url('/portal/account.js') ?>" defer></script>
</head>
<body class="portal admin">
  <a class="skip" href="#main">Skip to content</a>

  <?php App\Core\View::partial('portal-symbols'); ?>
  <?php App\Core\View::partial('admin-sidebar', ['sidebarActive' => $sidebarActive]); ?>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu" id="menuBtn" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar"><svg viewBox="0 0 24 24"><use href="#i-menu"/></svg></button>
      <div class="crumbs"><span>Admin</span><span>/</span><strong><?= e($crumbLabel) ?></strong></div>
      <div class="top-actions">
        <span class="chip <?= e($crumbChipTone) ?>"><?= e($crumbChip) ?></span>
        <div class="avatar" title="<?= e($admin['full_name']) ?>"><?= e($initials ?: 'SA') ?></div>
      </div>
    </header>

    <main class="workspace" id="main">
      <?= $flashHtml ?>
      <?= $content ?>
    </main>
  </div>
</body>
</html>
