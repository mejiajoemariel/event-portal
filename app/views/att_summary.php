<h1>Attendance summary</h1>
<p class="sub"><?= e(term_label($term)) ?> · every activity of the event and each student's totals<?= $isOfficer ? ' · ' . e($section) : '' ?></p>
<?php if (!$events): ?><div class="flash info">No attendance has been recorded yet.</div><?php else: ?>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="att_summary">
  <div><label for="ev">Event</label><select id="ev" name="event"><?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $ev && (int)$ev['id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <?php if (!$isOfficer): ?>
  <div><label for="sec">Section</label><select id="sec" name="section"><option value="">All sections</option><?php foreach ($sections as $s0): ?><option value="<?= e($s0) ?>" <?= $section === $s0 ? 'selected' : '' ?>><?= e($s0) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <div><label for="q">Name or student no.</label><input id="q" name="q" value="<?= e($name) ?>" placeholder="e.g. Dela Cruz"></div>
  <button class="btn small" type="submit">Filter</button>
  <?php if ($name !== '' || (!$isOfficer && $section !== '')): ?><a class="btn small alt" href="<?= e(url('att_summary', ['event' => $ev['id'] ?? 0])) ?>">Clear</a><?php endif; ?>
</form>
<?php if ($ev): ?>
<div class="kpis">
  <div class="kpi"><span class="lbl">Students</span><strong><?= count($rows) ?></strong></div>
  <div class="kpi"><span class="lbl">Activities</span><strong><?= count($cols) ?></strong></div>
  <?php foreach (ATT_STATUS as $k => [$lbl]): ?><div class="kpi"><span class="lbl"><?= e($lbl) ?></span><strong><?= (int)$tot[$k] ?></strong></div><?php endforeach; ?>
</div>
<p><a class="btn small alt" href="<?= e(url('att_summary', ['event' => $ev['id'], 'section' => $section, 'q' => $name, 'export' => 'csv'])) ?>">Download as CSV (Excel)</a></p>
<?php if (!$rows): ?><div class="flash info">No students match the filter.</div><?php else: ?>
<div class="card scroll">
  <table class="att-sum">
    <thead><tr><th class="stick">Student</th><th>Section</th><th>Present</th><th>Late</th><th>Excused</th><th>Absent</th>
      <?php foreach ($cols as $c): ?><th title="<?= e($c['name']) ?>"><?= e($c['name']) ?><?= $c['starts_at'] ? '<br><small class="subtle">' . e(date('M j, g:i A', strtotime($c['starts_at']))) . '</small>' : '' ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td class="stick"><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong><br><small class="subtle"><?= e($r['student_no']) ?></small></td>
        <td><?= e($r['section']) ?></td>
        <td class="num"><strong><?= (int)$r['present'] ?></strong></td><td class="num"><?= (int)$r['late'] ?></td><td class="num"><?= (int)$r['excused'] ?></td><td class="num"><strong class="<?= $r['absent'] ? 'problem' : '' ?>"><?= (int)$r['absent'] ?></strong></td>
        <?php foreach ($r['cells'] as $v): ?>
          <td><?php if ($v === null): ?><span class="subtle" title="No sheet for this section">—</span><?php elseif ($v === 'none'): ?><span class="tag warn">Not marked</span><?php else: ?><span class="tag <?= e(ATT_STATUS[$v][1]) ?>"><?= e(ATT_STATUS[$v][0]) ?></span><?php endif; ?></td>
        <?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="hint">— means that section has no submitted attendance for that activity. Only submitted (closed) attendance is counted.</p>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
