<?php
declare(strict_types=1);

$outstanding = max(0.0, (float) $summary['invoiced'] - (float) $summary['collected']);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Commercial</p>
    <h1>Billing &amp; Payments</h1>
    <p class="sub">Invoices raised against service requests, client payment advice and firm verification.</p>
  </div>
  <div class="head-actions">
    <a class="btn ghost" href="<?= url('/admin/services') ?>#service-requests"><svg viewBox="0 0 24 24"><use href="#i-scale"/></svg>Service requests</a>
    <a class="btn ghost" href="<?= url('/admin/settings') ?>#payments">Payment settings</a>
  </div>
</section>

<section class="stat-grid" aria-label="Billing statistics">
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Invoiced</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-doc"/></svg></span></div>
    <strong><?= e(money($summary['invoiced'])) ?></strong>
    <small>excluding void invoices</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Collected</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg></span></div>
    <strong><?= e(money($summary['collected'])) ?></strong>
    <small>verified payments</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Outstanding</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span></div>
    <strong><?= e(money($outstanding)) ?></strong>
    <small>issued or awaiting verification</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Awaiting verification</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= count($pending) ?></strong>
    <small><?= (int) $summary['awaiting'] ?> invoice<?= (int) $summary['awaiting'] === 1 ? '' : 's' ?> on hold</small>
  </article>
</section>

<section class="card" id="pending" aria-labelledby="pendingHeading">
  <div class="card-head">
    <div>
      <h2 id="pendingHeading">Payments awaiting verification</h2>
      <p>Client bKash and bank transfer advice. Verify only after the funds are confirmed in the firm's account.</p>
    </div>
    <span class="pill <?= $pending !== [] ? 'med' : 'ok' ?>"><?= count($pending) ?></span>
  </div>

  <?php if ($pending): ?>
    <div class="table-wrap">
      <table class="admin-table t-stack">
        <thead>
          <tr><th>Submitted</th><th>Client</th><th>Invoice</th><th>Method &amp; reference</th><th>Amount</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($pending as $payment): ?>
            <tr>
              <td data-label="Submitted"><?= e(format_date($payment['created_at'], 'd M Y, H:i')) ?></td>
              <td data-label="Client">
                <b><?= e($payment['submitted_by'] ?: 'Client') ?></b>
                <span class="meta"><?= e($payment['company_name']) ?></span>
              </td>
              <td data-label="Invoice">
                <b><?= e(invoice_reference((int) $payment['invoice_id'])) ?></b>
                <span class="meta"><?= e($payment['invoice_description']) ?></span>
              </td>
              <td data-label="Method">
                <b><?= e(payment_method_label((string) $payment['method'])) ?></b>
                <span class="meta"><?= e($payment['payer_reference'] ?: ($payment['transaction_ref'] ?: '—')) ?></span>
                <?php if (!empty($payment['note'])): ?><span class="meta"><?= e($payment['note']) ?></span><?php endif; ?>
              </td>
              <td data-label="Amount"><b><?= e(money($payment['amount'], (string) $payment['currency'])) ?></b></td>
              <td data-label="">
                <form method="post" action="<?= url('/admin/billing') ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="verify-payment">
                  <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                  <button class="btn approve" type="submit">Verify</button>
                </form>
                <details class="req-actions">
                  <summary>Reject</summary>
                  <form class="admin-request-form" method="post" action="<?= url('/admin/billing') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject-payment">
                    <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                    <div class="field">
                      <label for="reason-<?= (int) $payment['id'] ?>">Reason shared with the client</label>
                      <input id="reason-<?= (int) $payment['id'] ?>" name="reason" type="text" maxlength="500" placeholder="e.g. reference not found in the statement">
                    </div>
                    <div class="form-actions">
                      <button class="btn reject" type="submit">Reject payment</button>
                    </div>
                  </form>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="admin-note">No payment advice is awaiting verification.</p>
  <?php endif; ?>
</section>

