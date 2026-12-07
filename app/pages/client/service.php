<?php
declare(strict_types=1);
?>
<div class="service-workspace">
  <?php if ($service === null): ?>
    <section class="sw-hero">
      <div class="sw-top">
        <div>
          <p class="eyebrow">Access restricted</p>
          <h1><?= e($blocked['name'] ?? 'Service access restricted') ?></h1>
          <p>This service is not active for your company. Current status: <strong><?= e($statusLabel) ?></strong>. An active assignment is required to open the service dashboard.</p>
        </div>
      </div>
    </section>
    <div class="sw-help" style="margin-top: 16px">
      <?php if ($blocked): ?>
        Your request is recorded. Saliheen &amp; Associates will activate the service after review and assign a staff member. Return to <a href="<?= url('/client/services') ?>">My Services</a> to follow its status.
      <?php else: ?>
        This service is not assigned to your company. Visit <a href="<?= url('/explore-services') ?>">Explore Our Legal Services</a> to submit a request.
      <?php endif; ?>
    </div>
  <?php else: ?>
    <?php App\Core\View::partial('service-dashboard', $dashboard); ?>
  <?php endif; ?>
</div>
