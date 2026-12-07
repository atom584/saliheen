<?php
declare(strict_types=1);

$statusTone = match ($request['status']) {
    'approved' => 'ok',
    'rejected' => 'high',
    'cancelled' => 'neutral',
    'under_review' => 'info',
    default => 'med',
};
$statusLabel = request_status_label((string) $request['status']);
$workspaceActive = ($assignment['status'] ?? '') === 'active';
$manualAvailable = $availability['bkash'] || $availability['bank'];
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Service request</p>
    <h1><?= e(service_request_ref((int) $request['id'])) ?></h1>
    <p class="sub"><?= e($request['service_name']) ?> · submitted <?= e(format_date($request['created_at'])) ?> · <span class="pill <?= e($statusTone) ?>"><?= e($statusLabel) ?></span></p>
  </div>
  <div class="head-actions">
    <?php if ($workspaceActive): ?>
      <a class="btn gold" href="<?= e(service_dashboard_url($assignment)) ?>">Open Service Dashboard</a>
    <?php else: ?>
      <a class="btn ghost" href="<?= url('/services/' . $request['service_slug']) ?>">Service details</a>
    <?php endif; ?>
  </div>
</section>

<div class="grid-main request-layout">
  <div class="stack">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>Your requirements</h2>
          <p>Submitted by <?= e($user['full_name']) ?> on <?= e(format_date($request['created_at'], 'd M Y, H:i')) ?>.</p>
        </div>
        <?php if (!empty($request['package_name'])): ?><span class="pill info"><?= e($request['package_name']) ?></span><?php endif; ?>
      </div>
      <?php if (!empty($request['request_description'])): ?>
        <p class="request-body"><?= nl2br(e($request['request_description'])) ?></p>
      <?php else: ?>
        <p class="sub">No written requirements were attached to this request. Use the conversation below to add details.</p>
      <?php endif; ?>
    </section>

    <section class="card" id="invoices">
      <div class="card-head">
        <div>
          <h2>Invoices &amp; payments</h2>
          <p>Fees are invoiced by the firm. Payments are verified before an invoice is marked paid.</p>
        </div>
        <a class="link" href="<?= url('/client/billing') ?>">Billing overview</a>
      </div>

      <?php if ($invoices): ?>
        <div class="stack" style="gap: 14px">
          <?php foreach ($invoices as $invoice): ?>
            <?php
            $invoiceId = (int) $invoice['id'];
            $payments = $invoicePayments[$invoiceId] ?? [];
            ?>
            <article class="invoice-card">
              <div class="invoice-head">
                <div>
                  <b><?= e(invoice_reference($invoiceId)) ?></b>
                  <span class="meta"><?= e($invoice['description']) ?></span>
                  <?php if (!empty($invoice['package_name'])): ?>
                    <span class="meta">Package: <?= e($invoice['package_name']) ?><?= !empty($invoice['package_service_name']) ? ' · ' . e($invoice['package_service_name']) : '' ?></span>
                  <?php endif; ?>
                </div>
                <div class="invoice-amount">
                  <strong><?= e(money($invoice['amount'], (string) $invoice['currency'])) ?></strong>
                  <span class="pill <?= e(invoice_status_tone((string) $invoice['status'])) ?>"><?= e(invoice_status_label((string) $invoice['status'])) ?></span>
                </div>
              </div>
              <p class="invoice-meta">
                Issued <?= e(format_date($invoice['issued_at'])) ?>
                <?php if (!empty($invoice['due_date'])): ?> · Due <?= e(format_date($invoice['due_date'])) ?><?php endif; ?>
                · <?= e(billing_cycle_label((string) ($request['package_cycle'] ?? 'custom'))) ?>
              </p>

              <?php if ($payments): ?>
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
                <?php if ($manualAvailable): ?>
                  <form class="pay-form" method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/invoices/' . $invoiceId . '/pay') ?>">
                    <?= csrf_field() ?>
                    <div class="pay-fields">
                      <div class="field">
                        <label for="method-<?= $invoiceId ?>">Payment method</label>
                        <select id="method-<?= $invoiceId ?>" name="method" required>
                          <?php if ($availability['bkash']): ?><option value="bkash">bKash (personal)</option><?php endif; ?>
                          <?php if ($availability['bank']): ?><option value="bank">Bank transfer</option><?php endif; ?>
                        </select>
                      </div>
                      <div class="field">
                        <label for="reference-<?= $invoiceId ?>">Transaction ID / transfer reference</label>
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
                <?php else: ?>
                  <p class="pay-unavailable">bKash and bank collection details have not been published for this deployment yet. Contact <a class="text-link" href="mailto:info@nsaliheen.com">info@nsaliheen.com</a> to arrange payment.</p>
                <?php endif; ?>

                <?php if ($availability['sslcommerz']): ?>
                  <form method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/invoices/' . $invoiceId . '/checkout') ?>" class="pay-online">
                    <?= csrf_field() ?>
                    <button class="btn ghost" type="submit">Pay online with SSLCommerz</button>
                  </form>
                <?php else: ?>
                  <p class="field-hint">SSLCommerz online checkout is not configured for this deployment.</p>
                <?php endif; ?>
              <?php elseif ($invoice['status'] === 'awaiting_verification'): ?>
                <p class="field-hint">Your payment advice is awaiting firm verification. The invoice will be marked paid once confirmed.</p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($manualAvailable): ?>
          <div class="pay-instructions">
            <?php if ($bkashNumber !== ''): ?><p><strong>bKash:</strong> <?= e($bkashNumber) ?> (Personal)</p><?php endif; ?>
            <?php if ($bankDetails !== ''): ?><p><strong>Bank transfer:</strong><br><?= nl2br(e($bankDetails)) ?></p><?php endif; ?>
            <?php if ($instructions !== ''): ?><p><?= nl2br(e($instructions)) ?></p><?php endif; ?>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <p class="sub">No invoice has been issued for this request yet. The firm will send a quotation or invoice when fees apply.</p>
      <?php endif; ?>
    </section>

    <section class="card convo-card" id="conversation" data-convo data-convo-id="<?= (int) $request['id'] ?>">
      <div class="card-head convo-head">
        <div>
          <h2>Conversation</h2>
          <p>Messages between your company and the firm about this request.</p>
        </div>
        <div class="convo-tools">
          <span class="pill info"><?= count($messages) ?> message<?= count($messages) === 1 ? '' : 's' ?></span>
          <?php if ($messages): ?>
            <button class="convo-btn" type="button" data-convo-jump hidden>Latest <svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg></button>
          <?php endif; ?>
          <button class="convo-btn convo-toggle" type="button" data-convo-toggle aria-expanded="true" aria-controls="requestConvoBody">Hide</button>
        </div>
      </div>

      <div class="convo-body" id="requestConvoBody" data-convo-body>
        <?php if ($messages): ?>
          <div class="convo-thread" data-convo-thread tabindex="0" role="log" aria-label="Conversation messages">
            <ul class="msg-thread">
              <?php foreach ($messages as $message): ?>
                <?php $own = $message['author_role'] === 'client'; ?>
                <li class="msg <?= $own ? 'msg-own' : 'msg-firm' ?>">
                  <div class="msg-meta">
                    <b><?= e($message['author_name'] ?: ($own ? 'Your company' : ($message['author_role'] === 'system' ? 'System' : 'Saliheen & Associates'))) ?></b>
                    <span><?= e($message['author_role'] === 'admin' ? 'Legal team' : ($own ? 'Client' : 'System')) ?> · <?= e(format_date($message['created_at'], 'd M Y, H:i')) ?></span>
                  </div>
                  <p><?= nl2br(e($message['body'])) ?></p>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <p class="sub">No messages yet.</p>
        <?php endif; ?>

        <?php if ($canReply): ?>
          <form class="msg-form" method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/messages') ?>">
            <?= csrf_field() ?>
            <div class="field">
              <label for="messageBody">Reply to the firm</label>
              <textarea id="messageBody" name="message" rows="3" maxlength="4000" required placeholder="Provide the information requested or add context to your request."></textarea>
            </div>
            <div class="form-actions"><button class="btn solid" type="submit">Send message</button></div>
          </form>
        <?php else: ?>
          <p class="field-hint">This request is closed. Start a new request if you need further assistance.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" id="documents">
      <div class="card-head">
        <div>
          <h2>Documents</h2>
          <p>Files shared for this request. Download links are limited to your company.</p>
        </div>
        <span class="pill neutral"><?= count($documents) ?> file<?= count($documents) === 1 ? '' : 's' ?></span>
      </div>

      <?php if ($documents): ?>
        <div class="doc-list">
          <?php foreach ($documents as $document): ?>
            <?php
            $bytes = (int) $document['size_bytes'];
            $sizeLabel = $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
            ?>
            <div class="doc">
              <span class="doc-icon"><svg viewBox="0 0 24 24"><use href="#i-doc"/></svg></span>
              <span class="meta">
                <b><?= e($document['original_name']) ?></b>
                <span><?= e($sizeLabel) ?> · <?= e($document['uploaded_by_role'] === 'admin' ? 'Firm' : 'Client') ?> · <?= e(format_date($document['created_at'])) ?></span>
              </span>
              <a class="link" href="<?= url('/client/requests/' . (int) $request['id'] . '/documents/' . (int) $document['id']) ?>">Download</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="sub">No documents have been shared yet.</p>
      <?php endif; ?>

      <form class="upload-form" method="post" action="<?= url('/client/requests/' . (int) $request['id'] . '/documents') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="field">
          <label for="requestDocuments">Add documents</label>
          <input id="requestDocuments" name="documents[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.csv">
          <p class="field-hint">Up to 5 files, 10 MB each. PDF, Word, Excel, PNG, JPG, TXT or CSV.</p>
        </div>
        <div class="form-actions"><button class="btn ghost" type="submit">Upload documents</button></div>
      </form>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Request summary</h2><p>Reference and review details.</p></div></div>
      <dl class="profile-list request-facts">
        <div><dt>Reference</dt><dd><?= e(service_request_ref((int) $request['id'])) ?></dd></div>
        <div><dt>Service</dt><dd><?= e($request['service_name']) ?></dd></div>
        <div><dt>Package</dt><dd><?= e($request['package_name'] ?? 'Custom scope') ?></dd></div>
        <div><dt>Submitted</dt><dd><?= e(format_date($request['created_at'])) ?></dd></div>
        <div><dt>Status</dt><dd><span class="pill <?= e($statusTone) ?>"><?= e($statusLabel) ?></span></dd></div>
        <?php if (!empty($request['reviewed_at'])): ?><div><dt>Reviewed</dt><dd><?= e(format_date($request['reviewed_at'])) ?></dd></div><?php endif; ?>
        <?php if (!empty($request['assigned_to'])): ?><div><dt>Assigned to</dt><dd><?= e($request['assigned_to']) ?></dd></div><?php endif; ?>
      </dl>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Review progress</h2><p>Where this request stands.</p></div></div>
      <ul class="feed">
        <li><b>Request submitted</b><span><?= e(format_date($request['created_at'], 'd M Y, H:i')) ?></span></li>
        <?php if (!empty($request['info_requested_at'])): ?>
          <li><b>Additional information requested</b><span><?= e(format_date($request['info_requested_at'], 'd M Y, H:i')) ?></span></li>
        <?php endif; ?>
        <?php if ($request['status'] === 'approved'): ?>
          <li><b>Approved by the firm</b><span><?= e(format_date($request['reviewed_at'] ?? null, 'd M Y, H:i')) ?></span></li>
        <?php elseif ($request['status'] === 'rejected'): ?>
          <li><b>Request declined</b><span><?= e(format_date($request['reviewed_at'] ?? null, 'd M Y, H:i')) ?></span></li>
        <?php elseif ($request['status'] === 'under_review'): ?>
          <li><b>Under review</b><span>The firm is reviewing your request.</span></li>
        <?php else: ?>
          <li><b>Awaiting firm review</b><span>You will see updates in this thread.</span></li>
        <?php endif; ?>
        <?php if ($workspaceActive): ?>
          <li><b>Service active</b><span>Available in My Selected Services.</span></li>
        <?php endif; ?>
      </ul>
      <?php if (!empty($assignment['progress'])): ?>
        <div class="progress-track" style="margin-top: 14px" role="img" aria-label="<?= (int) $assignment['progress'] ?> percent complete"><span style="width: <?= (int) $assignment['progress'] ?>%"></span></div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Need help?</h2><p>Talk to the firm about this request.</p></div></div>
      <ul class="feed">
        <li><b>Email</b><span><a class="text-link" href="mailto:info@nsaliheen.com">info@nsaliheen.com</a></span></li>
        <li><b>Quote your reference</b><span><?= e(service_request_ref((int) $request['id'])) ?> in any correspondence.</span></li>
      </ul>
    </section>
  </div>
</div>
