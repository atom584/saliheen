<?php
declare(strict_types=1);
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Support</p>
    <h1>Messages &amp; Support</h1>
    <p class="sub">Conversations with your legal team are kept on each service request, so the thread, documents and invoices stay together.</p>
  </div>
  <div class="head-actions">
    <a class="btn gold" href="<?= url('/client/requests/new') ?>"><svg viewBox="0 0 24 24"><use href="#i-plus"/></svg>New request</a>
  </div>
</section>

<div class="grid-main">
  <section class="card">
    <div class="card-head">
      <div><h2>Conversations</h2><p>The latest message on each of your company's request threads.</p></div>
      <span class="pill info"><?= count($threads) ?> thread<?= count($threads) === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($threads): ?>
      <ul class="msg-threads">
        <?php foreach ($threads as $thread): ?>
          <?php
          $excerpt = trim((string) $thread['body']);
          if (mb_strlen($excerpt) > 140) {
              $excerpt = mb_substr($excerpt, 0, 137) . '…';
          }
          $fromFirm = $thread['author_role'] === 'admin';
          ?>
          <li>
            <a class="msg-thread" href="<?= url('/client/requests/' . (int) $thread['request_id'] . '#conversation') ?>">
              <span class="doc-icon"><svg viewBox="0 0 24 24"><use href="#i-msg"/></svg></span>
              <span class="meta">
                <b><?= e($thread['service_name']) ?> · <?= e(service_request_ref((int) $thread['request_id'])) ?></b>
                <span><?= $fromFirm ? 'Firm' : 'You' ?><?= $fromFirm && $thread['author_name'] ? ' (' . e($thread['author_name']) . ')' : '' ?> · <?= e($excerpt) ?></span>
                <span class="meta-sub"><?= e(format_date((string) $thread['created_at'], 'd M Y, H:i')) ?> · <?= (int) $thread['message_count'] ?> message<?= (int) $thread['message_count'] === 1 ? '' : 's' ?></span>
              </span>
              <span class="pill <?= e(match ($thread['request_status']) {
                  'approved' => 'ok',
                  'rejected' => 'high',
                  'cancelled' => 'neutral',
                  'under_review' => 'info',
                  default => 'med',
              }) ?>"><?= e(request_status_label((string) $thread['request_status'])) ?></span>
              <svg class="ov-arrow" viewBox="0 0 24 24"><use href="#i-arrow"/></svg>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="svc-empty">
        <h3>No conversations yet</h3>
        <p>When the firm responds to a request, the thread appears here. You can also open a request and send a message.</p>
        <a class="btn gold" href="<?= url('/client/requests/new') ?>">Request a Service</a>
      </div>
    <?php endif; ?>
  </section>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Open threads</h2><p>Requests where you can still send a message.</p></div></div>
      <?php if ($openRequests): ?>
        <ul class="list">
          <?php foreach ($openRequests as $request): ?>
            <?php $thread = $threadByRequest[(int) $request['id']] ?? null; ?>
            <li>
              <span class="meta">
                <b><?= e($request['service_name']) ?></b>
                <span><?= e(service_request_ref((int) $request['id'])) ?> · <?= $thread ? 'last reply ' . e(format_date((string) $thread['created_at'])) : 'no messages yet' ?></span>
              </span>
              <a class="link" href="<?= url('/client/requests/' . (int) $request['id'] . '#conversation') ?>"><?= $thread ? 'Reply' : 'Start' ?> &rarr;</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">There are no open requests. Closed or declined requests keep their history but no longer accept replies.</p>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Direct support</h2><p>For urgent or account-level questions.</p></div></div>
      <ul class="feed">
        <li><b>Email the firm</b><span><a class="text-link" href="mailto:info@nsaliheen.com">info@nsaliheen.com</a> — include your company name and request reference.</span></li>
        <li><b>Service-related questions</b><span>Open the request thread so the team sees your full matter history.</span></li>
        <li><b>Response times</b><span>Messages are answered during the firm's business hours.</span></li>
      </ul>
    </section>
  </div>
</div>
