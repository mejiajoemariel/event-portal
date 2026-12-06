<h1>Unpaid and overdue list</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="unpaid">
  <div><label for="show">Show</label><select id="show" name="show">
    <option value="overdue"<?= $mode === 'overdue' ? ' selected' : '' ?>>Overdue only</option>
    <option value="balance"<?= $mode === 'balance' ? ' selected' : '' ?>>Everyone with a balance</option>
    <option value="paid"<?= $mode === 'paid' ? ' selected' : '' ?>>Fully paid</option></select></div>
  <div><label for="event">Event</label><select id="event" name="event"><option value="0">All events</option>
    <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $eventId ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <div><label for="section">Section</label><select id="section" name="section"><option value="">All sections</option>
    <?php foreach ($sections as $s): ?><option<?= $s === $section ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div><label for="q">Student</label><input id="q" name="q" value="<?= e($qs) ?>" placeholder="name or student no."></div>
  <button class="btn small" type="submit">Filter</button>
</form>
<div class="card">
  <div class="stats"><span class="tag info"><?= (int)$total ?> students</span>
    <a class="btn small alt" href="<?= e(url('unpaid', ['show' => $mode, 'event' => $eventId, 'section' => $section, 'q' => $qs, 'export' => 'csv'])) ?>">Download as spreadsheet (CSV)</a></div>
  <div class="scroll"><table>
    <thead><tr><th>Student</th><th>Section</th><th>Paid</th><th>Balance</th><th>Overdue</th><th>Next deadline</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><div class="who-line"><?= avatar(['sid' => $s['sid'], 'first' => $s['first'], 'last' => $s['last'], 'has_photo' => $s['has_photo']]) ?>
            <span><?= e($s['last'] . ', ' . $s['first']) ?><br><small class="subtle"><?= e($s['no']) ?></small></span></div></td>
        <td><?= e($s['section']) ?></td>
        <td><?= e(money($s['paid'])) ?></td>
        <td><?= e(money(max(0, $s['balance']))) ?></td>
        <td><?= $s['overdue'] > 0 ? '<span class="tag bad">' . e(money($s['overdue'])) . '</span>' : '' ?></td>
        <td><?= $s['next_due'] ? e(fmt_date($s['next_due'])) . (days_late($s['next_due']) ? '<br><small class="problem">' . days_late($s['next_due']) . ' days late</small>' : '') : '<span class="tag ok">Paid</span>' ?></td>
        <td><a class="btn small" href="<?= e(url('account', ['e' => $s['enr']])) ?>">Account</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No students match.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php $qq = ['show' => $mode, 'event' => $eventId, 'section' => $section, 'q' => $qs]; ?>
  <p class="pager">Page <?= (int)$page ?> of <?= (int)$pages ?>
    <?php if ($page > 1): ?> · <a href="<?= e(url('unpaid', $qq + ['n' => $page - 1])) ?>">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?> · <a href="<?= e(url('unpaid', $qq + ['n' => $page + 1])) ?>">Next</a><?php endif; ?></p>
</div>
