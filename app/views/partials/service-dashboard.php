<?php
declare(strict_types=1);

$viewer = $viewer ?? 'client';
$isAdmin = $viewer === 'admin';
$service = $service ?? [];
$request = $request ?? null;
$company = $company ?? [];
$contact = $contact ?? [];
$messages = $messages ?? [];
$documents = $documents ?? [];
$invoices = $invoices ?? [];
$invoicePayments = $invoicePayments ?? [];
$availability = $availability ?? ['bkash' => false, 'bank' => false, 'sslcommerz' => false];
$bkashNumber = $bkashNumber ?? '';
$bankDetails = $bankDetails ?? '';
$instructions = $instructions ?? '';
$canCompose = $canCompose ?? false;
$baseUrl = $baseUrl ?? '';
$requestUrl = $requestUrl ?? '';
$billingUrl = $billingUrl ?? '';
$dashboardUrl = $dashboardUrl ?? '';
$messageAction = $messageAction ?? '';
$uploadAction = $uploadAction ?? '';
$downloadBase = $downloadBase ?? '';

$firmName = $firmName ?? 'Saliheen & Associates';
$firmEmail = $firmEmail ?? 'info@nsaliheen.com';
$firmPhone = $firmPhone ?? '+880 1713-079046';

$companyName = (string) ($company['name'] ?? $service['company_name'] ?? 'Client company');
$contactName = (string) ($contact['full_name'] ?? $service['client_name'] ?? 'Client contact');
$contactEmail = (string) ($contact['email'] ?? $service['client_email'] ?? '');
$contactPhone = (string) ($contact['phone'] ?? $company['contact_phone'] ?? '');
$contactCountry = (string) ($company['country'] ?? $contact['country'] ?? '');
$businessType = (string) ($company['business_type'] ?? '');

$progress = max(0, min(100, (int) ($service['progress'] ?? 0)));
$serviceLabel = service_status_label((string) $service['status']);
$serviceTone = service_status_tone((string) $service['status']);
$staff = trim((string) ($service['assigned_staff'] ?? ''));
$staffLabel = $staff !== '' ? $staff : 'To be assigned';
$startDate = $service['activation_date'] ?? null;
$requestRef = $request !== null ? service_request_ref((int) $request['id']) : '';
$requestStatus = $request !== null ? (string) $request['status'] : '';
$manualAvailable = !empty($availability['bkash']) || !empty($availability['bank']);
$convoBodyId = $isAdmin ? 'adminServiceConvoBody' : 'serviceConvoBody';
$convoScope = $isAdmin ? ' data-convo-scope="admin"' : '';
$packageName = (string) ($request['package_name'] ?? 'Custom scope');
$docCount = count($documents);
$iconSymbol = isset($service['icon']) && preg_match('/^i-[a-z0-9-]+$/', (string) $service['icon']) === 1
    ? (string) $service['icon']
    : 'i-shield';

$approved = $requestStatus === 'approved' || (string) $service['status'] === 'active';
$rejected = in_array($requestStatus, ['rejected', 'cancelled'], true);
$inReview = in_array($requestStatus, ['pending', 'under_review'], true);

$steps = [
    ['label' => 'Submitted', 'state' => ($request !== null || $approved) ? 'done' : 'active'],
    ['label' => 'Approved', 'state' => $approved ? 'done' : ($inReview ? 'active' : 'pending')],
    ['label' => 'Documents collection', 'state' => ($docCount > 0 || $progress > 0) ? 'done' : ($approved ? 'active' : 'pending')],
    ['label' => 'In progress', 'state' => $progress >= 80 ? 'done' : (($approved && $docCount > 0) ? 'active' : 'pending')],
    ['label' => 'Final review', 'state' => $progress >= 100 ? 'done' : ($progress >= 80 ? 'active' : 'pending')],
    ['label' => 'Completed', 'state' => $progress >= 100 ? 'done' : 'pending'],
];

