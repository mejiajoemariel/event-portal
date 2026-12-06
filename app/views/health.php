<h1>Go-live check</h1>
<p class="sub">A quick look at whether the system is ready for real use. Fix the red items first.</p>
<div class="kpis">
  <div class="kpi good"><span class="lbl">Fine</span><strong><?= (int)$counts['ok'] ?></strong></div>
  <div class="kpi"><span class="lbl">Worth fixing</span><strong><?= (int)$counts['warn'] ?></strong></div>
  <div class="kpi <?= $counts['bad'] ? 'bad' : 'good' ?>"><span class="lbl">Must fix</span><strong><?= (int)$counts['bad'] ?></strong></div>
</div>
<?php foreach ($checks as $group => $items): ?>
<div class="card">
  <h2><?= e($group) ?></h2>
  <?php foreach ($items as $c0): ?>
    <div class="row-item">
      <span><?= e($c0['label']) ?><?php if ($c0['state'] !== 'ok' && $c0['how']): ?><br><small class="subtle"><?= e($c0['how']) ?></small><?php endif; ?></span>
      <span class="tag <?= $c0['state'] === 'ok' ? 'ok' : ($c0['state'] === 'warn' ? 'warn' : 'bad') ?>"><?= $c0['state'] === 'ok' ? 'OK' : ($c0['state'] === 'warn' ? 'Check' : 'Fix') ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>
<div class="card">
  <h2>Backup</h2>
  <p>Download a copy of all records (students, payments, receipts, attendance, audit log). Photos and receipt images are stored as files and are not in this download. Hostinger's own backups cover those, or download the storage folder from File Manager.</p>
  <form method="post" action="<?= e(url('backup')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Download database backup (.sql)</button></form>
  <p class="hint">To restore: phpMyAdmin > the database > Import > choose the file. Keep backups somewhere private. They contain personal data.</p>
  <form method="post" action="<?= e(url('health')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="backup_done"><button class="btn small alt" type="submit">I made a backup another way (hPanel or phpMyAdmin)</button></form>
</div>