<section class="card" id="invoices" aria-labelledby="invoicesHeading">
  <div class="card-head">
    <div>
      <h2 id="invoicesHeading">Invoices</h2>
      <p>Filter by status, client or description. Invoices are issued from a service request.</p>
    </div>
    <span class="pill info"><?= (int) $paginator->total() ?></span>
  </div>

  <form class="filter-bar filter-invoices" method="get" action="<?= url('/admin/billing') ?>">
    <div class="field">
      <label for="filterQ">Client or description</label>
      <input id="filterQ" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Company, description or invoice ID">
    </div>
    <div class="field">
      <label for="filterStatus">Status</label>
      <select id="filterStatus" name="status">
        <option value="">All statuses</option>
        <?php foreach (['draft' => 'Draft', 'sent' => 'Payment due', 'awaiting_verification' => 'Awaiting verification', 'paid' => 'Paid', 'void' => 'Void'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field filter-actions" style="display: flex; gap: 6px">
      <button class="btn solid" type="submit">Filter</button>
      <a class="btn ghost" href="<?= url('/admin/billing') ?>">Reset</a>
    </div>
  </form>

  <?php if ($invoices): ?>
    <div class="table-wrap">
      <table class="admin-table t-stack">
        <thead>
          <tr><th>Invoice</th><th>Client</th><th>Description</th><th>Amount</th><th>Status</th><th>Issued / due</th><th>Pending</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($invoices as $invoice): ?>
            <tr>
              <td data-label="Invoice"><b><?= e(invoice_reference((int) $invoice['id'])) ?></b><span class="meta"><?= e(ucfirst(str_replace('_', ' ', (string) $invoice['kind']))) ?></span></td>
              <td data-label="Client"><b><?= e($invoice['company_name']) ?></b><span class="meta"><?= e($invoice['service_name'] ?? '') ?></span></td>
              <td data-label="Description"><?= e($invoice['description']) ?><?php if (!empty($invoice['package_name'])): ?><span class="meta">Package: <?= e($invoice['package_name']) ?><?= !empty($invoice['package_service_name']) ? ' · ' . e($invoice['package_service_name']) : '' ?></span><?php endif; ?></td>
              <td data-label="Amount"><b><?= e(money($invoice['amount'], (string) $invoice['currency'])) ?></b></td>
              <td data-label="Status"><span class="pill <?= e(invoice_status_tone((string) $invoice['status'])) ?>"><?= e(invoice_status_label((string) $invoice['status'])) ?></span></td>
              <td data-label="Issued"><?= e(format_date($invoice['issued_at'])) ?><span class="meta"><?= !empty($invoice['due_date']) ? 'Due ' . e(format_date($invoice['due_date'])) : 'No due date' ?></span></td>
              <td data-label="Pending"><?= (int) $invoice['pending_payments'] > 0 ? '<span class="pill med">' . (int) $invoice['pending_payments'] . '</span>' : '—' ?></td>
              <td data-label="">
                <?php if (!empty($invoice['request_id'])): ?>
                  <a class="link" href="<?= url('/admin/requests/' . (int) $invoice['request_id']) ?>#billing">Open request</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="admin-note">No invoices match these filters. Issue invoices from a service request.</p>
  <?php endif; ?>
  <?php App\Core\View::partial('pager', ['paginator' => $paginator, 'label' => 'Invoice pages']); ?>
</section>

<section class="card" id="history" aria-labelledby="historyHeading">
  <div class="card-head">
    <div>
      <h2 id="historyHeading">Transaction history</h2>
      <p>Every payment advice, gateway payment and receipt recorded across all clients. Filter by status, method or reference.</p>
      <p class="meta">Verified <?= e(money($txTotals['verified_amount'])) ?> · Awaiting verification <?= e(money($txTotals['awaiting_amount'])) ?><?php if ($txTotals['failed_amount'] > 0): ?> · Rejected or failed <?= e(money($txTotals['failed_amount'])) ?><?php endif; ?></p>
    </div>
    <span class="pill info"><?= (int) $txPaginator->total() ?></span>
  </div>

  <form class="filter-bar filter-transactions" method="get" action="<?= url('/admin/billing') ?>#history">
    <div class="field">
      <label for="txQ">Client, invoice or reference</label>
      <input id="txQ" name="tx_q" type="search" value="<?= e($txFilters['q']) ?>" placeholder="Company, description, TrxID">
    </div>
    <div class="field">
      <label for="txStatus">Status</label>
      <select id="txStatus" name="tx_status">
        <option value="">All statuses</option>
        <?php foreach (['initiated' => 'Initiated', 'submitted' => 'Awaiting verification', 'verified' => 'Verified', 'rejected' => 'Rejected', 'failed' => 'Failed'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $txFilters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="txMethod">Method</label>
      <select id="txMethod" name="tx_method">
        <option value="">All methods</option>
        <?php foreach (['bkash' => 'bKash', 'bank' => 'Bank transfer', 'sslcommerz' => 'SSLCommerz'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $txFilters['method'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field filter-actions" style="display: flex; gap: 6px">
      <button class="btn solid" type="submit">Filter</button>
      <a class="btn ghost" href="<?= url('/admin/billing') ?>#history">Reset</a>
    </div>
  </form>

  <?php if ($transactions): ?>
    <div class="table-wrap">
      <table class="admin-table t-stack">
        <thead><tr><th>Date</th><th>Client</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($transactions as $payment): ?>
            <tr>
              <td data-label="Date"><?= e(format_date($payment['created_at'], 'd M Y')) ?><span class="meta"><?= e(format_date($payment['created_at'], 'H:i')) ?></span></td>
              <td data-label="Client"><b><?= e($payment['company_name']) ?></b><span class="meta"><?= e($payment['submitted_by'] ?: 'Client') ?></span></td>
              <td data-label="Invoice"><b><?= e(invoice_reference((int) $payment['invoice_id'])) ?></b><span class="meta"><?= e($payment['service_name'] ?: $payment['invoice_description']) ?></span></td>
              <td data-label="Method"><?= e(payment_method_label((string) $payment['method'])) ?></td>
              <td data-label="Reference"><?= e($payment['payer_reference'] ?: ($payment['transaction_ref'] ?: ($payment['gateway_tran_id'] ?: '—'))) ?><?php if (!empty($payment['note'])): ?><span class="meta"><?= e($payment['note']) ?></span><?php endif; ?></td>
              <td data-label="Amount"><b><?= e(money($payment['amount'], (string) $payment['currency'])) ?></b></td>
              <td data-label="Status"><span class="pill <?= e(payment_status_tone((string) $payment['status'])) ?>"><?= e(payment_status_label((string) $payment['status'])) ?></span></td>
              <td data-label="">
                <?php if (!empty($payment['request_id'])): ?>
                  <a class="link" href="<?= url('/admin/requests/' . (int) $payment['request_id']) ?>#billing">Open request</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="admin-note">No transactions match these filters.<?= $txTotals['total'] === 0 ? ' No payments have been recorded yet.' : '' ?></p>
  <?php endif; ?>
  <?php App\Core\View::partial('pager', ['paginator' => $txPaginator, 'label' => 'Transaction pages']); ?>
</section>

<div class="grid-main" style="margin-top: 16px">
  <section class="card">
    <div class="card-head"><div><h2>Collection channels</h2><p>How clients can pay the firm.</p></div></div>
    <ul class="feed">
      <li><b>bKash (personal)</b><span><?= $availability['bkash'] ? e($bkashNumber) : 'Not configured — clients see "contact the firm" until saved' ?></span></li>
      <li><b>Bank transfer</b><span><?= $availability['bank'] ? nl2br(e($bankDetails)) : 'Not configured' ?></span></li>
      <li><b>SSLCommerz checkout</b><span><?= $availability['sslcommerz'] ? 'Configured — online payment buttons are shown' : 'Not configured for this deployment' ?></span></li>
      <?php if ($instructions !== ''): ?><li><b>Instructions</b><span><?= nl2br(e($instructions)) ?></span></li><?php endif; ?>
    </ul>
  </section>
  <section class="admin-panel">
    <h2 class="panel-title">Verification rules</h2>
    <p class="admin-note"><strong>Manual payments:</strong> a client's bKash or bank advice moves the invoice to awaiting verification. Confirm the funds before verifying; the invoice is then marked paid and the client is emailed.</p>
    <p class="admin-note" style="margin-top: 8px"><strong>Receipts:</strong> when money arrives without a client advice, record the receipt from the request page — it is verified immediately.</p>
    <p class="admin-note" style="margin-top: 8px"><strong>Online payments:</strong> SSLCommerz callbacks validate the transaction before an invoice is marked paid.</p>
  </section>
</div>
