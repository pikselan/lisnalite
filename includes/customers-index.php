<?php
$pageTitle = 'Data pelanggan';
require __DIR__ . '/layout-top.php';
$successMessage = take_flash('success');
$errorMessage = take_flash('error');
$totalPages = max(1, (int) ceil($listing['total'] / $listing['per_page']));
?>
<section class="page-heading">
  <div><p class="eyebrow">DATA MASTER</p><h1>Data pelanggan</h1><p class="muted">Cari dan kelola daftar pelanggan. Baris terbaru ditampilkan lebih dahulu.</p></div>
  <div class="page-actions">
    <?php if (can('customers.import')): ?><a class="button button-quiet" href="/customers/import">Import CSV</a><?php endif; ?>
    <?php if (can('customers.create')): ?><a class="button button-primary" href="/customers/create">＋ Pelanggan baru</a><?php endif; ?>
  </div>
</section>
<?php if ($successMessage): ?><div class="alert alert-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
<?php if ($errorMessage): ?><div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
<section class="panel customer-list-panel">
  <form class="search-form" method="get" action="/customers">
    <label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari ID Pel, nama, atau nomor meter"></label>
    <button class="button button-primary" type="submit">Cari</button>
    <?php if ($search !== ''): ?><a class="button button-quiet" href="/customers">Reset</a><?php endif; ?>
  </form>
  <div class="table-meta"><span><strong><?= number_format($listing['total'], 0, ',', '.') ?></strong> data pelanggan</span><span>Diurutkan: terbaru dibuat</span></div>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>ID Pelanggan</th><th>Nama</th><th>Alamat</th><th>Tarif / daya</th><th>Nomor meter</th><th>Diperbarui</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($listing['rows'])): ?>
        <tr><td colspan="7"><div class="table-empty"><strong>Belum ada pelanggan</strong><span>Ubah kata pencarian atau tambahkan data baru.</span></div></td></tr>
      <?php else: foreach ($listing['rows'] as $customer): ?>
        <tr>
          <td><a class="id-link" href="/customers/<?= (int) $customer['id'] ?>"><?= e($customer['id_pelanggan']) ?></a><?php if ((int) $customer['idpel_versions'] > 1): ?><span class="duplicate-pill" title="Tersimpan <?= (int) $customer['idpel_versions'] ?> versi"><?= (int) $customer['idpel_versions'] ?> versi</span><?php endif; ?></td>
          <td><strong><?= e($customer['nama']) ?></strong></td>
          <td class="cell-muted"> <?= e($customer['alamat']) ?></td>
          <td><?= e($customer['tarif_daya']) ?></td>
          <td><?= e($customer['nomor_meter']) ?></td>
          <td class="cell-muted"><?= e($customer['updated_at']) ?></td>
          <td><a class="table-action" href="/customers/<?= (int) $customer['id'] ?>">Lihat →</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="pagination-row">
    <span>Halaman <?= (int) $listing['page'] ?> dari <?= (int) $totalPages ?></span>
    <div class="pagination-controls">
      <?php if ($listing['page'] > 1): ?><a class="button button-quiet button-small" href="/customers?<?= e(http_build_query(array('q' => $search, 'page' => $listing['page'] - 1))) ?>">← Sebelumnya</a><?php endif; ?>
      <?php if ($listing['page'] < $totalPages): ?><a class="button button-quiet button-small" href="/customers?<?= e(http_build_query(array('q' => $search, 'page' => $listing['page'] + 1))) ?>">Berikutnya →</a><?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
