<?php $pageTitle = 'Masuk'; require __DIR__ . '/layout-top.php'; ?>
<section class="login-wrap">
  <div class="login-brand-mark"><img src="/assets/logo.png" alt="Logo Lisna"></div>
  <div class="login-panel">
    <p class="eyebrow">PORTAL INTERNAL</p>
    <h1>Selamat datang</h1>
    <p class="muted">Masuk untuk mengelola data pelanggan dan kegiatan lapangan.</p>
    <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/login" class="form-stack" autocomplete="on">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <label for="email">Email instansi</label>
      <input id="email" name="email" type="email" autocomplete="username" required maxlength="190" autofocus>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="button button-primary button-wide" type="submit">Masuk ke aplikasi <span aria-hidden="true">→</span></button>
    </form>
    <p class="login-note">Akses hanya untuk akun pengguna instansi yang telah dibuat administrator.</p>
  </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
