<?php $t = $d['totals']; ?>
<h1>Where the money goes</h1>
<p class="sub"><?= e(term_label($term)) ?> · open to every member. Only totals are shown, never other students' names or balances.</p>
<div class="kpis">
  <div class="kpi"><span class="lbl">Total collected</span><strong><?= e(money($d['cash'])) ?></strong><small>from <?= (int)$t['students'] ?> students</small></div>
  <div class="kpi"><span class="lbl">Spent so far</span><strong><?= e(money($d['spent'])) ?></strong></div>
  <div class="kpi <?= $d['fund'] >= 0 ? 'good' : 'bad' ?>"><span class="lbl">Fund balance</span><strong><?= e(money($d['fund'])) ?></strong></div>
</div>
<div class="card">
  <h2>By event</h2>
  <div class="scroll"><table>
    <thead><tr><th>Event</th><th>Fee</th><th>Collected</th><th>Spent</th><th>Left</th></tr></thead>
    <tbody>
    <?php foreach ($d['events'] as $x): $cash = $cashBy[$x['id']] ?? 0; $sp = $spentBy[$x['id']] ?? 0; ?>
      <tr><td><?= e($x['name']) ?></td><td><?= $x['charged'] ? e(money((int)round($x['target'] / max(1, $x['charged'])))) : '' ?></td>
          <td><?= e(money($cash)) ?></td><td><?= e(money($sp)) ?></td><td><?= e(money($cash - $sp)) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$d['events']): ?><tr><td colspan="5">No fee has been approved yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<div class="card">
  <h2>Expenses released</h2>
  <?php foreach ($expenses as $x): ?>
    <div class="row-item"><div><strong><?= e($x['purpose']) ?></strong><br><small class="subtle"><?= e($x['event_name']) ?> · <?= e($x['category']) ?> · <?= e(fmt_date($x['released_at'])) ?></small></div>
      <strong><?= e(money(dbc((string)$x['amount']))) ?></strong></div>
  <?php endforeach; ?>
  <?php if (!$expenses): ?><p class="subtle">Nothing has been spent yet. Every expense shown here was approved by the officers and released by the treasurer.</p><?php endif; ?>
</div>
