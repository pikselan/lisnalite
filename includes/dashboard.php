<?php $pageTitle = 'Ringkasan'; require __DIR__ . '/layout-top.php'; ?>
<section class="welcome-row">
  <div><p class="eyebrow">RUANG KERJA</p><h1>Halo, <?= e($user['name']) ?></h1><p class="muted">Ringkasan sistem pencatatan kegiatan lapangan.</p></div>
  <div class="date-badge"><span class="status-light"></span> Sistem siap digunakan</div>
</section>
<section class="notice-card">
  <div class="notice-icon">✦</div>
  <div><strong>Fondasi aplikasi telah aktif</strong><p>Login dan hak akses dasar sudah tersedia. Modul pelanggan, form kegiatan, impor, laporan, dan API akan ditambahkan bertahap sesuai rencana batch.</p></div>
</section>
<section class="section-heading"><div><p class="eyebrow">MODUL APLIKASI</p><h2>Menu kerja</h2></div><span class="muted small">Fitur diluncurkan bertahap</span></section>
<div class="module-grid">
  <article class="module-card <?= can('customers.view') ? '' : 'module-disabled' ?>"><div class="module-icon icon-blue">⌕</div><div class="module-content"><span class="module-tag">DATA MASTER</span><h3>Data pelanggan</h3><p>Daftar, pencarian ID Pel terbaru, serta pemutakhiran data pelanggan.</p></div><span class="module-arrow">→</span></article>
  <article class="module-card <?= can('activities.view') ? '' : 'module-disabled' ?>"><div class="module-icon icon-cyan">⌁</div><div class="module-content"><span class="module-tag">LAPANGAN</span><h3>Kegiatan</h3><p>Catat pemeriksaan AMR dan Assesment lengkap dengan pengukuran dan foto.</p></div><span class="module-arrow">→</span></article>
  <article class="module-card <?= can('activities.export') ? '' : 'module-disabled' ?>"><div class="module-icon icon-violet">▤</div><div class="module-content"><span class="module-tag">PELAPORAN</span><h3>Laporan &amp; ekspor</h3><p>Pantau hasil kunjungan dan ekspor rekap XLSX berdasarkan tanggal.</p></div><span class="module-arrow">→</span></article>
  <article class="module-card <?= can('users.manage_limited') || can('users.create_petugas') ? '' : 'module-disabled' ?>"><div class="module-icon icon-orange">♙</div><div class="module-content"><span class="module-tag">PENGATURAN</span><h3>Pengguna</h3><p>Kelola akun sesuai peran dan kewenangan pengguna.</p></div><span class="module-arrow">→</span></article>
</div>
<section class="bottom-note"><span class="bottom-note-dot"></span><span>Data list nantinya diurutkan dari waktu dibuat terbaru ke terlama. Role aktif: <strong><?= e($user['role']) ?></strong>.</span></section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
