<?php
declare(strict_types=1);

$draftRequirements = (string) ($draft['requirements'] ?? '');
$draftPackage = (int) ($draft['package_id'] ?? 0);
$fee = $content['consultation_fee'] ?? null;
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Client portal</p>
    <h1><?= $service ? 'Request ' . e($service['name']) : 'Request a Service' ?></h1>
    <p class="sub"><?= $service
        ? 'Describe what your company needs. The firm reviews every request before the service is activated in your workspace.'
        : 'Choose a service area to begin. You can attach supporting documents before submitting.' ?></p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/client/requests') ?>">Back to Requests</a>
  </div>
</section>

<?php if ($service === null): ?>
  <section class="card request-chooser">
    <div class="card-head">
      <div><h2>Choose a service</h2><p>All published service areas are available for request.</p></div>
    </div>
    <?php if ($services): ?>
      <form method="get" action="<?= url('/client/requests/new') ?>" class="request-form">
        <div class="field">
          <label for="serviceSlug">Service</label>
          <select id="serviceSlug" name="service" required>
            <option value="">Select a service…</option>
            <?php foreach ($services as $option): ?>
              <option value="<?= e($option['slug']) ?>"><?= e($option['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-actions">
          <button class="btn solid" type="submit">Continue</button>
          <a class="btn ghost" href="<?= url('/client/requests') ?>">Cancel</a>
        </div>
      </form>
    <?php else: ?>
      <p class="sub">No services are published right now. Contact <a class="text-link" href="mailto:info@nsaliheen.com">info@nsaliheen.com</a> for assistance.</p>
    <?php endif; ?>
  </section>
<?php else: ?>
  <div class="grid-main request-layout">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>Request details</h2>
          <p>Your request reference is generated when you submit.</p>
        </div>
        <span class="pill info"><?= e($service['name']) ?></span>
      </div>

      <form class="request-form" method="post" action="<?= url('/client/requests/new') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">

        <?php if ($packages): ?>
          <div class="field">
            <label for="packageId">Package</label>
            <select id="packageId" name="package_id">
              <option value="0">No package — custom scope / quotation</option>
              <?php foreach ($packages as $package): ?>
                <option value="<?= (int) $package['id'] ?>"<?= $draftPackage === (int) $package['id'] ? ' selected' : '' ?>>
                  <?= e($package['name']) ?> — <?= e(money($package['price'])) ?> (<?= e(billing_cycle_label((string) $package['billing_cycle'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <p class="field-hint">Selecting a package helps the firm prepare your quotation. Final fees are confirmed in an invoice or quotation.</p>
          </div>
        <?php else: ?>
          <input type="hidden" name="package_id" value="0">
          <p class="field-hint">This service is quoted per engagement. The firm will send a quotation before any payment is due.</p>
        <?php endif; ?>

        <div class="field">
          <label for="requirements">Your requirements <em>*</em></label>
          <textarea id="requirements" name="requirements" rows="7" maxlength="4000" required placeholder="Describe your company, the matter, key dates and the outcome you need. Minimum 20 characters."><?= e($draftRequirements) ?></textarea>
          <p class="field-hint">Include any deadlines, regulatory notices or existing documents the firm should review.</p>
        </div>

        <div class="field">
          <label for="documents">Supporting documents</label>
          <input id="documents" name="documents[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.csv">
          <p class="field-hint">Up to 5 files, 10 MB each. PDF, Word, Excel, PNG, JPG, TXT or CSV.</p>
        </div>

        <div class="form-actions">
          <button class="btn gold" type="submit">Submit Service Request</button>
          <a class="btn ghost" href="<?= url('/services/' . $service['slug']) ?>">View service details</a>
        </div>
      </form>
    </section>

    <div class="stack">
      <section class="card">
        <div class="card-head">
          <div><h2><?= e($service['name']) ?></h2><p>Selected service area.</p></div>
        </div>
        <p class="request-service-desc"><?= e($service['description']) ?></p>
        <dl class="profile-list request-facts">
          <div><dt>Consultation fee</dt><dd><?= e($fee !== null ? money($fee) : 'On request') ?></dd></div>
          <div><dt>Packages</dt><dd><?= $packages ? count($packages) . ' available' : 'Custom quotation' ?></dd></div>
        </dl>
        <?php if (!empty($content['fee_note'])): ?><p class="field-hint"><?= e($content['fee_note']) ?></p><?php endif; ?>
      </section>

      <section class="card">
        <div class="card-head"><div><h2>How requests work</h2><p>From submission to activation.</p></div></div>
        <ul class="feed">
          <li><b>1. Submit requirements</b><span>You receive a request ID immediately.</span></li>
          <li><b>2. Firm review</b><span>The firm may request additional information in the request thread.</span></li>
          <li><b>3. Approval &amp; quotation</b><span>Once approved, the service appears under My Services and any invoice or quotation is issued.</span></li>
          <li><b>4. Payment verification</b><span>Payments are verified by the firm before an invoice is marked paid.</span></li>
        </ul>
      </section>
    </div>
  </div>
<?php endif; ?>
