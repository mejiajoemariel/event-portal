<h1>Students</h1>
<p class="sub"><?= e(term_label($term)) ?> · <?= (int)$totals['enrolled'] ?> enrolled<?= $totals['withdrawn'] ? ' · ' . (int)$totals['withdrawn'] . ' withdrawn' : '' ?></p>
<p>
  <a class="btn small" href="<?= e(url('import')) ?>">Upload class list</a>
  <a class="btn small alt" href="<?= e(url('student')) ?>">Add one student</a>
</p>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="students">
  <div><label for="q">Search (student no. or name)</label><input id="q" name="q" value="<?= e($qs) ?>" placeholder="e.g. Peña or 2026-0101"></div>
  <div><label for="section">Section</label>
    <select id="section" name="section"><option value="">All sections</option>
      <?php foreach ($sections as $s): ?><option<?= $s === $sec ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="status">Show</label>
    <select id="status" name="status">
      <option value="enrolled"<?= $stat === 'enrolled' ? ' selected' : '' ?>>Enrolled</option>
      <option value="withdrawn"<?= $stat === 'withdrawn' ? ' selected' : '' ?>>Withdrawn</option>
      <option value="all"<?= $stat === 'all' ? ' selected' : '' ?>>Everyone</option>
    </select></div>
  <button class="btn small" type="submit">Search</button>
</form>
<div class="card">
  <div class="scroll">
  <table>
    <thead><tr><th>Student no.</th><th>Name</th><th>Course</th><th>Section</th><th>Status</th><th>Photo</th><th>Login</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(url('student', ['id' => $r['id']])) ?>"><?= e($r['student_no']) ?></a></td>
        <td><?= e($r['lastname'] . ', ' . $r['firstname'] . ($r['middlename'] !== '' ? ' ' . mb_substr($r['middlename'], 0, 1) . '.' : '')) ?></td>
        <td><?= e($r['course']) ?></td>
        <td><?= e($r['section']) ?></td>
        <td><?= $r['status'] === 'withdrawn' ? '<span class="tag bad">Withdrawn</span><br><small>' . e((string)$r['withdrawn_reason']) . '</small>' : '<span class="tag ok">Enrolled</span>' ?></td>
        <td><?= $r['photo_path'] ? '<span class="tag ok">Added</span>' : '<span class="tag warn">Missing</span>' ?></td>
        <td><?= $r['login_active'] === null ? '<span class="tag warn">None</span>' : ($r['login_active'] ? '<span class="tag ok">On</span>' : '<span class="tag bad">Off</span>') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No students found. <a href="<?= e(url('import')) ?>">Upload a class list</a> to begin.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php $pages = max(1, (int)ceil($total / $per)); $q = ['q' => $qs, 'section' => $sec, 'status' => $stat]; ?>
  <p class="pager"><?= number_format($total) ?> students · page <?= (int)$page ?> of <?= (int)$pages ?>
    <?php if ($page > 1): ?> · <a href="<?= e(url('students', $q + ['n' => $page - 1])) ?>">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?> · <a href="<?= e(url('students', $q + ['n' => $page + 1])) ?>">Next</a><?php endif; ?></p>
</div>
