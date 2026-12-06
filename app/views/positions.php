<h1>Officer positions</h1>
<p class="sub"><?= e(term_label($term)) ?> · Officers are picked from the uploaded class list and use their own student account.</p>

<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="positions">
  <div><label for="q">Find a student (no. or name)</label><input id="q" name="q" value="<?= e($qs) ?>" autocomplete="off" placeholder="e.g. 2026-0101 or Peña"></div>
  <button class="btn small" type="submit">Search</button>
</form>
<?php if ($qs !== ''): ?>
<div class="card">
  <?php foreach ($results as $r): ?>
    <div class="row-item">
      <span><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong><br><small class="subtle"><?= e($r['student_no']) ?> · <?= e($r['section']) ?></small></span>
      <div class="right">
      <?php if ($r['held']): ?><span class="tag info">Already <?= e(POSITIONS[$r['held']][0]) ?></span>
      <?php elseif (!$r['uid'] || !$r['is_active']): ?><span class="tag warn">No active login</span>
      <?php else: ?>
        <form method="post" action="<?= e(url('positions')) ?>" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="student" value="<?= (int)$r['sid'] ?>"><input type="hidden" name="q" value="<?= e($qs) ?>">
          <select name="position" aria-label="Position" required>
            <option value="">Position…</option>
            <?php foreach (POSITIONS as $k => [$label, $scoped]): ?><option value="<?= e($k) ?>"><?= e($label) . ($scoped ? ' of ' . e($r['section']) : '') ?></option><?php endforeach; ?>
          </select>
          <button class="btn small" type="submit">Assign</button>
        </form>
      <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$results): ?><p class="subtle">No enrolled student matches "<?= e($qs) ?>".</p><?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <h2>Current officers</h2>
  <?php if (!$held): ?><p class="subtle">No positions assigned for this term yet.</p><?php endif; ?>
  <?php foreach ($held as $h): ?>
    <div class="row-item">
      <span><strong><?= e(POSITIONS[$h['position']][0]) ?><?= $h['section'] ? ' · ' . e($h['section']) : '' ?></strong><br>
        <?= e($h['lastname'] . ', ' . $h['firstname']) ?> <small class="subtle"><?= e($h['student_no']) ?></small></span>
      <form method="post" action="<?= e(url('positions')) ?>" class="right">
        <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
        <button class="btn small alt" type="submit">Remove</button>
      </form>
    </div>
  <?php endforeach; ?>
  <form method="post" action="<?= e(url('positions')) ?>" class="gap">
    <?= csrf_field() ?><input type="hidden" name="action" value="copy_last">
    <button class="btn small alt" type="submit">Copy positions from the last term</button>
  </form>
  <p class="hint">One position per student. Major org: one Governor, Vice Governor, Treasurer and Auditor per term; class officers: one President and one Treasurer per section. Pick the position, and the student's section is used automatically.</p>
</div>
