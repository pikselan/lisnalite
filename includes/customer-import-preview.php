<?php
$pageTitle = 'Pratinjau import';
require __DIR__ . '/layout-top.php';
$counts = $batch['counts'];
$successMessage = take_flash('success');
$errorMessage = take_flash('error');
?>
<section class="page-heading">
  <div><p class="eyebrow">PRATINJAU CSV · BATCH #<?= (int) $batch['id'] ?></p><h1>Periksa sebelum menerapkan</h1><p class="muted"><?= e($batch['source_filename']) ?> · dibuat <?= e($batch['created_at']) ?> oleh <?= e($batch['created_by_name'] ? $batch['created_by_name'] : 'akun yang sudah dihapus') ?></p></div>
  <a class="button button-quiet" href="/customers/import">← Riwayat import</a>
</section>
<?php if ($successMessage): ?><div class="alert alert-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
<?php if ($errorMessage): ?><div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
<div class="summary-grid">
  <?php if ($batch['status'] === 'completed'): ?>
    <article class="summary-card"><span>Data baru</span><strong><?= number_format((int) $batch['rows_inserted'], 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Data diperbarui</span><strong><?= number_format((int) $batch['rows_updated'], 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Tidak berubah</span><strong><?= number_format(max(0, (int) $batch['rows_skipped'] - (int) $batch['rows_failed']), 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Baris dilewati/bermasalah</span><strong class="summary-danger"><?= number_format((int) $batch['rows_failed'], 0, ',', '.') ?></strong></article>
  <?php else: ?>
    <article class="summary-card"><span>Baris valid</span><strong><?= number_format($counts['valid'], 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Baris bermasalah</span><strong class="summary-danger"><?= number_format($counts['error'], 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Perkiraan update</span><strong><?= number_format($counts['matched'], 0, ',', '.') ?></strong></article>
    <article class="summary-card"><span>Perkiraan data baru</span><strong><?= number_format($counts['new'], 0, ',', '.') ?></strong></article>
  <?php endif; ?>
</div>
<?php if ($batch['status'] === 'preview'): ?>
  <div class="alert alert-info"><strong>Pastikan file ini benar.</strong> Kolom kosong pada file akan mengosongkan kolom yang sama pada versi pelanggan yang diperbarui. File tidak memiliki tanggal sumber, sehingga konfirmasi Anda menandakan data CSV ini adalah snapshot terbaru. Baris bermasalah dilewati.</div>
<?php elseif ($batch['status'] === 'completed'): ?>
  <div class="alert alert-success">Batch sudah diterapkan. Insert <?= number_format((int) $batch['rows_inserted'], 0, ',', '.') ?> · update <?= number_format((int) $batch['rows_updated'], 0, ',', '.') ?> · dilewati <?= number_format((int) $batch['rows_skipped'], 0, ',', '.') ?>.</div>
<?php else: ?>
  <div class="alert alert-error">Status batch: <?= e($batch['status']) ?>. Batch tidak bisa diterapkan dari keadaan ini.</div>
<?php endif; ?>
<section class="panel preview-panel">
  <div class="table-scroll"><table class="data-table"><thead><tr><th>Baris CSV</th><th>Status</th><th>ID Pelanggan</th><th>Nama</th><th>Tarif/daya</th><th>Nomor meter</th><th>Catatan</th></tr></thead><tbody>
  <?php foreach ($batch['sample_rows'] as $row): $data = json_decode($row['row_data_json'], true); ?>
    <tr><td><?= (int) $row['row_number'] ?></td><td><span class="status-pill status-<?= e($row['row_status']) ?>"><?= e(ucfirst($row['row_status'])) ?></span></td><td><?= e($row['id_pelanggan']) ?></td><td><?= e(is_array($data) && isset($data['nama']) ? $data['nama'] : '') ?></td><td><?= e(is_array($data) && isset($data['tarif_daya']) ? $data['tarif_daya'] : '') ?></td><td><?= e(is_array($data) && isset($data['nomor_meter']) ? $data['nomor_meter'] : '') ?></td><td class="field-error"><?= e($row['error_message']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (empty($batch['sample_rows'])): ?><tr><td colspan="7">Tidak ada baris yang dapat ditampilkan.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="preview-caption">Pratinjau menampilkan hingga 25 baris; baris bermasalah didahulukan. Seluruh hasil validasi tercatat dalam batch.</p>
  <?php if ($batch['status'] === 'preview'): ?>
  <form class="form-actions" method="post" action="/customers/import/<?= (int) $batch['id'] ?>/apply" onsubmit="return confirm('Terapkan semua baris valid dari file ini? Tindakan ini memperbarui daftar pelanggan.');">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><a class="button button-quiet" href="/customers/import">Batalkan</a><button class="button button-primary" type="submit" <?= $counts['valid'] < 1 ? 'disabled' : '' ?>>Terapkan <?= number_format($counts['valid'], 0, ',', '.') ?> baris valid</button>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