if ($request === null) {
    $nextNote = $isAdmin
        ? 'No client request is linked to this service yet.'
        : 'Your service is being set up. The firm will contact you if anything is needed.';
} elseif ($rejected) {
    $nextNote = $isAdmin ? 'The client request was declined.' : 'This request was declined. The firm can advise on the next step.';
} elseif (!empty($request['info_requested_at']) && in_array($requestStatus, ['pending', 'under_review'], true)) {
    $nextNote = $isAdmin
        ? 'More information was requested from the client. Waiting for their reply.'
        : 'The firm has asked for more information. Reply in the messages below.';
} elseif ($inReview) {
    $nextNote = $isAdmin ? 'Review this request to approve or reject it.' : 'Your request is waiting for the firm to review it.';
} elseif ($progress >= 100) {
    $nextNote = 'Service completed. Download the final documents below.';
} elseif ($docCount === 0) {
    $nextNote = $isAdmin
        ? 'Waiting for the client to upload the required documents.'
        : 'Next: upload the required documents to get started.';
} elseif ($progress >= 80) {
    $nextNote = 'Final review is underway.';
} elseif ($progress > 0) {
    $nextNote = 'Work is in progress.';
} else {
    $nextNote = $isAdmin ? 'Service is active. Work has not started yet.' : 'The legal team will begin work shortly.';
}
?>
<section class="sw-overview">
  <div class="sw-ov-main">
    <span class="sw-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><use href="#<?= e($iconSymbol) ?>"/></svg></span>
    <div class="sw-ov-body">
      <p class="eyebrow">Service overview</p>
      <h1><?= e($service['name'] ?? 'Service') ?></h1>
      <p class="sw-lede"><?= e($service['description'] ?? '') ?></p>
      <div class="sw-chips">
        <span class="sw-chip">
          <span>Reference</span>
          <?php if ($requestUrl !== ''): ?>
            <a href="<?= e($requestUrl) ?>"><?= e($requestRef) ?></a>
          <?php else: ?>
            <b>No linked request</b>
          <?php endif; ?>
        </span>
        <span class="sw-chip"><span><?= $isAdmin ? 'Client' : 'Delivered by' ?></span><b><?= e($isAdmin ? $companyName : $firmName) ?></b></span>
        <span class="sw-chip"><span>Assigned lawyer</span><b><?= e($staffLabel) ?></b></span>
        <span class="sw-chip"><span>Start date</span><b><?= e(format_date($startDate)) ?></b></span>
      </div>
    </div>
    <div class="sw-overview-side">
      <span class="pill <?= e($serviceTone) ?>"><?= e($serviceLabel) ?></span>
      <div class="sw-ov-progress"><strong><?= $progress ?>%</strong><span>complete</span></div>
      <div class="progress-track" role="img" aria-label="<?= $progress ?> percent complete"><span style="width: <?= $progress ?>%"></span></div>
      <?php if ($isAdmin): ?>
        <div class="sw-overview-actions">
          <?php if ($requestUrl !== ''): ?><a class="btn ghost" href="<?= e($requestUrl) ?>">Open request</a><?php endif; ?>
          <a class="btn ghost" href="<?= e($dashboardUrl) ?>">Service management</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="grid-main request-layout" style="margin-top: 16px">
  <div class="stack">
    <section class="card" id="progress" data-section data-section-scope="<?= $isAdmin ? 'admin' : 'client' ?>" data-section-id="progress">
      <div class="card-head">
        <div>
          <h2>Service progress</h2>
          <p>Where this service stands right now.</p>
        </div>
        <div class="convo-tools">
          <button class="convo-btn" type="button" data-section-toggle aria-expanded="true" aria-controls="serviceProgressBody" aria-label="Show or hide service progress">Hide</button>
        </div>
      </div>

      <div class="section-body" id="serviceProgressBody" data-section-body>
        <ol class="sw-steps">
          <?php foreach ($steps as $index => $step): ?>
            <li class="sw-step is-<?= e($step['state']) ?>">
              <span class="sw-step-dot">
                <?php if ($step['state'] === 'done'): ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4 4 10-10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <?php else: ?>
                  <?= $index + 1 ?>
                <?php endif; ?>
              </span>
              <b><?= e($step['label']) ?></b>
            </li>
          <?php endforeach; ?>
        </ol>

        <div class="sw-next">
          <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-clock"/></svg>
          <span><strong>Next:</strong> <?= e($nextNote) ?></span>
        </div>

        <?php if ($request !== null && !empty($request['request_description'])): ?>
          <div class="request-note"><strong><?= $isAdmin ? 'Client requirements' : 'Your requirements' ?>:</strong> <?= nl2br(e($request['request_description'])) ?></div>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" id="invoices" data-section data-section-scope="<?= $isAdmin ? 'admin' : 'client' ?>" data-section-id="billing">
      <div class="card-head">
        <div>
          <h2>Billing &amp; payments</h2>
          <p><?= $isAdmin ? 'Invoice, due date and payment history for this service.' : 'Invoice, due date and payment status for this service.' ?></p>
        </div>
        <div class="convo-tools">
          <?php if ($billingUrl !== ''): ?><a class="link" href="<?= e($billingUrl) ?>">All invoices</a><?php endif; ?>
          <button class="convo-btn" type="button" data-section-toggle aria-expanded="true" aria-controls="serviceBillingBody" aria-label="Show or hide billing and payments">Hide</button>
        </div>
      </div>
      <div class="section-body" id="serviceBillingBody" data-section-body>
      <?php if ($request === null): ?>
        <p class="sub">No request is linked to this service, so there are no invoices yet.</p>
      <?php elseif ($invoices): ?>
        <div class="stack" style="gap: 12px">
          <?php foreach ($invoices as $invoice): ?>
            <?php
            $invoiceId = (int) $invoice['id'];
            $payments = $invoicePayments[$invoiceId] ?? [];
            ?>
            <article class="invoice-card sw-invoice">
              <div class="invoice-head">
                <div>
                  <b><?= e(invoice_reference($invoiceId)) ?></b>
                  <span class="meta"><?= e($invoice['description']) ?></span>
                  <?php if (!empty($invoice['package_name'])): ?>
                    <span class="meta">Package: <?= e($invoice['package_name']) ?><?= !empty($invoice['package_service_name']) ? ' · ' . e($invoice['package_service_name']) : '' ?></span>
                  <?php endif; ?>
                </div>
                <span class="pill <?= e(invoice_status_tone((string) $invoice['status'])) ?>"><?= e(invoice_status_label((string) $invoice['status'])) ?></span>
              </div>
              <div class="sw-invoice-amount">
                <strong><?= e(money($invoice['amount'], (string) $invoice['currency'])) ?></strong>
                <?php if (!empty($invoice['due_date'])): ?><span>Due <?= e(format_date($invoice['due_date'])) ?></span><?php endif; ?>
              </div>
              <p class="invoice-meta">
                Issued <?= e(format_date($invoice['issued_at'])) ?>
                · <?= e(billing_cycle_label((string) ($request['package_cycle'] ?? 'custom'))) ?>
                <?php if (!empty($invoice['paid_at'])): ?> · Paid <?= e(format_date($invoice['paid_at'])) ?><?php endif; ?>
              </p>

              <?php if ($payments): ?>
                <span class="sw-mini-label">Payment history</span>
                <ul class="pay-history">
                  <?php foreach ($payments as $payment): ?>
                    <li>
                      <span><?= e(payment_method_label((string) $payment['method'])) ?><b><?= e($payment['payer_reference'] ?: ($payment['transaction_ref'] ?: '—')) ?></b></span>
                      <span class="pill <?= e(payment_status_tone((string) $payment['status'])) ?>"><?= e(payment_status_label((string) $payment['status'])) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($invoice['status'] === 'sent'): ?>
                <?php if ($isAdmin): ?>
                  <p class="field-hint" style="margin-top: 12px">Waiting for the client to pay. Record receipts or verify transfers in the request workspace.</p>
                  <?php if ($requestUrl !== ''): ?><a class="btn ghost" href="<?= e($requestUrl) ?>#billing">Manage invoice</a><?php endif; ?>
                <?php elseif ($manualAvailable): ?>
                  <details class="sw-pay">
                    <summary class="btn solid">Pay Now</summary>
                    <form class="pay-form" method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/invoices/' . $invoiceId . '/pay') ?>">
                      <?= csrf_field() ?>
                      <div class="pay-fields">
                        <div class="field">
                          <label for="method-<?= $invoiceId ?>">Payment method</label>
                          <select id="method-<?= $invoiceId ?>" name="method" required>
                            <?php if (!empty($availability['bkash'])): ?><option value="bkash">bKash (personal)</option><?php endif; ?>
                            <?php if (!empty($availability['bank'])): ?><option value="bank">Bank transfer</option><?php endif; ?>
                          </select>
                        </div>
                        <div class="field">
                          <label for="reference-<?= $invoiceId ?>">Transaction ID / reference</label>
                          <input id="reference-<?= $invoiceId ?>" name="reference" type="text" maxlength="160" required placeholder="e.g. bKash TrxID or bank reference">
                        </div>
                      </div>
                      <div class="field">
                        <label for="note-<?= $invoiceId ?>">Note (optional)</label>
                        <input id="note-<?= $invoiceId ?>" name="note" type="text" maxlength="500" placeholder="Any detail the firm should match against the payment">
                      </div>
                      <div class="form-actions">
                        <button class="btn solid" type="submit">Submit payment advice</button>
                      </div>
                    </form>
                  </details>
                  <?php if (!empty($availability['sslcommerz'])): ?>
                    <form method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/invoices/' . $invoiceId . '/checkout') ?>" class="pay-online">
                      <?= csrf_field() ?>
                      <button class="btn ghost" type="submit">Pay online with SSLCommerz</button>
                    </form>
                  <?php endif; ?>
                <?php else: ?>
                  <p class="pay-unavailable">bKash and bank details have not been published yet. Contact <a class="text-link" href="mailto:<?= e($firmEmail) ?>"><?= e($firmEmail) ?></a> to arrange payment.</p>
                <?php endif; ?>
              <?php elseif ($invoice['status'] === 'awaiting_verification'): ?>
                <p class="field-hint" style="margin-top: 12px"><?= $isAdmin ? 'Client payment advice is waiting for verification.' : 'Your payment advice is waiting for the firm to confirm it.' ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if (!$isAdmin && $manualAvailable): ?>
          <div class="pay-instructions">
            <?php if ($bkashNumber !== ''): ?><p><strong>bKash:</strong> <?= e($bkashNumber) ?> (Personal)</p><?php endif; ?>
            <?php if ($bankDetails !== ''): ?><p><strong>Bank transfer:</strong><br><?= nl2br(e($bankDetails)) ?></p><?php endif; ?>
            <?php if ($instructions !== ''): ?><p><?= nl2br(e($instructions)) ?></p><?php endif; ?>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <p class="sub">No invoice has been issued yet.<?= $isAdmin ? ' Issue one from the request workspace when fees apply.' : ' The firm will send an invoice when fees apply.' ?></p>
      <?php endif; ?>
      </div>
    </section>

    <section class="card convo-card" id="conversation"<?= $request !== null ? ' data-convo data-convo-id="' . (int) $request['id'] . '"' . $convoScope : '' ?>>
      <div class="card-head convo-head">
        <div>
          <h2>Messages</h2>
          <p><?= $isAdmin ? 'Chat with the client about this service.' : 'Chat with the legal team about this service.' ?></p>
        </div>
        <?php if ($request !== null): ?>
          <div class="convo-tools">
            <span class="pill info"><?= count($messages) ?> message<?= count($messages) === 1 ? '' : 's' ?></span>
            <?php if ($messages): ?>
              <button class="convo-btn" type="button" data-convo-jump hidden>Latest <svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg></button>
            <?php endif; ?>
            <button class="convo-btn convo-toggle" type="button" data-convo-toggle aria-expanded="true" aria-controls="<?= e($convoBodyId) ?>">Hide</button>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($request === null): ?>
        <p class="sub">No request thread is linked to this service yet.</p>
      <?php else: ?>
        <div class="convo-body" id="<?= e($convoBodyId) ?>" data-convo-body>
          <?php if ($messages): ?>
            <div class="convo-thread" data-convo-thread tabindex="0" role="log" aria-label="Conversation messages">
              <ul class="msg-thread">
                <?php foreach ($messages as $message): ?>
                  <?php
                  $ownRole = $isAdmin ? 'admin' : 'client';
                  $own = $message['author_role'] === $ownRole;
                  $authorFallback = $message['author_role'] === 'system'
                      ? 'System'
                      : ($message['author_role'] === 'admin' ? $firmName : $companyName);
                  ?>
                  <li class="msg <?= $own ? 'msg-own' : 'msg-firm' ?>">
                    <div class="msg-meta">
                      <b><?= e($message['author_name'] ?: $authorFallback) ?></b>
                      <span><?= e($message['author_role'] === 'admin' ? 'Legal team' : ($message['author_role'] === 'client' ? 'Client' : 'System')) ?> · <?= e(format_date($message['created_at'], 'd M Y, H:i')) ?></span>
                    </div>
                    <p><?= nl2br(e($message['body'])) ?></p>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php else: ?>
            <p class="sub">No messages yet.</p>
          <?php endif; ?>

          <?php if ($canCompose): ?>
            <form class="msg-form" method="post" action="<?= e($messageAction) ?>">
              <?= csrf_field() ?>
              <?php if ($isAdmin): ?><input type="hidden" name="action" value="message"><?php endif; ?>
              <div class="field">
                <label for="serviceMessageBody"><?= $isAdmin ? 'Reply to the client' : 'Reply to the legal team' ?></label>
                <textarea id="serviceMessageBody" name="message" rows="2" maxlength="4000" required placeholder="<?= $isAdmin ? 'Share an update or ask for information.' : 'Ask a question or add details.' ?>"></textarea>
              </div>
              <div class="form-actions"><button class="btn solid" type="submit">Send message</button></div>
            </form>
          <?php else: ?>
            <p class="field-hint">This request is closed. <?= $isAdmin ? 'Open the request record to review its history.' : 'Start a new request if you need more help.' ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="card" id="documents" data-section data-section-scope="<?= $isAdmin ? 'admin' : 'client' ?>" data-section-id="documents">
      <div class="card-head">
        <div>
          <h2>Documents</h2>
          <p><?= $isAdmin ? 'Files shared by the client and the firm.' : 'Files shared with the legal team.' ?></p>
        </div>
        <div class="convo-tools">
          <?php if ($request !== null): ?><span class="pill neutral"><?= $docCount ?> file<?= $docCount === 1 ? '' : 's' ?></span><?php endif; ?>
          <button class="convo-btn" type="button" data-section-toggle aria-expanded="true" aria-controls="serviceDocumentsBody" aria-label="Show or hide documents">Hide</button>
        </div>
      </div>
      <div class="section-body" id="serviceDocumentsBody" data-section-body>
      <?php if ($request === null): ?>
        <p class="sub">No request is linked to this service yet.</p>
      <?php else: ?>
        <?php if ($documents): ?>
          <div class="doc-list">
            <?php foreach ($documents as $document): ?>
              <?php
              $bytes = (int) $document['size_bytes'];
              $sizeLabel = $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
              $uploaderRole = ($document['uploaded_by_role'] ?? '') === 'admin' ? 'admin' : 'client';
              ?>
              <div class="doc">
                <span class="doc-icon"><svg viewBox="0 0 24 24"><use href="#i-doc"/></svg></span>
                <span class="meta">
                  <b><?= e($document['original_name']) ?></b>
                  <span><?= e($sizeLabel) ?> · <span class="doc-by is-<?= $uploaderRole ?>"><?= $uploaderRole === 'admin' ? 'Admin' : 'Client' ?></span> · <?= e(format_date($document['created_at'])) ?></span>
                </span>
                <a class="link" href="<?= e($downloadBase . (int) $document['id']) ?>">Download</a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="sub">No documents have been shared yet.</p>
        <?php endif; ?>

        <form class="upload-form" method="post" action="<?= e($uploadAction) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <?php if ($isAdmin): ?><input type="hidden" name="action" value="upload"><?php endif; ?>
          <div class="field">
            <label for="serviceDocuments">Upload documents</label>
            <input id="serviceDocuments" name="documents[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.csv">
            <p class="field-hint">Up to 5 files, 10 MB each. <?= $isAdmin ? 'Uploaded files are shared with the client.' : 'Uploaded files are shared with the legal team.' ?></p>
          </div>
          <div class="form-actions"><button class="btn ghost" type="submit">Upload documents</button></div>
        </form>
      <?php endif; ?>
      </div>
    </section>
  </div>

  <div class="stack">
    <section class="card" id="service-information">
      <div class="card-head"><div><h2>Service information</h2><p>The people involved and what is included.</p></div></div>
      <div class="sw-info-grid">
        <div class="sw-info-block">
          <span class="sw-party-label">Legal team</span>
          <b><?= e($firmName) ?></b>
          <span>Assigned lawyer: <?= e($staffLabel) ?></span>
          <span><a class="text-link" href="mailto:<?= e($firmEmail) ?>"><?= e($firmEmail) ?></a><br><a class="text-link" href="tel:<?= e(preg_replace('/\s+/', '', $firmPhone)) ?>"><?= e($firmPhone) ?></a></span>
        </div>
        <div class="sw-info-block">
          <span class="sw-party-label"><?= $isAdmin ? 'Client' : 'Your company' ?></span>
          <b><?= e($companyName) ?></b>
          <span><?= e($contactName) ?><?= $businessType !== '' ? ' · ' . e($businessType) : '' ?></span>
          <?php if ($contactEmail !== '' || $contactPhone !== ''): ?>
            <span>
              <?php if ($contactEmail !== ''): ?><a class="text-link" href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a><?php endif; ?>
              <?php if ($contactEmail !== '' && $contactPhone !== ''): ?><br><?php endif; ?>
              <?php if ($contactPhone !== ''): ?><a class="text-link" href="tel:<?= e(preg_replace('/\s+/', '', $contactPhone)) ?>"><?= e($contactPhone) ?></a><?php endif; ?>
            </span>
          <?php endif; ?>
          <?php if ($contactCountry !== ''): ?><span><?= e($contactCountry) ?></span><?php endif; ?>
          <?php if ($isAdmin): ?><a class="link" href="<?= url('/admin/clients') ?>#companies">Open client record</a><?php endif; ?>
        </div>
      </div>

      <div class="sw-info-block sw-info-scope">
        <span class="sw-party-label">What's included</span>
        <?php if (!empty($service['features'])): ?>
          <ul class="sw-scope">
            <?php foreach ($service['features'] as $feature): ?>
              <li><svg viewBox="0 0 24 24"><use href="#i-check"/></svg><?= e($feature) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="sub">The firm will confirm the scope in the messages.</p>
        <?php endif; ?>
      </div>

      <dl class="sw-facts">
        <div><dt>Package</dt><dd><?= e($packageName) ?></dd></div>
        <?php if ($request !== null): ?>
          <div><dt>Submitted</dt><dd><?= e(format_date($request['created_at'])) ?></dd></div>
          <?php if (!empty($request['reviewed_at'])): ?><div><dt>Reviewed</dt><dd><?= e(format_date($request['reviewed_at'])) ?></dd></div><?php endif; ?>
        <?php endif; ?>
      </dl>
    </section>

    <section class="card sw-help-card">
      <div class="card-head"><div><h2>Need help?</h2><p>Quote <?= $requestRef !== '' ? e($requestRef) : e($service['name'] ?? 'this service') ?> in any message.</p></div></div>
      <div class="sw-help-lines">
        <div><span>Email</span><a href="mailto:<?= e($firmEmail) ?>"><?= e($firmEmail) ?></a></div>
        <div><span>Phone</span><a href="tel:<?= e(preg_replace('/\s+/', '', $firmPhone)) ?>"><?= e($firmPhone) ?></a></div>
      </div>
    </section>
  </div>
