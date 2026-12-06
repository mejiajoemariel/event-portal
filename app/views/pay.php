<h1>Record a payment</h1>
<p class="sub"><?= e(term_label($term)) ?> · Today: <?= (int)$today['n'] ?> receipt<?= (int)$today['n'] === 1 ? '' : 's' ?>, <?= e(money((int)$today['c'])) ?></p>
<?php if (!$openEvents): ?><div class="flash info">No event is open for collection yet. The program chair must approve a fee first.</div><?php endif; ?>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="pay">
  <div><label for="q">Student no. or name</label><input id="q" name="q" value="<?= e($qs) ?>" autocomplete="off" autofocus placeholder="e.g. 2026-0101 or Peña"></div>
  <button class="btn small" type="submit">Search</button>
</form>
<?php if ($qs !== ''): ?>
<div class="card">
  <?php foreach ($results as $r): ?>
    <div class="row-item">
      <div class="who-line"><?= avatar(['sid' => $r['sid'], 'first' => $r['firstname'], 'last' => $r['lastname'], 'has_photo' => $r['has_photo']]) ?>
        <span><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong><br><small class="subtle"><?= e($r['student_no']) ?> · <?= e($r['section']) ?></small></span></div>
      <div class="right"><?= $r['balance_c'] > 0 ? '<span class="tag warn">Balance ' . e(money($r['balance_c'])) . '</span>' : '<span class="tag ok">Nothing due</span>' ?>
        <a class="btn small" href="<?= e(url('account', ['e' => $r['eid']])) ?>">Open account</a></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$results): ?><p class="subtle">No enrolled student matches "<?= e($qs) ?>".</p><?php endif; ?>
</div>
<?php endif; ?>
