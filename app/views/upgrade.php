<h1>System upgrade</h1>
<div class="card">
<?php if (!$missing): ?>
  <p><span class="tag ok">Up to date</span> The database already has everything this version needs. Nothing to do.</p>
<?php else: ?>
  <p><span class="tag warn">Update available</span> The database needs <?= count($missing) ?> change<?= count($missing) === 1 ? '' : 's' ?>. Existing data is not changed.</p>
  <ul><?php foreach ($missing as $label): ?><li><?= e($label) ?></li><?php endforeach; ?></ul>
  <form method="post" action="<?= e(url('upgrade')) ?>">
    <?= csrf_field() ?>
    <button class="btn" type="submit">Apply the update</button>
  </form>
  <p class="hint">Safe to run more than once. Make a database backup first (phpMyAdmin > Export) if you want extra peace of mind.</p>
<?php endif; ?>
</div>
