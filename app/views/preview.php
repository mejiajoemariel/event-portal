<h1>View as class officer</h1>
<p class="sub">See exactly what a Class President or Class Treasurer sees for a section. It is read-only: nothing you tap is saved. Exit the preview from the bar at the top.</p>
<?php if (!$sections): ?><div class="flash info">No sections have students yet. Upload the class list first.</div><?php else: ?>
<div class="card">
  <form method="post" action="<?= e(url('preview')) ?>" class="grid">
    <?= csrf_field() ?>
    <div><label for="pr">View as</label><select id="pr" name="role"><?php foreach (PREVIEW_ROLES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= ($cur['role'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
    <div><label for="ps">Section</label><select id="ps" name="section"><?php foreach ($sections as $sec): ?><option value="<?= e($sec) ?>" <?= ($cur['section'] ?? '') === $sec ? 'selected' : '' ?>><?= e($sec) ?></option><?php endforeach; ?></select></div>
    <div class="full"><button class="btn" type="submit">Start preview</button></div>
  </form>
</div>
<div class="card">
  <h2>Who holds the positions</h2>
  <?php foreach ($sections as $sec): ?>
  <div class="row-item"><span><strong><?= e($sec) ?></strong></span>
    <span class="right"><small>President: <?= e($holders[$sec]['class_officer'] ?? '—') ?> · Treasurer: <?= e($holders[$sec]['class_treasurer'] ?? '—') ?></small></span></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
