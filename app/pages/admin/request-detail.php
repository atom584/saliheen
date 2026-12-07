<?php
declare(strict_types=1);

$requestId = (int) $request['id'];
$statusTone = match ($request['status']) {
    'approved' => 'ok',
    'rejected' => 'high',
    'cancelled' => 'neutral',
    'under_review' => 'info',
    default => 'med',
};
$assignmentActive = ($request['assignment_status'] ?? '') === 'active';
$manualAvailable = $availability['bkash'] || $availability['bank'];
$backTo = url('/admin/services') . '#service-requests';
$kindLabels = [
    'consultation' => 'Consultation fee',
    'package' => 'Package fee',
    'advance' => 'Advance payment',
    'custom_quote' => 'Custom quotation',
    'recurring' => 'Recurring fee',
];
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Service request · Admin review</p>
    <h1><?= e(service_request_ref($requestId)) ?></h1>
    <p class="sub">
      <?= e($request['service_name']) ?> ·
      <a class="text-link" href="<?= url('/admin/clients') ?>#companies"><?= e($request['company_name']) ?></a> ·
      submitted <?= e(format_date($request['created_at'])) ?> ·
      <span class="pill <?= e($statusTone) ?>"><?= e(request_status_label((string) $request['status'])) ?></span>
    </p>
  </div>
  <div class="head-actions">
    <?php if (!empty($request['assignment_id'])): ?>
      <a class="btn gold" href="<?= url('/admin/services/' . (int) $request['assignment_id']) ?>">Service dashboard</a>
    <?php endif; ?>
    <a class="btn ghost" href="<?= e($backTo) ?>"><svg viewBox="0 0 24 24"><use href="#i-back"/></svg>Service Management</a>
    <a class="btn ghost" href="<?= url('/admin/billing') ?>">Billing</a>
    <a class="btn ghost" href="<?= url('/services/' . $request['service_slug']) ?>" target="_blank" rel="noopener">Public page</a>
  </div>
</section>

