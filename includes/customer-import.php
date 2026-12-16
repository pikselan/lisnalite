<?php
$pageTitle = 'Import pelanggan';
require __DIR__ . '/layout-top.php';
$successMessage = take_flash('success');
$errorMessage = take_flash('error');
?>
<section class="page-heading">
  <div><p class="eyebrow">PEMUTAKHIRAN DATA</p><h1>Import pelanggan</h1><p class="muted">Unggah CSV UTF-8, tinjau hasil validasi, lalu konfirmasi penerapan.</p></div>
  <a class="button button-quiet" href="/customers">← Daftar pelanggan</a>
</section>
<?php if ($successMessage): ?><div class="alert alert-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
<?php if ($errorMessage): ?><div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
<section class="panel import-upload-panel">
  <div class="import-instructions"><div class="module-icon icon-cyan">⇧</div><div><h2>Unggah file pelanggan</h2><p>Header didukung seperti <code>ID PELANGGAN, NAME, ADDRESS</code> maupun <code>ID Pel, Nama Pelanggan, Alamat</code>. Pemisah koma dan titik koma dideteksi otomatis.</p></div></div>
  <form method="post" action="/customers/import" enctype="multipart/form-data" class="upload-form">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label class="file-picker"><span>Pilih CSV UTF-8 (maks. 20 MB)</span><input type="file" name="customer_csv" accept=".csv,text/csv" required></label>
    <button class="button button-primary" type="submit">Validasi &amp; pratinjau</button>
  </form>
  <p class="import-warning"><strong>Perhatian:</strong> setelah konfirmasi, baris valid akan memperbarui versi pelanggan terkini dengan ID Pel sama, atau menambah pelanggan baru. ID berulang dalam satu file ditandai untuk pemeriksaan dan tidak diterapkan. Tidak ada penghapusan otomatis.</p>
</section>
<section class="section-heading import-history-heading"><div><p class="eyebrow">AUDIT IMPOR</p><h2>Impor terbaru</h2></div><span class="muted small">Maks. 12 batch terakhir</span></section>
<section class="panel">
  <div class="table-scroll"><table class="data-table"><thead><tr><th>Batch</th><th>File</th><th>Status</th><th>Total</th><th>Dibuat</th><th></th></tr></thead><tbody>
  <?php if (empty($history)): ?><tr><td colspan="6"><div class="table-empty"><strong>Belum ada impor</strong><span>Riwayat validasi dan penerapan akan tercatat di sini.</span></div></td></tr>
  <?php else: foreach ($history as $item): ?>
    <tr><td>#<?= (int) $item['id'] ?></td><td><strong><?= e($item['source_filename']) ?></strong><small class="table-subline">SHA-256 <?= e(substr($item['file_sha256'], 0, 12)) ?>…</small></td><td><span class="status-pill status-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></td><td><?= number_format((int) $item['rows_total'], 0, ',', '.') ?></td><td class="cell-muted"><?= e($item['created_at']) ?></td><td><a class="table-action" href="/customers/import/<?= (int) $item['id'] ?>">Detail →</a></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