</div>

<?php if ($isAdmin): ?>
  <section class="card sw-admin-controls" id="admin-controls">
    <div class="card-head">
      <div>
        <h2>Admin controls</h2>
        <p>Manage this client's service. Changes appear in the client dashboard immediately.</p>
      </div>
      <span class="pill neutral">Admin only</span>
    </div>
    <form class="sw-admin-form" method="post" action="<?= e($baseUrl) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="admin_notes" value="<?= e($service['admin_notes'] ?? '') ?>">
      <div class="sw-admin-fields">
        <div class="field">
          <label for="dash-staff">Assign lawyer</label>
          <input id="dash-staff" name="assigned_staff" type="text" maxlength="160" value="<?= e($staff) ?>" placeholder="Name of responsible lawyer">
        </div>
        <div class="field">
          <label for="dash-start">Set start date</label>
          <input id="dash-start" name="start_date" type="date" value="<?= e($startDate ? substr((string) $startDate, 0, 10) : '') ?>">
        </div>
        <div class="field">
          <label for="dash-progress">Update progress %</label>
          <input id="dash-progress" name="progress" type="number" min="0" max="100" value="<?= $progress ?>">
        </div>
      </div>
      <div class="sw-admin-actions">
        <button class="btn solid" type="submit">Save changes</button>
        <a class="btn ghost" href="#documents">Upload documents</a>
        <?php if ($request !== null && in_array($requestStatus, ['pending', 'under_review'], true)): ?>
          <a class="btn review" href="<?= e($requestUrl) ?>#review">Approve or reject</a>
        <?php endif; ?>
      </div>
    </form>
    <form class="sw-admin-status" method="post" action="<?= e($baseUrl) ?>">
      <?= csrf_field() ?>
      <?php if ((string) $service['status'] === 'active'): ?>
        <button class="btn ghost" type="submit" name="action" value="deactivate">Deactivate service</button>
      <?php else: ?>
        <button class="btn gold" type="submit" name="action" value="activate">Activate service</button>
      <?php endif; ?>
      <span>Deactivating hides the active service from the client's dashboard.</span>
    </form>
  </section>
<?php endif; ?>
