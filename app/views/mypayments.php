<h1>My payments</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<?php if (!$sum): ?>
  <div class="card"><p>You are not enrolled for this term, so there is nothing to pay. If this is a mistake, please see your administrator.</p></div>
<?php else: ?>
  <div class="kpis">
    <div class="kpi"><span class="lbl">I have paid</span><strong><?= e(money($sum['paid'])) ?></strong></div>
    <div class="kpi <?= $sum['balance'] > 0 ? 'bad' : 'good' ?>"><span class="lbl">My balance</span><strong><?= e(money(max(0, $sum['balance']))) ?></strong>
      <small><?= $sum['next'] ? 'Next: ' . e(money($sum['next']['amount'])) . ' by ' . e(fmt_date($sum['next']['due'])) : 'All paid' ?></small></div>
  </div>
  <?php foreach ($sum['accounts'] as $a): ?>
  <div class="card">
    <h2><?= e($a['event_name']) ?></h2>
    <div class="stats">
      <span class="tag info">Fee <?= e(money($a['due_c'])) ?></span>
      <?php if ($a['ex_c'] > 0): ?><span class="tag warn">Exempt <?= e(money($a['ex_c'])) ?></span><?php endif; ?>
      <span class="tag ok">Paid <?= e(money($a['paid_c'])) ?></span>
      <span class="tag <?= $a['balance_c'] > 0 ? 'bad' : 'ok' ?>">Balance <?= e(money(max(0, $a['balance_c']))) ?></span>
    </div>
    <div class="scroll"><table>
      <thead><tr><th>Installment</th><th>Deadline</th><th>Amount</th><th>Paid</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($a['schedule'] as $s): ?>
        <tr><td><?= e($s['label']) ?></td><td><?= e(fmt_date($s['due_date'])) ?></td><td><?= e(money($s['eff'])) ?></td><td><?= e(money($s['covered'])) ?></td><td><?= sched_tag($s['status']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <?php endforeach; ?>
  <?php if (!$sum['accounts']): ?><div class="card"><p class="subtle">No fee has been set for you yet this term.</p></div><?php endif; ?>
  <div class="card">
    <h2>My receipts</h2>
    <?php foreach ($payments as $p): ?>
      <div class="row-item"><span><a href="<?= e(url('receipt', ['id' => $p['id']])) ?>"><?= e($p['receipt_no']) ?></a> · <?= e((string)$p['event_name']) ?> · <?= e(date('M j, Y', strtotime($p['paid_at']))) ?></span>
        <span><?= e(money(dbc((string)$p['amount']))) ?> <?= $p['status'] === 'void' ? '<span class="tag bad">Void</span>' : '' ?></span></div>
    <?php endforeach; ?>
    <?php if (!$payments): ?><p class="subtle">No payments recorded yet.</p><?php endif; ?>
  </div>
<?php endif; ?>
