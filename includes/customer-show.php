<?php
$pageTitle = 'Detail pelanggan';
require __DIR__ . '/layout-top.php';
$labels = customer_fields();
$successMessage = take_flash('success');
?>
<section class="page-heading">
  <div><p class="eyebrow">DATA PELANGGAN</p><h1><?= e($customer['nama']) ?></h1><p class="muted">ID Pelanggan <strong><?= e($customer['id_pelanggan']) ?></strong> · dibuat <?= e($customer['created_at']) ?></p></div>
  <div class="page-actions"><a class="button button-quiet" href="/customers">← Daftar</a><?php if (can('customers.edit')): ?><a class="button button-primary" href="/customers/<?= (int) $customer['id'] ?>/edit">Edit data</a><?php endif; ?></div>
</section>
<?php if ($successMessage): ?><div class="alert alert-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
<section class="panel detail-panel">
  <div class="detail-grid">
  <?php foreach ($labels as $field => $label): ?>
    <div class="detail-item<?= $field === 'alamat' ? ' detail-wide' : '' ?>"><span><?= e($label) ?></span><strong><?= $customer[$field] === null || $customer[$field] === '' ? '—' : e($customer[$field]) ?></strong></div>
  <?php endforeach; ?>
    <div class="detail-item"><span>Dibuat</span><strong><?= e($customer['created_at']) ?></strong></div>
    <div class="detail-item"><span>Terakhir diperbarui</span><strong><?= e($customer['updated_at']) ?></strong></div>
  </div>
  <div class="form-actions">
    <?php if (can('customers.delete')): ?><form method="post" action="/customers/<?= (int) $customer['id'] ?>/delete" onsubmit="return confirm('Hapus pelanggan ini dari daftar aktif? Riwayat kegiatan tidak dihapus.');"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="button button-danger" type="submit">Hapus pelanggan</button></form><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
