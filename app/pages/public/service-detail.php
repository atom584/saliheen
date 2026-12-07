<?php
declare(strict_types=1);

$publicTitle = trim((string) ($content['public_title'] ?? '')) !== '' ? (string) $content['public_title'] : (string) $service['name'];
$tagline = trim((string) ($content['tagline'] ?? ''));
$scopeItems = split_lines($content['scope'] ?? '');
$deliverables = split_lines($content['deliverables'] ?? '');
$benefits = split_lines($content['benefits'] ?? '');
$process = split_lines($content['process'] ?? '');
$fee = $content['consultation_fee'] ?? null;
$feeNote = trim((string) ($content['fee_note'] ?? ''));
$requestHref = url('/client/requests/new?service=' . rawurlencode((string) $service['slug']));
$feeLabel = $fee === null || $fee === '' ? 'On request' : money($fee);
$icons = [
    'corporate-governance' => '▤',
    'cyber-governance' => '◈',
    'labor-hr-governance' => '⚖',
    'compliance-management' => '§',
    'board-decision-support' => '▦',
    'disciplinary-adr' => '⇄',
    'legal-financial-advisory' => '✧',
    'legal-matters' => '✧',
];
$icon = $icons[$service['slug']] ?? '§';

$renderRequestAction = static function () use ($isClient, $isAdmin, $service, $requestHref): void {
    if ($isAdmin) {
        echo '<div class="sd-admin-note">';
        echo '<p>You are signed in as an administrator. Client service requests are managed from Service Management.</p>';
        echo '<a class="btn sd-btn-gold" href="' . e(url('/admin/services')) . '">OPEN SERVICE MANAGEMENT</a>';
        echo '</div>';
        return;
    }
    if ($isClient) {
        echo '<div class="sd-hero-actions">';
        echo '<a class="btn sd-btn-gold" href="' . e($requestHref) . '">REQUEST THIS SERVICE</a>';
        echo '<a class="sd-ghost-link" href="' . e(url('/client/dashboard')) . '">GO TO DASHBOARD</a>';
        echo '</div>';
        return;
    }
    echo '<form class="sd-request-form" method="post" action="' . e(url('/services/request')) . '">';
    echo csrf_field();
    echo '<input type="hidden" name="service_id" value="' . (int) $service['id'] . '">';
    echo '<div class="sd-hero-actions">';
    echo '<button class="btn sd-btn-gold" type="submit" name="intent" value="register">CLIENT REGISTRATION / REQUEST THIS SERVICE</button>';
    echo '<button class="sd-ghost-btn" type="submit" name="intent" value="login">ALREADY A CLIENT? SIGN IN</button>';
    echo '</div>';
    echo '</form>';
};
?>
<main class="sd-page">
  <section class="sd-hero">
    <div class="container">
      <nav class="sd-crumbs" aria-label="Breadcrumb">
        <a href="<?= e(url('/')) ?>">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?= e(url('/services')) ?>">Services</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= e($publicTitle) ?></span>
      </nav>
      <div class="sd-hero-grid">
        <div class="sd-hero-copy">
          <div class="sd-hero-icon" aria-hidden="true"><?= e($icon) ?></div>
          <div class="eyebrow">Legal Service · Bangladesh</div>
          <h1><?= e($publicTitle) ?></h1>
          <?php if ($tagline !== ''): ?>
          <p class="sd-tagline"><?= e($tagline) ?></p>
          <?php endif; ?>
          <?php $renderRequestAction(); ?>
          <p class="sd-hero-note">
            Remote-first engagement from Dhaka. Documents and correspondence are exchanged through the
            secure client portal once your request is approved.
          </p>
        </div>
        <aside class="sd-summary" aria-label="Engagement summary">
          <h2>Engagement snapshot</h2>
          <dl>
            <div>
              <dt>Consultation</dt>
              <dd><?= e($feeLabel) ?></dd>
            </div>
            <div>
              <dt>Packages</dt>
              <dd><?= count($packages) > 0 ? count($packages) . ' engagement option' . (count($packages) === 1 ? '' : 's') : 'Tailored quotation' ?></dd>
            </div>
            <div>
              <dt>Delivery</dt>
              <dd>Online, with Dhaka meetings by arrangement</dd>
            </div>
            <div>
              <dt>Jurisdiction</dt>
              <dd>Bangladesh law</dd>
            </div>
          </dl>
          <a class="sd-summary-link" href="#pricing">View pricing &amp; packages ↓</a>
        </aside>
      </div>
    </div>
  </section>

  <section class="section sd-overview">
    <div class="container sd-two-col">
      <div>
        <div class="eyebrow">SERVICE OVERVIEW</div>
        <h2 class="page-title">How this engagement works.</h2>
        <?php foreach ($overview as $paragraph): ?>
        <p class="sd-copy"><?= nl2br(e($paragraph)) ?></p>
        <?php endforeach; ?>
      </div>
      <aside class="sd-glance">
        <div class="eyebrow">AT A GLANCE</div>
        <ul>
          <li><span>01</span>Scope agreed in writing before work begins</li>
          <li><span>02</span>Named legal professional responsible for the matter</li>
          <li><span>03</span>Progress notes and documents in the client portal</li>
          <li><span>04</span>Invoices issued against the agreed package</li>
        </ul>
      </aside>
    </div>
  </section>

  <section class="section sd-scope">
    <div class="container">
      <div class="section-head">
        <div class="eyebrow">SCOPE &amp; DELIVERABLES</div>
        <h2>What we take on, and what you receive.</h2>
        <p>
          The precise scope is confirmed for each client after the introductory consultation. The
          following is the standard shape of the engagement.
        </p>
      </div>
      <div class="sd-scope-grid">
        <div class="sd-panel">
          <h3>Detailed scope of work</h3>
          <ol class="sd-numbered">
            <?php foreach ($scopeItems as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <div class="sd-panel sd-panel-gold">
          <h3>Deliverables</h3>
          <ul class="sd-deliverables">
            <?php foreach ($deliverables as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <section class="section sd-benefits">
    <div class="container sd-two-col">
      <div>
        <div class="eyebrow">BENEFITS</div>
        <h2 class="page-title">Why clients retain this service.</h2>
        <ul class="sd-check-list">
          <?php foreach ($benefits as $item): ?>
          <li><?= e($item) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <div class="eyebrow">ENGAGEMENT PROCESS</div>
        <h2 class="page-title">From request to delivery.</h2>
        <ol class="sd-process">
          <?php foreach ($process as $index => $step): ?>
          <li>
            <span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <p><?= e($step) ?></p>
          </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
  </section>

  <section class="section sd-pricing" id="pricing">
    <div class="container">
      <div class="section-head">
        <div class="eyebrow">PRICING &amp; PACKAGES</div>
        <h2>Transparent fees, agreed before work begins.</h2>
        <p>
          Choose a standard package when you submit your request, or ask for a custom quotation. All
          payments are verified by the firm before an invoice is marked paid.
        </p>
      </div>
      <div class="sd-consultation">
        <div>
          <span class="sd-consultation-label">Consultation fee</span>
          <strong><?= e($feeLabel) ?></strong>
          <p>An introductory consultation to confirm scope, documents and the right engagement package.</p>
        </div>
        <?php if ($feeNote !== ''): ?>
        <p class="sd-fee-note"><?= e($feeNote) ?></p>
        <?php endif; ?>
      </div>
      <?php if (count($packages) > 0): ?>
      <div class="sd-packages">
        <?php foreach ($packages as $package): ?>
        <?php $features = split_lines($package['features'] ?? ''); ?>
        <article class="sd-package<?= !empty($package['featured']) ? ' is-featured' : '' ?>">
          <?php if (!empty($package['featured'])): ?>
          <span class="sd-package-badge">Most chosen</span>
          <?php endif; ?>
          <h3><?= e($package['name']) ?></h3>
          <?php if (trim((string) ($package['summary'] ?? '')) !== ''): ?>
          <p class="sd-package-summary"><?= e($package['summary']) ?></p>
          <?php endif; ?>
          <div class="sd-package-price"><?= e(money($package['price'])) ?></div>
          <div class="sd-package-cycle"><?= e(billing_cycle_label($package['billing_cycle'])) ?></div>
          <ul>
            <?php foreach ($features as $feature): ?>
            <li><?= e($feature) ?></li>
            <?php endforeach; ?>
          </ul>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <p class="sd-pricing-note">
        Fees are quoted in Bangladeshi Taka. Government charges, filing fees and disbursements are
        billed separately at cost unless a package states otherwise.
      </p>
    </div>
  </section>

  <section class="sd-cta-band">
    <div class="container sd-cta-inner">
      <div>
        <div class="eyebrow">START YOUR ENGAGEMENT</div>
        <h2>Request <?= e($publicTitle) ?>.</h2>
        <p>
          Create a client account or sign in, submit your requirements and upload the documents we
          need. You will receive a service request reference and can track progress in your portal.
        </p>
      </div>
      <div class="sd-cta-actions">
        <?php $renderRequestAction(); ?>
        <a class="sd-quiet-link" href="<?= e(url('/contact#contact')) ?>">Prefer to speak first? Contact the firm ↗</a>
      </div>
    </div>
  </section>

  <section class="section sd-faqs">
    <div class="container sd-faq-layout">
      <div class="section-head">
        <div class="eyebrow">FREQUENTLY ASKED</div>
        <h2>Questions clients ask.</h2>
        <p>If your question is not answered here, the firm will address it during the consultation.</p>
      </div>
      <div class="sd-faq-list">
        <?php foreach ($faqs as $faq): ?>
        <details class="sd-faq">
          <summary><?= e($faq['question']) ?></summary>
          <p><?= e($faq['answer']) ?></p>
        </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="sd-disclaimer">
    <div class="container">
      <p>
        General information only; not legal advice. Services are provided under Bangladesh law and
        subject to agreed engagement terms. Saliheen &amp; Associates advises on Bangladesh law only;
        for matters in other jurisdictions the firm works with local counsel.
      </p>
    </div>
  </section>
</main>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => $publicTitle,
    'serviceType' => 'Legal service',
    'description' => $tagline !== '' ? $tagline : mb_substr(implode(' ', $overview), 0, 300),
    'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
    'provider' => [
        '@type' => 'LegalService',
        'name' => 'Saliheen & Associates',
        'url' => absolute_url('/'),
    ],
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'BDT',
        'price' => $fee === null || $fee === '' ? null : (float) $fee,
        'description' => 'Consultation fee',
    ],
], $jsonFlags) ?></script>
