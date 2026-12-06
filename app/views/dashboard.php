<?php $t = $d['totals']; ?>
<h1>Collection dashboard</h1>
<p class="sub"><?= e(term_label($term)) ?> · as of <?= e(date('M j, Y')) ?></p>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="dashboard">
  <div><label for="event">Event</label><select id="event" name="event"><option value="0">All events</option>
    <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $eventId ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <button class="btn small" type="submit">Show</button>
</form>

<?php if (!$t['charged']): ?>
  <div class="card"><p class="subtle">No fee has been approved yet, so there is nothing to collect. The program chair approves fees under "Approve fees".</p></div>
<?php else: ?>
<div class="kpis">
  <div class="kpi"><span class="lbl">Collected</span><strong><?= e(money($d['cash'])) ?></strong><small>cash received</small></div>
  <div class="kpi"><span class="lbl">Target</span><strong><?= e(money($t['target'])) ?></strong><small><?= (int)$t['students'] ?> students</small></div>
  <div class="kpi"><span class="lbl">Expected by today</span><strong><?= e(money($t['expected'])) ?></strong><small><?= pct($t['expected'], $t['target']) ?>% of target</small></div>
  <div class="kpi <?= $t['overdue'] > 0 ? 'bad' : 'good' ?>"><span class="lbl">Overdue</span><strong><?= e(money($t['overdue'])) ?></strong><small><?= (int)$t['overdue_students'] ?> students</small></div>
</div>
<div class="card">
  <div class="meter-row"><span>Collected from enrolled students</span><strong><?= pct($t['paid'], $t['target']) ?>% (<?= e(money($t['paid'])) ?> of <?= e(money($t['target'])) ?>)</strong></div>
  <progress max="<?= max(1, $t['target']) ?>" value="<?= min($t['paid'], max(1, $t['target'])) ?>" aria-label="Collected"></progress>
  <div class="meter-row"><span>Should be in by today</span><strong><?= pct($t['expected'], $t['target']) ?>% (<?= e(money($t['expected'])) ?>)</strong></div>
  <progress class="expected" max="<?= max(1, $t['target']) ?>" value="<?= min($t['expected'], max(1, $t['target'])) ?>" aria-label="Expected by today"></progress>
  <p class="hint"><?= (int)$t['full_students'] ?> students fully paid · <?= (int)$t['balance_n'] ?> still have a balance<?php if ($d['withdrawn_paid'] > 0): ?> · cash collected also includes <?= e(money($d['withdrawn_paid'])) ?> from withdrawn students<?php endif; ?></p>
</div>

<div class="card">
  <h2>Fund</h2>
  <div class="stats">
    <span class="tag ok">Collected <?= e(money($d['cash'])) ?></span>
    <span class="tag info">Spent <?= e(money($d['spent'])) ?></span>
    <?php if (!empty($d['pending_turnover'])): ?><span class="tag warn">Waiting for turnover <?= e(money($d['pending_turnover'])) ?></span><?php endif; ?>
    <?php if (!empty($d['variance'])): ?><span class="tag warn">Turnover difference <?= e(money(-$d['variance'])) ?></span><?php endif; ?>
    <span class="tag <?= $d['fund'] >= 0 ? 'ok' : 'bad' ?>">Fund balance <?= e(money($d['fund'])) ?></span>
  </div>
</div>

<div class="card">
  <h2>By event</h2>
  <div class="scroll"><table>
    <thead><tr><th>Event</th><th>Target</th><th>Collected</th><th>Expected by today</th><th>Overdue</th></tr></thead>
    <tbody><?php foreach ($d['events'] as $x): ?>
      <tr><td><a href="<?= e(url('event', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a></td>
          <td><?= e(money($x['target'])) ?></td>
          <td><?= e(money($x['paid'])) ?> (<?= pct($x['paid'], $x['target']) ?>%)<progress max="<?= max(1, $x['target']) ?>" value="<?= min($x['paid'], max(1, $x['target'])) ?>"></progress></td>
          <td><?= e(money($x['expected'])) ?></td>
          <td><?= $x['overdue'] > 0 ? '<span class="tag bad">' . e(money($x['overdue'])) . ' · ' . (int)$x['overdue_n'] . ' students</span>' : '<span class="tag ok">None</span>' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div>

<div class="card">
  <h2>By section</h2>
  <div class="scroll"><table>
    <thead><tr><th>Section</th><th>Students</th><th>Target</th><th>Collected</th><th>Overdue</th></tr></thead>
    <tbody><?php foreach ($d['sections'] as $x): ?>
      <tr><td><a href="<?= e(url('unpaid', ['section' => $x['section'], 'event' => $eventId, 'show' => 'balance'])) ?>"><?= e($x['section']) ?></a></td>
          <td><?= (int)$x['students'] ?></td><td><?= e(money($x['target'])) ?></td>
          <td><?= e(money($x['paid'])) ?> (<?= pct($x['paid'], $x['target']) ?>%)<progress max="<?= max(1, $x['target']) ?>" value="<?= min($x['paid'], max(1, $x['target'])) ?>"></progress></td>
          <td><?= $x['overdue_n'] > 0 ? '<span class="tag bad">' . e(money($x['overdue'])) . ' · ' . (int)$x['overdue_n'] . ' students</span>' : '<span class="tag ok">None</span>' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div>

<div class="card">
  <h2>Most overdue</h2>
  <?php foreach ($top as $s): ?>
    <div class="row-item">
      <div class="who-line"><?= avatar(['sid' => $s['sid'], 'first' => $s['first'], 'last' => $s['last'], 'has_photo' => $s['has_photo']]) ?>
        <span><strong><?= e($s['last'] . ', ' . $s['first']) ?></strong><br><small class="subtle"><?= e($s['no'] . ' · ' . $s['section']) ?></small></span></div>
      <div class="right"><span class="tag bad"><?= e(money($s['overdue'])) ?> overdue</span><small class="subtle"><?= days_late($s['next_due']) ?> days late</small>
        <a class="btn small" href="<?= e(url('account', ['e' => $s['enr']])) ?>">Account</a></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$top): ?><p class="subtle">Nobody is overdue. Well done.</p><?php endif; ?>
  <p><a href="<?= e(url('unpaid', ['event' => $eventId])) ?>">See the full list</a></p>
</div>
<?php endif; ?>
