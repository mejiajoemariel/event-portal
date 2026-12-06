<h1>Budgets and expenses</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<?php if (!$events): ?><div class="card"><p class="subtle">No events yet.</p></div>
<?php else: ?>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="budgets">
  <div><label for="event">Event</label><select id="event" name="event">
    <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $eventId ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <button class="btn small" type="submit">Show</button>
</form>
<?php if ($fund): ?>
<div class="stats">
  <span class="tag ok">Collected <?= e(money($fund['cash'])) ?></span>
  <span class="tag info">Spent <?= e(money($fund['spent'])) ?></span>
  <span class="tag warn">Promised <?= e(money($fund['promised'])) ?></span>
  <span class="tag <?= $fund['available'] >= 0 ? 'ok' : 'bad' ?>">Available <?= e(money($fund['available'])) ?></span>
</div>
<?php endif; ?>
<form method="post" action="<?= e(url('budgets', ['event' => $eventId])) ?>">
<?= csrf_field() ?><input type="hidden" name="event" value="<?= (int)$eventId ?>">
<div class="card">
  <div class="scroll"><table>
    <thead><tr><th>Category</th><th>Planned</th><th>Spent</th><th>Promised</th><th>Left</th></tr></thead>
    <tbody>
    <?php $tp = $ts = $tpr = 0; foreach (DISB_CATEGORIES as $i => $cat):
        $p = $plan[$cat] ?? null; $s = $spent[$cat] ?? 0; $pr = $promised[$cat] ?? 0; $tp += $p ?? 0; $ts += $s; $tpr += $pr; ?>
      <tr>
        <td><?= e($cat) ?></td>
        <td><?php if ($canEdit): ?><input name="planned[<?= $i ?>]" value="<?= $p ? e(db_amt($p)) : '' ?>" inputmode="decimal" aria-label="Planned for <?= e($cat) ?>"><?php else: ?><?= $p !== null ? e(money($p)) : '<span class="subtle">not set</span>' ?><?php endif; ?></td>
        <td><?= e(money($s)) ?></td><td><?= e(money($pr)) ?></td>
        <td><?= $p !== null ? '<span class="tag ' . ($p - $s - $pr < 0 ? 'bad' : 'ok') . '">' . e(money($p - $s - $pr)) . '</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
      <tr><th>Total</th><th><?= e(money($tp)) ?></th><th><?= e(money($ts)) ?></th><th><?= e(money($tpr)) ?></th><th><?= e(money($tp - $ts - $tpr)) ?></th></tr>
    </tbody>
  </table></div>
  <?php if ($canEdit): ?><button class="btn" type="submit">Save budget</button><?php endif; ?>
  <p class="hint">Planned amounts guide the approvers: a request that goes over its category plan is highlighted for them. Spent counts released money (or the actual amount once liquidated). Promised is approved money not yet released.</p>
</div>
</form>
<?php endif; ?>
