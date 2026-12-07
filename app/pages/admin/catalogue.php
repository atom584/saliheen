<?php
declare(strict_types=1);

$serviceId = (int) $service['id'];
$published = !empty($content['published']);
$slug = (string) $service['slug'];
$base = '/admin/catalogue?service=' . rawurlencode($slug);
$cycleLabels = ['one_time' => 'One-time', 'monthly' => 'Monthly', 'custom' => 'Quotation'];
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Public services · Admin</p>
    <h1>Service Content &amp; Packages</h1>
    <p class="sub">Descriptions, deliverables, pricing, packages and FAQs shown on the public service page and offered in the client portal.</p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/services/' . $slug) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg>View public page</a>
    <a class="btn ghost" href="<?= url('/admin/services') ?>"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg>Service Management</a>
  </div>
</section>

<section class="card" aria-label="Choose a service" style="margin-bottom: 16px">
  <form class="filter-bar" method="get" action="<?= url('/admin/catalogue') ?>" style="grid-template-columns: 1fr auto; align-items: end">
    <div class="field">
      <label for="servicePicker">Service</label>
      <select id="servicePicker" name="service">
        <?php foreach ($services as $option): ?>
          <option value="<?= e($option['slug']) ?>"<?= (int) $option['id'] === $serviceId ? ' selected' : '' ?>><?= e($option['name']) ?> (<?= e($option['status']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field filter-actions">
      <button class="btn solid" type="submit">Open service</button>
    </div>
  </form>
  <div class="catalogue-tabs" role="navigation" aria-label="Sections">
    <a class="btn ghost" href="#content">Content &amp; publication</a>
    <a class="btn ghost" href="#packages">Packages</a>
    <a class="btn ghost" href="#faqs">FAQs</a>
  </div>
</section>

<section class="card" id="content" aria-labelledby="contentHeading">
  <div class="card-head">
    <div>
      <h2 id="contentHeading">Content &amp; publication</h2>
      <p>Shown on <code>/services/<?= e($slug) ?></code>. Line breaks become bullet lists for scope, deliverables, benefits and process.</p>
    </div>
    <span class="pill <?= $published ? 'ok' : 'neutral' ?>"><?= $published ? 'Published' : 'Draft' ?></span>
  </div>

  <form class="request-form" method="post" action="<?= url($base . '#content') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save-content">
    <div class="pay-fields">
      <div class="field">
        <label for="public_title">Public title</label>
        <input id="public_title" name="public_title" type="text" maxlength="160" value="<?= e($content['public_title'] ?? $service['name']) ?>">
      </div>
      <div class="field">
        <label for="consultation_fee">Consultation fee (BDT)</label>
        <input id="consultation_fee" name="consultation_fee" type="number" min="0" max="9999999.99" step="0.01" value="<?= e($content['consultation_fee'] ?? '') ?>" placeholder="Leave empty for On request">
      </div>
    </div>
    <div class="field">
      <label for="tagline">Tagline</label>
      <input id="tagline" name="tagline" type="text" maxlength="300" value="<?= e($content['tagline'] ?? '') ?>" placeholder="One sentence under the service title">
    </div>
    <div class="field">
      <label for="overview">Overview</label>
      <textarea id="overview" name="overview" rows="4" maxlength="6000" placeholder="Paragraphs describing how the engagement works."><?= e($content['overview'] ?? '') ?></textarea>
    </div>
    <div class="pay-fields">
      <div class="field">
        <label for="scope">Scope (one item per line)</label>
        <textarea id="scope" name="scope" rows="5" maxlength="8000"><?= e($content['scope'] ?? '') ?></textarea>
      </div>
      <div class="field">
        <label for="deliverables">Deliverables (one per line)</label>
        <textarea id="deliverables" name="deliverables" rows="5" maxlength="8000"><?= e($content['deliverables'] ?? '') ?></textarea>
      </div>
    </div>
    <div class="pay-fields">
      <div class="field">
        <label for="benefits">Benefits (one per line)</label>
        <textarea id="benefits" name="benefits" rows="5" maxlength="8000"><?= e($content['benefits'] ?? '') ?></textarea>
      </div>
      <div class="field">
        <label for="process">Engagement process (one step per line)</label>
        <textarea id="process" name="process" rows="5" maxlength="8000"><?= e($content['process'] ?? '') ?></textarea>
      </div>
    </div>
    <div class="field">
      <label for="fee_note">Fee note</label>
      <input id="fee_note" name="fee_note" type="text" maxlength="1000" value="<?= e($content['fee_note'] ?? '') ?>" placeholder="e.g. Fees are confirmed after the introductory consultation.">
    </div>
    <label class="checkline"><input type="checkbox" name="published" value="1" <?= $published ? 'checked' : '' ?>> Publish this content on the public service page</label>
    <div class="form-actions">
      <button class="btn solid" type="submit">Save content</button>
    </div>
  </form>
</section>

<section class="card" id="packages" aria-labelledby="packagesHeading" style="margin-top: 16px">
  <div class="card-head">
    <div>
      <h2 id="packagesHeading">Service packages</h2>
      <p>Fixed-price, monthly and quotation packages offered to clients. Active packages appear on the public page and in the request form.</p>
    </div>
    <span class="pill info"><?= count($packages) ?></span>
  </div>

  <?php if ($packages): ?>
    <div class="stack" style="gap: 12px">
      <?php foreach ($packages as $package): ?>
        <?php $packageId = (int) $package['id']; ?>
        <details class="package-row">
          <summary>
            <b><?= e($package['name']) ?></b>
            <span class="meta"><?= $package['price'] !== null ? e(money($package['price'])) : 'Custom quotation' ?> · <?= e($cycleLabels[$package['billing_cycle']] ?? $package['billing_cycle']) ?> · <?= e(ucfirst((string) $package['status'])) ?><?= !empty($package['featured']) ? ' · Featured' : '' ?></span>
          </summary>
          <form class="request-form" method="post" action="<?= url($base . '#packages') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save-package">
            <input type="hidden" name="package_id" value="<?= $packageId ?>">
            <div class="pay-fields">
              <div class="field">
                <label for="pkg-name-<?= $packageId ?>">Name</label>
                <input id="pkg-name-<?= $packageId ?>" name="name" type="text" maxlength="120" required value="<?= e($package['name']) ?>">
              </div>
              <div class="field">
                <label for="pkg-price-<?= $packageId ?>">Price (BDT)</label>
                <input id="pkg-price-<?= $packageId ?>" name="price" type="number" min="0" max="9999999.99" step="0.01" value="<?= e($package['price'] ?? '') ?>" placeholder="Empty = quotation">
              </div>
              <div class="field">
                <label for="pkg-cycle-<?= $packageId ?>">Billing cycle</label>
                <select id="pkg-cycle-<?= $packageId ?>" name="billing_cycle">
                  <?php foreach ($cycleLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $package['billing_cycle'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="pkg-status-<?= $packageId ?>">Status</label>
                <select id="pkg-status-<?= $packageId ?>" name="status">
                  <option value="active"<?= $package['status'] === 'active' ? ' selected' : '' ?>>Active</option>
                  <option value="inactive"<?= $package['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                </select>
              </div>
            </div>
            <div class="pay-fields">
              <div class="field">
                <label for="pkg-summary-<?= $packageId ?>">Summary</label>
                <input id="pkg-summary-<?= $packageId ?>" name="summary" type="text" maxlength="255" value="<?= e($package['summary']) ?>">
              </div>
              <div class="field">
                <label for="pkg-sort-<?= $packageId ?>">Sort order</label>
                <input id="pkg-sort-<?= $packageId ?>" name="sort_order" type="number" min="0" max="9999" value="<?= (int) $package['sort_order'] ?>">
              </div>
            </div>
            <div class="field">
              <label for="pkg-features-<?= $packageId ?>">Included features (one per line)</label>
              <textarea id="pkg-features-<?= $packageId ?>" name="features" rows="4" maxlength="4000"><?= e($package['features'] ?? '') ?></textarea>
            </div>
            <label class="checkline"><input type="checkbox" name="featured" value="1" <?= !empty($package['featured']) ? 'checked' : '' ?>> Highlight this package</label>
            <div class="form-actions">
              <button class="btn solid" type="submit">Save package</button>
            </div>
          </form>
          <form method="post" action="<?= url($base . '#packages') ?>" class="package-delete">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove-package">
            <input type="hidden" name="package_id" value="<?= $packageId ?>">
            <details>
              <summary>Delete this package</summary>
              <p class="field-hint">Existing requests and invoices keep their records; the package link is cleared. Consider setting it inactive instead.</p>
              <button class="btn reject" type="submit">Delete package permanently</button>
            </details>
          </form>
        </details>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="admin-note">No packages exist for this service. Clients see "Tailored quotation" until one is added.</p>
  <?php endif; ?>

  <details class="package-row package-new" style="margin-top: 14px">
    <summary><b>Add a package</b><span class="meta">Fixed price, monthly retainer or quotation</span></summary>
    <form class="request-form" method="post" action="<?= url($base . '#packages') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save-package">
      <div class="pay-fields">
        <div class="field">
          <label for="new-pkg-name">Name</label>
          <input id="new-pkg-name" name="name" type="text" maxlength="120" required placeholder="e.g. Governance Health Check">
        </div>
        <div class="field">
          <label for="new-pkg-price">Price (BDT)</label>
          <input id="new-pkg-price" name="price" type="number" min="0" max="9999999.99" step="0.01" placeholder="Empty = quotation">
        </div>
        <div class="field">
          <label for="new-pkg-cycle">Billing cycle</label>
          <select id="new-pkg-cycle" name="billing_cycle">
            <?php foreach ($cycleLabels as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="new-pkg-sort">Sort order</label>
          <input id="new-pkg-sort" name="sort_order" type="number" min="0" max="9999" value="0">
        </div>
      </div>
      <div class="field">
        <label for="new-pkg-summary">Summary</label>
        <input id="new-pkg-summary" name="summary" type="text" maxlength="255" placeholder="Short description shown on the pricing card">
      </div>
      <div class="field">
        <label for="new-pkg-features">Included features (one per line)</label>
        <textarea id="new-pkg-features" name="features" rows="3" maxlength="4000"></textarea>
      </div>
      <label class="checkline"><input type="checkbox" name="featured" value="1"> Highlight this package</label>
      <div class="form-actions"><button class="btn gold" type="submit">Create package</button></div>
    </form>
  </details>
</section>

<section class="card" id="faqs" aria-labelledby="faqsHeading" style="margin-top: 16px">
  <div class="card-head">
    <div>
      <h2 id="faqsHeading">FAQs</h2>
      <p>Published questions appear on the public service detail page.</p>
    </div>
    <span class="pill info"><?= count($faqs) ?></span>
  </div>

  <?php if ($faqs): ?>
    <div class="stack" style="gap: 10px">
      <?php foreach ($faqs as $faq): ?>
        <?php $faqId = (int) $faq['id']; ?>
        <details class="package-row">
          <summary>
            <b><?= e($faq['question']) ?></b>
            <span class="meta"><?= e(ucfirst((string) $faq['status'])) ?> · sort <?= (int) $faq['sort_order'] ?></span>
          </summary>
          <form class="request-form" method="post" action="<?= url($base . '#faqs') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save-faq">
            <input type="hidden" name="faq_id" value="<?= $faqId ?>">
            <div class="field">
              <label for="faq-q-<?= $faqId ?>">Question</label>
              <input id="faq-q-<?= $faqId ?>" name="question" type="text" maxlength="255" required value="<?= e($faq['question']) ?>">
            </div>
            <div class="field">
              <label for="faq-a-<?= $faqId ?>">Answer</label>
              <textarea id="faq-a-<?= $faqId ?>" name="answer" rows="3" maxlength="4000" required><?= e($faq['answer']) ?></textarea>
            </div>
            <div class="pay-fields">
              <div class="field">
                <label for="faq-status-<?= $faqId ?>">Status</label>
                <select id="faq-status-<?= $faqId ?>" name="status">
                  <option value="active"<?= $faq['status'] === 'active' ? ' selected' : '' ?>>Active</option>
                  <option value="inactive"<?= $faq['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                </select>
              </div>
              <div class="field">
                <label for="faq-sort-<?= $faqId ?>">Sort order</label>
                <input id="faq-sort-<?= $faqId ?>" name="sort_order" type="number" min="0" max="999" value="<?= (int) $faq['sort_order'] ?>">
              </div>
            </div>
            <div class="form-actions"><button class="btn solid" type="submit">Save FAQ</button></div>
          </form>
          <form method="post" action="<?= url($base . '#faqs') ?>" class="package-delete">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove-faq">
            <input type="hidden" name="faq_id" value="<?= $faqId ?>">
            <button class="btn reject" type="submit">Delete FAQ</button>
          </form>
        </details>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="admin-note">No FAQs added for this service yet.</p>
  <?php endif; ?>

  <details class="package-row package-new" style="margin-top: 14px">
    <summary><b>Add an FAQ</b><span class="meta">Question and answer shown on the public page</span></summary>
    <form class="request-form" method="post" action="<?= url($base . '#faqs') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save-faq">
      <div class="field">
        <label for="new-faq-question">Question</label>
        <input id="new-faq-question" name="question" type="text" maxlength="255" required>
      </div>
      <div class="field">
        <label for="new-faq-answer">Answer</label>
        <textarea id="new-faq-answer" name="answer" rows="3" maxlength="4000" required></textarea>
      </div>
      <div class="pay-fields">
        <div class="field">
          <label for="new-faq-status">Status</label>
          <select id="new-faq-status" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
        </div>
        <div class="field">
          <label for="new-faq-sort">Sort order</label>
          <input id="new-faq-sort" name="sort_order" type="number" min="0" max="999" value="0">
        </div>
      </div>
      <div class="form-actions"><button class="btn gold" type="submit">Create FAQ</button></div>
    </form>
  </details>
</section>
