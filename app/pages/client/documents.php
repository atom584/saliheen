<?php
declare(strict_types=1);

$sizeLabel = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
};
$matterCount = count(array_unique(array_map(static fn (array $d): int => (int) $d['request_id'], $documents)));
?>
<section class="page-head">
  <div>
    <p class="eyebrow">Records</p>
    <h1>Documents &amp; Reports</h1>
    <p class="sub">Every file exchanged on your company's matters: documents you upload, records shared by the firm and supporting material attached to requests.</p>
  </div>
</section>

<section class="stat-grid" aria-label="Library summary">
  <div class="stat">
    <div class="stat-top"><span class="stat-label">Total files</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-folder"/></svg></span></div>
    <strong><?= (int) $counts['total'] ?></strong>
    <small>in your company library</small>
  </div>
  <div class="stat">
    <div class="stat-top"><span class="stat-label">From the firm</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-shield"/></svg></span></div>
    <strong><?= (int) $counts['firm'] ?></strong>
    <small>shared by your legal team</small>
  </div>
  <div class="stat">
    <div class="stat-top"><span class="stat-label">Uploaded by you</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-upload"/></svg></span></div>
    <strong><?= (int) $counts['client'] ?></strong>
    <small>sent with your requests</small>
  </div>
  <div class="stat">
    <div class="stat-top"><span class="stat-label">Matters covered</span><span class="stat-icon"><svg viewBox="0 0 24 24"><use href="#i-briefcase"/></svg></span></div>
    <strong><?= $matterCount ?></strong>
    <small>requests with documents</small>
  </div>
</section>

<div class="grid-main">
  <section class="card">
    <div class="card-head">
      <div>
        <h2>Document library</h2>
        <p>Newest first. Each file belongs to the request it was exchanged on.</p>
      </div>
      <span class="pill info">Company scoped</span>
    </div>

    <?php if ($documents): ?>
      <div class="doc-filter" role="group" aria-label="Filter documents by source">
        <button type="button" class="is-active" data-doc-filter="all" aria-pressed="true">All files <span><?= (int) $counts['total'] ?></span></button>
        <button type="button" data-doc-filter="admin" aria-pressed="false">From the firm <span><?= (int) $counts['firm'] ?></span></button>
        <button type="button" data-doc-filter="client" aria-pressed="false">Uploaded by you <span><?= (int) $counts['client'] ?></span></button>
      </div>

      <ul class="doc-library">
        <?php foreach ($documents as $document): ?>
          <?php
          $fromFirm = $document['uploaded_by_role'] === 'admin';
          $ext = strtoupper((string) pathinfo((string) $document['original_name'], PATHINFO_EXTENSION));
          $ext = $ext !== '' ? $ext : 'FILE';
          $kind = match ($ext) {
              'PDF' => 'is-pdf',
              'DOC', 'DOCX' => 'is-doc',
              'XLS', 'XLSX', 'CSV' => 'is-sheet',
              'PNG', 'JPG', 'JPEG', 'WEBP' => 'is-img',
              default => 'is-txt',
          };
          $downloadUrl = url('/client/requests/' . (int) $document['request_id'] . '/documents/' . (int) $document['id']);
          ?>
          <li data-doc-row data-source="<?= $fromFirm ? 'admin' : 'client' ?>">
            <div class="doc-row">
              <span class="doc-ext <?= $kind ?>" aria-hidden="true"><?= e($ext) ?></span>
              <div class="meta">
                <b><?= e($document['original_name']) ?></b>
                <span><?= e($document['service_name']) ?> · <?= e(service_request_ref((int) $document['request_id'])) ?> · <?= e(format_date((string) $document['created_at'])) ?> · <?= e($sizeLabel((int) $document['size_bytes'])) ?></span>
              </div>
              <span class="pill <?= $fromFirm ? 'info' : 'neutral' ?>"><?= $fromFirm ? 'Firm' : 'You' ?></span>
              <a class="doc-dl" href="<?= e($downloadUrl) ?>" aria-label="Download <?= e($document['original_name']) ?>" title="Download">
                <svg viewBox="0 0 24 24"><use href="#i-download"/></svg>
              </a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="svc-empty">
        <h3>No documents yet</h3>
        <p>Upload supporting material to an existing request, or the firm's shared records will appear here.</p>
      </div>
    <?php endif; ?>
  </section>

  <div class="stack">
    <section class="card">
      <div class="card-head"><div><h2>Upload documents</h2><p>Attach files to one of your company's requests.</p></div></div>
      <?php if ($requests): ?>
        <form class="upload-form" method="post" action="<?= url('/client/documents') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="field">
            <label for="request_id">Attach to request</label>
            <select id="request_id" name="request_id" required>
              <?php foreach ($requests as $request): ?>
                <option value="<?= (int) $request['id'] ?>"><?= e(service_request_ref((int) $request['id'])) ?> · <?= e($request['service_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="documents">Files</label>
            <input id="documents" name="documents[]" type="file" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.csv" />
          </div>
          <p class="field-hint">PDF, Word, Excel, PNG, JPG, TXT or CSV. Up to 5 files per upload, 10 MB each.</p>
          <div class="form-actions">
            <button class="btn solid" type="submit">Upload documents</button>
          </div>
        </form>
      <?php else: ?>
        <p class="sub" style="font-size: 12px">Documents are attached to a request. <a class="text-link" href="<?= url('/client/requests/new') ?>">Submit a request</a> first.</p>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>How files are shared</h2><p>Who can see what in your library.</p></div></div>
      <ul class="feed">
        <li><b>Firm records</b><span>Files your legal team uploads to a matter appear here and in that service's Documents section.</span></li>
        <li><b>Your uploads</b><span>Documents you add are attached to the request you choose, so the full matter history stays together.</span></li>
        <li><b>Confidential</b><span>Every file is limited to your company's users and your firm.</span></li>
      </ul>
    </section>
  </div>
</div>
