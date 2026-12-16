<?php
$pageTitle = $formMode === 'create' ? 'Tambah pelanggan' : 'Edit pelanggan';
require __DIR__ . '/layout-top.php';
$labels = customer_fields();
?>
<section class="page-heading">
  <div><p class="eyebrow">DATA MASTER</p><h1><?= $formMode === 'create' ? 'Tambah pelanggan' : 'Edit pelanggan' ?></h1><p class="muted">ID pelanggan disimpan sebagai teks; ID yang sama dapat memiliki beberapa versi historis.</p></div>
  <a class="button button-quiet" href="<?= $customer ? '/customers/' . (int) $customer['id'] : '/customers' ?>">← Kembali</a>
</section>
<?php if (!empty($formError)): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
<form class="panel editor-panel" method="post" action="<?= e($formAction) ?>">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <div class="form-grid">
    <?php foreach ($labels as $field => $label): ?>
      <label class="field<?= $field === 'alamat' ? ' field-wide' : '' ?>">
        <span><?= e($label) ?><?= in_array($field, array('id_pelanggan', 'nama'), true) ? ' *' : '' ?></span>
        <?php if ($field === 'alamat'): ?>
          <textarea name="<?= e($field) ?>" rows="3"><?= e(isset($values[$field]) ? $values[$field] : '') ?></textarea>
        <?php else: ?>
          <input name="<?= e($field) ?>" type="text" value="<?= e(isset($values[$field]) ? $values[$field] : '') ?>" <?= in_array($field, array('id_pelanggan', 'nama'), true) ? 'required' : '' ?> maxlength="<?= $field === 'id_pelanggan' ? '64' : (in_array($field, array('nama'), true) ? '255' : '100') ?>" inputmode="<?= $field === 'id_pelanggan' ? 'numeric' : 'text' ?>">
        <?php endif; ?>
        <?php if (isset($formErrors[$field])): ?><small class="field-error"><?= e($formErrors[$field]) ?></small><?php endif; ?>
      </label>
    <?php endforeach; ?>
  </div>
  <div class="form-actions"><a class="button button-quiet" href="<?= $customer ? '/customers/' . (int) $customer['id'] : '/customers' ?>">Batal</a><button class="button button-primary" type="submit">Simpan pelanggan</button></div>
</form>
<?php require __DIR__ . '/layout-bottom.php'; ?>