<div class="grid-main request-layout">
  <div class="stack">
    <section class="card" id="request">
      <div class="card-head">
        <div>
          <h2>Client &amp; requirements</h2>
          <p>
            <?= e($request['client_name']) ?> · <?= e($request['client_email']) ?>
            <?php if (!empty($request['client_phone'])): ?> · <?= e($request['client_phone']) ?><?php endif; ?>
          </p>
        </div>
        <?php if (!empty($request['package_name'])): ?><span class="pill info"><?= e($request['package_name']) ?></span><?php endif; ?>
      </div>
      <?php if (!empty($request['request_description'])): ?>
        <p class="request-body"><?= nl2br(e($request['request_description'])) ?></p>
      <?php else: ?>
        <p class="sub">No written requirements were submitted.</p>
      <?php endif; ?>
    </section>

    <section class="card" id="review">
      <div class="card-head">
        <div>
          <h2>Review decision</h2>
          <p>Assign the responsible legal professional. Approval activates the service under My Selected Services.</p>
        </div>
        <span class="pill <?= e($statusTone) ?>"><?= e(request_status_label((string) $request['status'])) ?></span>
      </div>

      <form class="admin-request-form review-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="assigned_staff">Assigned legal professional</label>
          <input id="assigned_staff" name="assigned_staff" type="text" maxlength="160" value="<?= e($request['assigned_staff'] ?? '') ?>" placeholder="Name of responsible lawyer or adviser">
        </div>
        <div class="field">
          <label for="start_date">Service start date</label>
          <input id="start_date" name="start_date" type="date" value="<?= e(!empty($request['activation_date']) ? substr((string) $request['activation_date'], 0, 10) : '') ?>">
        </div>
        <div class="field span-2">
          <label for="admin_notes">Internal note (admin only)</label>
          <textarea id="admin_notes" name="admin_notes" rows="2" maxlength="2000" placeholder="Scope confirmation, onboarding notes or next steps. Never shown to the client."><?= e($request['admin_notes'] ?? '') ?></textarea>
        </div>
        <div class="form-actions">
          <?php if ($request['status'] !== 'under_review' && $request['status'] !== 'approved'): ?>
            <button class="btn review" type="submit" name="action" value="review">Mark under review</button>
          <?php endif; ?>
          <?php if ($request['status'] !== 'approved'): ?>
            <button class="btn approve" type="submit" name="action" value="approve">Approve &amp; activate</button>
          <?php endif; ?>
          <?php if ($request['status'] !== 'rejected'): ?>
            <button class="btn reject" type="submit" name="action" value="reject">Reject</button>
          <?php endif; ?>
        </div>
      </form>
      <p class="field-hint" style="margin-top: 10px">Approval notifies the client by email and opens the service workspace. Rejection records the decision in the thread and keeps the service inactive.</p>
    </section>

    <section class="card" id="info-request">
      <div class="card-head">
        <div>
          <h2>Request additional information</h2>
          <p>The message is emailed to the client and posted in the request thread.</p>
        </div>
      </div>
      <form class="request-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request_info">
        <div class="field">
          <label for="info_staff">Assigned legal professional (optional)</label>
          <input id="info_staff" name="assigned_staff" type="text" maxlength="160" value="<?= e($request['assigned_staff'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="info_message">Information needed <em>*</em></label>
          <textarea id="info_message" name="message" rows="3" maxlength="2000" required placeholder="Tell the client exactly what is missing, for example incorporation documents or board minutes."></textarea>
        </div>
        <div class="form-actions">
          <button class="btn solid" type="submit">Send information request</button>
        </div>
      </form>
    </section>

    <section class="card" id="billing">
      <div class="card-head">
        <div>
          <h2>Invoices, quotations &amp; payments</h2>
          <p>Issue a package, consultation, advance or custom quotation before payment. Payments are verified before an invoice is marked paid.</p>
        </div>
        <a class="link" href="<?= url('/admin/billing') ?>#invoices">All invoices</a>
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
                  <span class="meta"><?= e($invoice['description']) ?> · <?= e($kindLabels[$invoice['kind']] ?? ucfirst((string) $invoice['kind'])) ?></span>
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
                      <span>
                        <?= e(payment_method_label((string) $payment['method'])) ?>
                        <b><?= e($payment['payer_reference'] ?: ($payment['transaction_ref'] ?: '—')) ?></b>
                        <span class="meta"><?= e(format_date($payment['created_at'], 'd M Y, H:i')) ?><?= !empty($payment['submitted_by']) ? ' · ' . e($payment['submitted_by']) : '' ?></span>
                      </span>
                      <span class="pill <?= e(payment_status_tone((string) $payment['status'])) ?>"><?= e(payment_status_label((string) $payment['status'])) ?></span>
                    </li>
                    <?php if ($payment['status'] === 'submitted' && in_array($payment['method'], ['bkash', 'bank'], true)): ?>
                      <li class="pay-actions">
                        <form method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="verify-payment">
                          <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                          <button class="btn solid" type="submit">Verify payment</button>
                        </form>
                        <form class="reject-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="reject-payment">
                          <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                          <input type="text" name="reason" maxlength="500" placeholder="Reason (optional)" aria-label="Rejection reason">
                          <button class="btn ghost" type="submit">Reject payment</button>
                        </form>
                      </li>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($invoice['status'] !== 'paid'): ?>
                <details class="req-actions" style="margin-top: 12px">
                  <summary>Record a received payment for <?= e(invoice_reference($invoiceId)) ?></summary>
                  <form class="request-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="record-receipt">
                    <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                    <div class="pay-fields">
                      <div class="field">
                        <label for="receipt-method-<?= $invoiceId ?>">Payment method</label>
                        <select id="receipt-method-<?= $invoiceId ?>" name="method" required>
                          <option value="bkash">bKash</option>
                          <option value="bank">Bank transfer</option>
                        </select>
                      </div>
                      <div class="field">
                        <label for="receipt-ref-<?= $invoiceId ?>">Receipt / transfer reference</label>
                        <input id="receipt-ref-<?= $invoiceId ?>" name="reference" type="text" maxlength="160" required>
                      </div>
                    </div>
                    <div class="field">
                      <label for="receipt-note-<?= $invoiceId ?>">Note (optional)</label>
                      <input id="receipt-note-<?= $invoiceId ?>" name="note" type="text" maxlength="500">
                    </div>
                    <div class="form-actions">
                      <button class="btn gold" type="submit">Record &amp; mark paid</button>
                    </div>
                  </form>
                </details>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="sub">No invoice or quotation has been issued yet.</p>
      <?php endif; ?>

      <form class="request-form issue-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>" id="issue-invoice" data-issue-form>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="issue-invoice">
        <input type="hidden" name="kind" value="custom_quote">
        <div class="issue-head">
          <h3 class="form-title">Issue invoice or quotation</h3>
          <p class="issue-sub">Bill <?= e((string) ($request['service_name'] ?? 'this service')) ?> or send a custom quotation to the client.</p>
        </div>

        <div class="field">
          <label for="invoice_package">Linked package <span class="label-note">Optional</span></label>
          <select id="invoice_package" name="package_id">
            <option value="" data-price="">No package — custom amount</option>
            <?php
            $packagesByService = [];
            foreach ($packages as $package) {
                $packagesByService[(string) ($package['service_name'] ?? 'Services')][] = $package;
            }
            ?>
            <?php foreach ($packagesByService as $serviceLabel => $servicePackages): ?>
              <optgroup label="<?= e($serviceLabel) ?>">
                <?php foreach ($servicePackages as $package): ?>
                  <option value="<?= (int) $package['id'] ?>" data-price="<?= $package['price'] !== null ? e((string) $package['price']) : '' ?>"<?= (int) ($request['package_id'] ?? 0) === (int) $package['id'] ? ' selected' : '' ?>><?= e($package['name']) ?><?= $package['price'] !== null ? ' — ' . e(money($package['price'])) : ' — quotation' ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <p class="field-hint">Firm-wide packages, grouped by service. Selecting one links the invoice to that service and fills its price.</p>
        </div>

        <div class="issue-row">
          <div class="field">
            <label for="invoice_amount">Amount <em>*</em></label>
            <div class="money-field">
              <span>BDT</span>
              <input id="invoice_amount" name="amount" type="number" min="0.01" max="9999999.99" step="0.01" required placeholder="0.00">
            </div>
          </div>
          <div class="field">
            <label for="invoice_due">Payment due date <span class="label-note">Optional</span></label>
            <input id="invoice_due" name="due_date" type="date">
          </div>
        </div>

        <div class="field">
          <label for="invoice_description">Description <em>*</em></label>
          <input id="invoice_description" name="description" type="text" maxlength="255" required value="<?= e((string) ($request['service_name'] ?? '')) ?>" placeholder="e.g. Board governance review — engagement fee">
          <p class="field-hint">The service name is prefilled. Add the fee detail, e.g. “<?= e((string) ($request['service_name'] ?? 'Service')) ?> — engagement fee”.</p>
        </div>

        <div class="issue-actions">
          <p class="issue-note">The invoice is issued immediately at this amount. The client receives an email with the reference and can pay from the portal.</p>
          <button class="btn solid" type="submit">Issue invoice</button>
        </div>
      </form>

      <div class="pay-instructions">
        <?php if ($bkashNumber !== ''): ?><p><strong>bKash:</strong> <?= e($bkashNumber) ?> (Personal)</p><?php endif; ?>
        <?php if ($bankDetails !== ''): ?><p><strong>Bank transfer:</strong><br><?= nl2br(e($bankDetails)) ?></p><?php endif; ?>
        <?php if ($bkashNumber === '' && $bankDetails === ''): ?>
          <p>Payment collection details are not configured. <a class="text-link" href="<?= url('/admin/settings') ?>#payments">Add bKash and bank details in Website Settings</a>.</p>
        <?php endif; ?>
        <?php if (!$availability['sslcommerz']): ?><p class="field-hint">SSLCommerz online checkout is not configured for this deployment.</p><?php endif; ?>
      </div>
    </section>

    <section class="card convo-card" id="conversation" data-convo data-convo-id="<?= (int) $requestId ?>" data-convo-scope="admin">
      <div class="card-head convo-head">
        <div>
          <h2>Conversation</h2>
          <p>Messages exchanged with the client about this request.</p>
        </div>
        <div class="convo-tools">
          <span class="pill info"><?= count($messages) ?> message<?= count($messages) === 1 ? '' : 's' ?></span>
          <?php if ($messages): ?>
            <button class="convo-btn" type="button" data-convo-jump hidden>Latest <svg viewBox="0 0 24 24"><use href="#i-arrow"/></svg></button>
          <?php endif; ?>
          <button class="convo-btn convo-toggle" type="button" data-convo-toggle aria-expanded="true" aria-controls="adminConvoBody">Hide</button>
        </div>
      </div>

      <div class="convo-body" id="adminConvoBody" data-convo-body>
        <?php if ($messages): ?>
          <div class="convo-thread" data-convo-thread tabindex="0" role="log" aria-label="Conversation messages">
            <ul class="msg-thread">
              <?php foreach ($messages as $message): ?>
                <?php
                $own = $message['author_role'] === 'admin';
                $roleLabel = $message['author_role'] === 'admin' ? 'Legal team' : ($message['author_role'] === 'client' ? 'Client' : 'System');
                ?>
                <li class="msg <?= $own ? 'msg-own' : 'msg-firm' ?>">
                  <div class="msg-meta">
                    <b><?= e($message['author_name'] ?: ($own ? 'Saliheen & Associates' : 'Client')) ?></b>
                    <span><?= e($roleLabel) ?> · <?= e(format_date($message['created_at'], 'd M Y, H:i')) ?></span>
                  </div>
                  <p><?= nl2br(e($message['body'])) ?></p>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <p class="sub">No messages yet.</p>
        <?php endif; ?>

        <form class="msg-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="message">
          <div class="field">
            <label for="adminMessage">Message the client</label>
            <textarea id="adminMessage" name="message" rows="3" maxlength="4000" required placeholder="Share an update or answer the client's question."></textarea>
          </div>
          <div class="form-actions"><button class="btn solid" type="submit">Send message</button></div>
        </form>
      </div>
    </section>

    <section class="card" id="documents">
      <div class="card-head">
        <div>
          <h2>Documents</h2>
          <p>Files shared by the client and the firm for this request.</p>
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
              <a class="link" href="<?= url('/admin/requests/' . $requestId . '/documents/' . (int) $document['id']) ?>">Download</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="sub">No documents have been shared yet.</p>
      <?php endif; ?>

      <form class="upload-form" method="post" action="<?= url('/admin/requests/' . $requestId) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload">
        <div class="field">
          <label for="adminDocuments">Share documents with the client</label>
          <input id="adminDocuments" name="documents[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.csv">
          <p class="field-hint">Up to 5 files, 10 MB each. PDF, Word, Excel, PNG, JPG, TXT or CSV.</p>
        </div>
        <div class="form-actions"><button class="btn ghost" type="submit">Upload documents</button></div>
      </form>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Request summary</h2><p>Reference, account and review state.</p></div></div>
      <dl class="profile-list request-facts">
        <div><dt>Reference</dt><dd><?= e(service_request_ref($requestId)) ?></dd></div>
        <div><dt>Service</dt><dd><?= e($request['service_name']) ?></dd></div>
        <div><dt>Package</dt><dd><?= e($request['package_name'] ?? 'Custom scope') ?></dd></div>
        <div><dt>Client</dt><dd><?= e($request['client_name']) ?><br><span class="meta"><?= e($request['company_name']) ?></span></dd></div>
        <div><dt>Status</dt><dd><span class="pill <?= e($statusTone) ?>"><?= e(request_status_label((string) $request['status'])) ?></span></dd></div>
        <div><dt>Submitted</dt><dd><?= e(format_date($request['created_at'], 'd M Y, H:i')) ?></dd></div>
        <?php if (!empty($request['reviewed_at'])): ?><div><dt>Reviewed</dt><dd><?= e(format_date($request['reviewed_at'], 'd M Y, H:i')) ?></dd></div><?php endif; ?>
        <?php if (!empty($request['info_requested_at'])): ?><div><dt>Info requested</dt><dd><?= e(format_date($request['info_requested_at'], 'd M Y, H:i')) ?></dd></div><?php endif; ?>
        <div><dt>Assigned to</dt><dd><?= e($request['assigned_staff'] ?: 'Not assigned') ?></dd></div>
        <?php if (!empty($request['activation_date'])): ?><div><dt>Started</dt><dd><?= e(format_date($request['activation_date'])) ?></dd></div><?php endif; ?>
        <div><dt>Workspace</dt><dd><?= e(service_status_label((string) ($request['assignment_status'] ?? 'inactive'))) ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Service workspace</h2><p>Progress tracked on the client assignment.</p></div></div>
      <?php $progress = (int) ($request['progress'] ?? 0); ?>
      <div class="progress-track" role="img" aria-label="<?= $progress ?> percent complete"><span style="width: <?= max(0, min(100, $progress)) ?>%"></span></div>
      <p class="field-hint" style="margin-top: 8px"><?= $progress ?>% complete<?= $assignmentActive ? ' · workspace active' : ' · workspace not yet active' ?>.</p>
      <a class="btn ghost" style="width: 100%; margin-top: 12px" href="<?= url('/admin/services') ?>#assignments">Manage assignments</a>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Shortcuts</h2><p>Related administrative records.</p></div></div>
      <ul class="feed">
        <li><b><a class="text-link" href="<?= url('/admin/clients') ?>#companies">Client directory</a></b><span>Company profile, account status and balances.</span></li>
        <li><b><a class="text-link" href="<?= url('/admin/catalogue?service=' . rawurlencode((string) $request['service_slug'])) ?>">Service content &amp; packages</a></b><span>Descriptions, pricing and FAQs for <?= e($request['service_name']) ?>.</span></li>
        <li><b><a class="text-link" href="<?= url('/admin/settings') ?>#payments">Payment collection settings</a></b><span>bKash and bank details shown to clients.</span></li>
      </ul>
    </section>
  </div>
</div>
