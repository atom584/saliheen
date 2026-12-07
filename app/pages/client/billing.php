<?php
declare(strict_types=1);

$manualAvailable = $availability['bkash'] || $availability['bank'];
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Client portal</p>
    <h1>Subscription &amp; Billing</h1>
    <p class="sub">Your service packages, invoices issued to <?= e($user['company_name'] ?? 'your company') ?> and the payment advices you have submitted. The firm verifies every payment before an invoice is marked paid.</p>
  </div>
</section>

<section class="stat-grid" aria-label="Billing summary">
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Amount due</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span></div>
    <strong><?= e(money($summary['due_total'])) ?></strong>
    <small>open and awaiting invoices</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Open invoices</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-doc"/></svg></span></div>
    <strong><?= (int) $summary['outstanding'] ?></strong>
    <small>payment due or awaiting verification</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Awaiting verification</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-clock"/></svg></span></div>
    <strong><?= (int) $summary['pending_verification'] ?></strong>
    <small>submitted, not yet confirmed</small>
  </article>
  <article class="stat">
    <div class="stat-top"><span class="stat-label">Paid invoices</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-check"/></svg></span></div>
    <strong><?= (int) $summary['paid'] ?></strong>
    <small>verified by the firm</small>
  </article>
</section>

<div class="grid-main request-layout">
  <div class="stack">
    <section class="card">
      <div class="card-head">
        <div><h2>Subscriptions &amp; packages</h2><p>The service packages attached to your company's subscriptions.</p></div>
        <a class="link" href="<?= url('/client/services') ?>">My services</a>
      </div>
      <?php if ($subscriptions): ?>
        <ul class="list">
          <?php foreach ($subscriptions as $subscription): ?>
            <?php $subscriptionStatus = client_service_status($subscription); ?>
            <li>
              <span class="stat-icon" style="flex: none"><svg viewBox="0 0 24 24"><use href="#<?= e($subscription['icon'] ?: 'i-scale') ?>"/></svg></span>
              <span class="meta">
                <b><?= e($subscription['service_name']) ?></b>
                <span>
                  <?= e($subscription['package_name'] ?? 'Custom scope') ?>
                  <?php if (!empty($subscription['price'])): ?> · <?= e(money((string) $subscription['price'])) ?><?php endif; ?>
                  <?php if (!empty($subscription['billing_cycle'])): ?> · <?= e(ucfirst(str_replace('_', ' ', (string) $subscription['billing_cycle']))) ?><?php endif; ?>
                </span>
              </span>
              <span class="pill <?= e(service_status_tone($subscriptionStatus)) ?>"><?= e(service_status_label($subscriptionStatus)) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">No service subscriptions yet. Package fees appear here once a service is requested.</p>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Payment verification</h2><p>Why invoices stay open briefly.</p></div></div>
      <ul class="feed">
        <li><b>Submit payment advice</b><span>Enter the bKash TrxID or bank transfer reference on the invoice.</span></li>
        <li><b>Firm verification</b><span>The firm matches the payment to the invoice amount before marking it paid.</span></li>
        <li><b>Online checkout</b><span>SSLCommerz payments are validated with the gateway before the invoice is marked paid.</span></li>
      </ul>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Payment methods</h2><p>How the firm collects fees.</p></div></div>
      <ul class="list">
        <li>
          <span class="stat-icon" style="flex: none"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span>
          <span class="meta"><b>bKash (personal)</b><span><?= $bkashNumber !== '' ? e($bkashNumber) : 'Not published yet' ?></span></span>
        </li>
        <li>
          <span class="stat-icon" style="flex: none"><svg viewBox="0 0 24 24"><use href="#i-bank"/></svg></span>
          <span class="meta"><b>Bank transfer</b><span><?= $bankDetails !== '' ? e(mb_substr($bankDetails, 0, 90)) : 'Not published yet' ?></span></span>
        </li>
        <li>
          <span class="stat-icon" style="flex: none"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
          <span class="meta"><b>SSLCommerz</b><span><?= $availability['sslcommerz'] ? 'Online checkout available on open invoices' : 'Not configured for this deployment' ?></span></span>
        </li>
      </ul>
      <?php if ($bankDetails !== ''): ?>
        <div class="pay-instructions" style="margin-top: 12px"><p><strong>Bank details</strong><br><?= nl2br(e($bankDetails)) ?></p></div>
      <?php endif; ?>
      <?php if ($instructions !== ''): ?>
        <div class="pay-instructions"><p><?= nl2br(e($instructions)) ?></p></div>
      <?php endif; ?>
      <?php if (!$manualAvailable && !$availability['sslcommerz']): ?>
        <p class="pay-unavailable">No payment collection details have been published yet. Contact <a class="text-link" href="mailto:info@nsaliheen.com">info@nsaliheen.com</a>.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="stack">
  <section class="card">
    <div class="card-head">
      <div><h2>Invoices</h2><p>Package fees, consultation fees, advances and custom quotations.</p></div>
    </div>
    <?php if ($invoices): ?>
      <div class="table-wrap">
        <table class="t t-stack t-billing t-invoices">
          <thead>
            <tr><th>Invoice</th><th>Description</th><th>Issued</th><th>Due</th><th>Amount</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($invoices as $invoice): ?>
              <tr>
                <td data-label="Invoice"><b><?= e(invoice_reference((int) $invoice['id'])) ?></b></td>
                <td data-label="Description">
                  <?= e($invoice['description']) ?>
                  <span class="meta"><?php if (!empty($invoice['package_name'])): ?>Package: <?= e($invoice['package_name']) ?> · <?php endif; ?><?= e($invoice['service_name'] ?? 'Service fee') ?> · <?= e(ucfirst(str_replace('_', ' ', (string) $invoice['kind']))) ?></span>
                </td>
                <td data-label="Issued"><?= e(format_date($invoice['issued_at'])) ?></td>
                <td data-label="Due"><?= e(format_date($invoice['due_date'] ?? null)) ?></td>
                <td data-label="Amount"><b><?= e(money($invoice['amount'], (string) $invoice['currency'])) ?></b></td>
                <td data-label="Status"><span class="pill <?= e(invoice_status_tone((string) $invoice['status'])) ?>"><?= e(invoice_status_label((string) $invoice['status'])) ?></span></td>
                <td data-label="">
                  <?php if (!empty($invoice['request_id'])): ?>
                    <a class="link" href="<?= url('/client/requests/' . (int) $invoice['request_id'] . '#invoices') ?>">Pay / view &rarr;</a>
                  <?php else: ?>
                    <span class="meta">See request thread</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="sub">No invoices have been issued yet. Fees are billed against an approved service request.</p>
    <?php endif; ?>
  </section>

  <section class="card" id="transactions">
    <div class="card-head">
      <div>
        <h2>Transaction history</h2>
        <p>Every payment advice recorded for your company.</p>
        <p class="meta">Verified <?= e(money($txTotals['verified_amount'])) ?> · Awaiting verification <?= e(money($txTotals['awaiting_amount'])) ?></p>
      </div>
      <span class="pill info"><?= (int) $txPaginator->total() ?></span>
    </div>

    <form class="filter-bar filter-client-tx" method="get" action="<?= url('/client/billing') ?>#transactions">
      <div class="field">
        <label for="txStatus">Status</label>
        <select id="txStatus" name="tx_status">
          <option value="">All statuses</option>
          <?php foreach (['submitted' => 'Awaiting verification', 'verified' => 'Verified', 'rejected' => 'Rejected', 'failed' => 'Failed'] as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $txFilters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="txQ">Invoice or reference</label>
        <input id="txQ" name="tx_q" type="search" value="<?= e($txFilters['q']) ?>" placeholder="Invoice ID, description or TrxID">
      </div>
      <div class="field filter-actions" style="display: flex; gap: 6px">
        <button class="btn solid" type="submit">Filter</button>
        <a class="btn ghost" href="<?= url('/client/billing') ?>#transactions">Reset</a>
      </div>
    </form>

    <?php if ($transactions): ?>
      <div class="table-wrap">
        <table class="t t-stack t-billing t-transactions">
          <thead>
            <tr><th>Date</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($transactions as $payment): ?>
              <tr>
                <td data-label="Date"><?= e(format_date($payment['created_at'])) ?><span class="meta"><?= e(format_date($payment['created_at'], 'H:i')) ?></span></td>
                <td data-label="Invoice"><b><?= e(invoice_reference((int) $payment['invoice_id'])) ?></b><span class="meta"><?= e($payment['service_name'] ?: $payment['invoice_description']) ?></span></td>
                <td data-label="Method"><?= e(payment_method_label((string) $payment['method'])) ?></td>
                <td data-label="Reference"><?= e($payment['payer_reference'] ?: ($payment['transaction_ref'] ?: ($payment['gateway_tran_id'] ?: '—'))) ?></td>
                <td data-label="Amount"><b><?= e(money($payment['amount'], (string) $payment['currency'])) ?></b></td>
                <td data-label="Status"><span class="pill <?= e(payment_status_tone((string) $payment['status'])) ?>"><?= e(payment_status_label((string) $payment['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="sub"><?= $txTotals['total'] === 0 ? 'No payments have been submitted yet.' : 'No transactions match these filters.' ?></p>
    <?php endif; ?>
    <?php App\Core\View::partial('pager', ['paginator' => $txPaginator, 'label' => 'Transaction pages']); ?>
  </section>
</div>

<p class="note">Only payments verified by the firm or validated by SSLCommerz mark an invoice paid. Payment advice alone does not.</p>
