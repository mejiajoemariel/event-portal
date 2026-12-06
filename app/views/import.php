<h1>Upload class list</h1>
<p class="sub">Current term: <strong><?= e(term_label($term)) ?></strong>. <a href="<?= e(url('terms')) ?>">Change term</a></p>

<?php if ($preview && isset($preview['error'])): ?>
  <div class="flash error" role="alert"><?= e($preview['error']) ?></div>
<?php elseif ($preview): $c = $preview['counts']; $ok = $c['rows'] - $c['errors']; ?>
  <div class="card">
    <h2>Check before importing</h2>
    <p class="subtle">File: <?= e($preview['name']) ?> · read as <?= e($preview['enc']) ?>. Accents and special characters are kept.</p>
    <div class="stats">
      <span class="tag info"><?= (int)$c['rows'] ?> rows</span>
      <span class="tag ok"><?= (int)$c['new'] ?> new students</span>
      <?php if ($c['enroll']): ?><span class="tag ok"><?= (int)$c['enroll'] ?> returning (new to this term)</span><?php endif; ?>
      <?php if ($c['update']): ?><span class="tag warn"><?= (int)$c['update'] ?> already enrolled, will be updated</span><?php endif; ?>
      <?php if ($c['reinstate']): ?><span class="tag warn"><?= (int)$c['reinstate'] ?> withdrawn, will be reinstated</span><?php endif; ?>
      <?php if ($c['errors']): ?><span class="tag bad"><?= (int)$c['errors'] ?> with errors (skipped)</span><?php endif; ?>
      <?php if ($c['warnings']): ?><span class="tag warn"><?= (int)$c['warnings'] ?> to double-check</span><?php endif; ?>
    </div>
    <?php if ($preview['sections']): ?>
      <p class="subtle">Sections: <?php $parts = []; foreach ($preview['sections'] as $s => $n) { $parts[] = e((string)$s) . ' (' . (int)$n . ')'; } echo implode(' · ', $parts); ?></p>
    <?php endif; ?>
    <?php if ($preview['not_in_file']): ?>
      <p class="note"><?= (int)$preview['not_in_file'] ?> students enrolled this term are not in this file. They are left as they are. Withdraw them one by one if they left.</p>
    <?php endif; ?>
    <?php $show = array_values(array_filter($preview['records'], static fn($r) => $r['errors'] || $r['warnings'])); ?>
    <?php if ($show): ?>
      <div class="scroll"><table>
        <thead><tr><th>Line</th><th>Student</th><th>What to check</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($show, 0, 100) as $r): ?>
          <tr>
            <td><?= (int)$r['line'] ?></td>
            <td><?= e(trim($r['lastname'] . ', ' . $r['firstname'], ', ') . ' ' . $r['student_no']) ?></td>
            <td><?php foreach ($r['errors'] as $x): ?><div class="problem"><?= e($x) ?></div><?php endforeach; ?>
                <?php foreach ($r['warnings'] as $x): ?><div class="note"><?= e($x) ?></div><?php endforeach; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if (count($show) > 100): ?><p class="subtle">Showing the first 100 of <?= count($show) ?>.</p><?php endif; ?>
    <?php endif; ?>
    <form method="post" action="<?= e(url('import')) ?>" class="row-actions">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($preview['token']) ?>">
      <button class="btn" type="submit" name="action" value="confirm"<?= $ok < 1 ? ' disabled' : '' ?>>Import <?= (int)$ok ?> students</button>
      <button class="btn alt" type="submit" name="action" value="cancel">Cancel</button>
    </form>
    <p class="hint">Students with errors are skipped, and the rest are imported. Each new student gets a login: username is the student no., first password is the birthday as YYYYMMDD.</p>
  </div>
<?php endif; ?>

<div class="card">
  <h2><?= $preview ? 'Or upload a different file' : 'Choose the file' ?></h2>
  <form method="post" action="<?= e(url('import')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <label for="file">CSV or Excel (.xlsx) file, up to 5 MB and 3,000 students</label>
    <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required>
    <button class="btn" type="submit">Check file</button>
  </form>
  <p class="hint">First row must be the column names: StudentNo, Lastname, Firstname, Middlename, Address, Course, Section, Birthday.
    Birthday is best as YYYY-MM-DD. <a href="<?= e(url('template')) ?>">Download a template</a>.
    Nothing is saved until you press Import on the next screen.</p>
</div>
