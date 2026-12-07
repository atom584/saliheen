<?php
declare(strict_types=1);

$pageTitle = isset($title) && is_string($title) ? $title : 'Client Portal';
$sidebarActive = isset($sidebarActive) ? (string) $sidebarActive : 'dashboard';
$crumbLabel = isset($crumbLabel) ? (string) $crumbLabel : 'Dashboard';
$crumbSection = isset($crumbSection) ? (string) $crumbSection : 'Client';
$extraCss = isset($extraCss) && is_array($extraCss) ? $extraCss : [];
$extraScripts = isset($extraScripts) && is_array($extraScripts) ? $extraScripts : [];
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
  <title><?= e($pageTitle) ?> | Client Portal | Saliheen &amp; Associates</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('/images/saliheen-favicon.svg') ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= url('/images/saliheen-favicon.png') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/portal.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('/portal/services.css') ?>">
  <?php foreach ($extraCss as $css): ?>
  <link rel="stylesheet" href="<?= e(asset_url('/' . ltrim((string) $css, '/'))) ?>">
  <?php endforeach; ?>
  <script src="<?= asset_url('/portal/portal.js') ?>" defer></script>
  <script src="<?= asset_url('/portal/account.js') ?>" defer></script>
  <script src="<?= asset_url('/portal/profile.js') ?>" defer></script>
  <?php foreach ($extraScripts as $script): ?>
  <script src="<?= e(asset_url('/' . ltrim((string) $script, '/'))) ?>" defer></script>
  <?php endforeach; ?>
</head>
<body class="portal client">
  <a class="skip" href="#main">Skip to content</a>

  <?php App\Core\View::partial('portal-symbols'); ?>
  <?php App\Core\View::partial('client-sidebar', ['sidebarActive' => $sidebarActive]); ?>

  <div class="main">
    <?php App\Core\View::partial('portal-topbar', ['crumbLabel' => $crumbLabel, 'crumbSection' => $crumbSection]); ?>

    <main class="workspace" id="main">
      <?= $flashHtml ?>
      <?= $content ?>
    </main>
  </div>
</body>
</html>
