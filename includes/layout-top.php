<!doctype html>
<html lang="id" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <title><?= e(isset($pageTitle) ? $pageTitle . ' · ' : '') ?>AMR dan Assesment Lisna</title>
  <link rel="icon" href="/assets/logo.png" type="image/png">
  <link rel="stylesheet" href="/assets/app.css">
  <script>
    (function(){var saved=localStorage.getItem('lisna-theme')||'dark';document.documentElement.setAttribute('data-theme',saved);})();
  </script>
</head>
<body>
<div class="app-shell">
  <header class="topbar">
    <a class="brand" href="/" aria-label="AMR dan Assesment Lisna">
      <img src="/assets/logo.png" alt="Logo Lisna">
      <span><strong>AMR &amp; Assesment</strong><small>Lisna · Operasional Lapangan</small></span>
    </a>
    <div class="top-actions">
      <?php if (!empty($user) && can('customers.view')): ?><a class="top-link" href="/customers">Pelanggan</a><?php endif; ?>
      <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema">☼ <span>Mode terang</span></button>
      <?php if (!empty($user)): ?>
        <span class="user-chip"><span class="avatar-dot"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span><span><?= e($user['name']) ?><small><?= e(ucfirst($user['role'])) ?></small></span></span>
        <form action="/logout" method="post" class="logout-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="button button-quiet" type="submit">Keluar</button></form>
      <?php endif; ?>
    </div>
  </header>
  <main class="main-content">
