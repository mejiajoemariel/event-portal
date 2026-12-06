<h1><?= $scope ? 'My section summary' : 'Attendance reports' ?></h1>
<p class="sub"><?= e(term_label($term)) ?> · Only closed sheets are official. Rate = (present + late) ÷ everyone except excused.</p>
<p>
  <a class="btn small <?= $mode === 'events' ? '' : 'alt' ?>" href="<?= e(url('att_report')) ?>">By event</a>
  <a class="btn small <?= $mode === 'students' ? '' : 'alt' ?>" href="<?= e(url('att_report', ['view' => 'students'])) ?>">By student</a>
</p>
<?php if ($mode === 'events'): ?>
  <?php if (!$events): ?><div class="flash info">No attendance has been started yet.</div><?php else: ?>
  <form method="get" action="index.php" class="card bar"><input type="hidden" name="p" value="att_report">
    <div><label for="ev">Event</label><select id="ev" name="event"><?php foreach ($events as $e0): ?><option value="<?= (int)$e0['id'] ?>" <?= $ev && (int)$ev['id'] === (int)$e0['id'] ? 'selected' : '' ?>><?= e($e0['name']) ?></option><?php endforeach; ?></select></div>
    <?php if ($acts): ?><div><label for="ac">Activity</label><select id="ac" name="activity"><?php foreach ($acts as $a0): ?><option value="<?= (int)$a0['id'] ?>" <?= $act && (int)$act['id'] === (int)$a0['id'] ? 'selected' : '' ?>><?= e($a0['name'] . ' · ' . fmt_dt($a0['starts_at'])) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <button class="btn small" type="submit">Show</button></form>
  <?php if ($act): ?><p class="sub"><?= e($act['name']) ?> · <?= e(fmt_dt($act['starts_at'])) ?> · <?= e($act['venue']) ?></p><?php endif; ?>
  <div class="card scroll"><table>
    <thead><tr><th>Section</th><th>Status</th><th>Present</th><th>Late</th><th>Excused</th><th>Absent</th><th>Rate</th><?php if ($act): ?><th>Photo</th><th>Corrected</th><?php endif; ?><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $c = $r['c']; ?>
      <tr><td><?= e($r['section']) ?> <small class="subtle">(<?= (int)$r['enrolled'] ?>)</small></td>
        <?php if (!$r['sheet']): ?><td colspan="<?= $act ? 8 : 6 ?>"><span class="tag warn">Not started</span></td><td></td>
        <?php else: ?>
        <td><span class="tag <?= $r['sheet']['status'] === 'closed' ? 'ok' : 'warn' ?>"><?= $r['sheet']['status'] === 'closed' ? 'Closed' : 'In progress' ?></span></td>
        <td><?= (int)$c['present'] ?></td><td><?= (int)$c['late'] ?></td><td><?= (int)$c['excused'] ?></td><td><?= (int)$c['absent'] ?></td><td><?= e(att_pct(att_rate($c))) ?></td>
        <?php if ($act): ?><td><?= $r['sheet']['photo_path'] ? '<a href="' . e(url('att_photo', ['id' => $r['sheet']['id']])) . '" target="_blank" rel="noopener">View</a>' : '<span class="tag bad">None</span>' ?><?= $r['sheet']['auto_closed'] ? ' <span class="tag warn">Timed out</span>' : '' ?></td><td><?= (int)$r['sheet']['corrected'] ?></td><?php endif; ?>
        <td><a href="<?= e(url('att_sheet', ['id' => $r['sheet']['id']])) ?>">Open</a></td>
        <?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
<?php else: ?>
  <?php if (!$scope): ?>
  <form method="get" action="index.php" class="card bar"><input type="hidden" name="p" value="att_report"><input type="hidden" name="view" value="students">
    <div><label for="sc">Section</label><select id="sc" name="section"><?php foreach ($sections as $sc): ?><option <?= $sc === $section ? 'selected' : '' ?>><?= e($sc) ?></option><?php endforeach; ?></select></div>
    <button class="btn small" type="submit">Show</button></form>
  <?php endif; ?>
  <div class="card scroll"><table>
    <thead><tr><th>Student</th><th>Present</th><th>Late</th><th>Excused</th><th>Absent</th><th>Rate</th></tr></thead>
    <tbody>
    <?php foreach ($students as $s0): $c = ['present' => (int)$s0['p'], 'late' => (int)$s0['l'], 'excused' => (int)$s0['x'], 'absent' => (int)$s0['a']]; ?>
      <tr><td><?= e($s0['lastname'] . ', ' . $s0['firstname']) ?> <small class="subtle"><?= e($s0['student_no']) ?></small></td>
        <td><?= $c['present'] ?></td><td><?= $c['late'] ?></td><td><?= $c['excused'] ?></td><td><?= $c['absent'] ?></td><td><?= e(att_pct(att_rate($c))) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$students): ?><tr><td colspan="6" class="subtle">No students.</td></tr><?php endif; ?>
    </tbody></table></div>
<?php endif; ?>
