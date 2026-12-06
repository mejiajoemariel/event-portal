<?php
$tagName = ['paid' => 'Paid', 'part' => 'Partial', 'over' => 'Overdue', 'soon' => 'Due soon', 'none' => 'Not yet due'];
$tagCls = ['paid' => 'ok', 'part' => 'warn', 'over' => 'bad', 'soon' => 'warn', 'none' => 'info'];
$payable = array_values(array_filter($accounts, static fn($a) => $a['event_status'] === 'open' && $a['balance_c'] > 0));
$defAmt = '';
if ($payable) {
    $firstSf = $keep['sf'] ?: $payable[0]['id'];
    foreach ($payable as $a) {
        if ((int)$a['id'] === (int)$firstSf) {
            foreach ($a['schedule'] as $s) {
                if ($s['eff'] > $s['covered']) {
                    $defAmt = db_amt($s['eff'] - $s['covered']);
                    break;
                }
            }
        }
    }
}
?>
<h1><?= e($en['lastname'] . ', ' . $en['firstname']) ?></h1>
<div class="who-line"><?= avatar(['sid' => $en['student_id'], 'first' => $en['firstname'], 'last' => $en['lastname'], 'has_photo' => !empty($en['photo_path'])], 56) ?>
  <span><?= e($en['student_no']) ?> · <?= e($en['course']) ?> · <?= e($en['section']) ?>
  <?= $en['status'] === 'withdrawn' ? '<span class="tag bad">Withdrawn</span>' : '' ?><br>
  <a href="<?= e(url($me['role'] === 'treasurer' ? 'pay' : 'payments')) ?>">Back</a></span></div>

<?php if ($canPay): ?>
<div class="card gap">
  <h2>Receive a payment</h2>
  <?php if ($formErr): ?><div class="flash error" role="alert"><?= e($formErr) ?></div><?php endif; ?>
  <?php if (!$payable): ?><p class="subtle">There is nothing to collect right now: no open event with a balance for this student.</p>
  <?php else: ?>
  <form method="post" action="<?= e(url('account', ['e' => $en['id']])) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="pay">
    <div><label for="sf">For which event</label>
      <select id="sf" name="sf"><?php foreach ($payable as $a): ?><option value="<?= (int)$a['id'] ?>"<?= (int)$a['id'] === (int)$keep['sf'] ? ' selected' : '' ?>><?= e($a['event_name'] . ' (balance ' . money($a['balance_c']) . ')') ?></option><?php endforeach; ?></select></div>
    <div><label for="amount">Amount received (₱)</label><input id="amount" name="amount" inputmode="decimal" required value="<?= e($keep['amount'] !== '' ? $keep['amount'] : $defAmt) ?>"></div>
    <div><label for="date">Date received</label><input id="date" name="date" type="date" required value="<?= e($keep['date']) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
    <div><label for="notes">Note (optional)</label><input id="notes" name="notes" maxlength="255" value="<?= e($keep['notes']) ?>"></div>
    <div class="full"><button class="btn" type="submit">Save payment and show receipt</button></div>
  </form>
  <p class="hint">Payments fill the oldest unpaid installment first. The amount cannot be more than the balance.</p>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php foreach ($accounts as $a): ?>
<div class="card">
  <h2><?= e($a['event_name']) ?> <?= $a['event_status'] === 'closed' ? '<span class="tag info">Event closed</span>' : '' ?></h2>
  <div class="stats">
    <span class="tag info">Fee <?= e(money($a['due_c'])) ?></span>
    <?php if ($a['ex_c'] > 0): ?><span class="tag warn">Exempt <?= e(money($a['ex_c'])) ?></span><?php endif; ?>
    <span class="tag ok">Paid <?= e(money($a['paid_c'])) ?></span>
    <span class="tag <?= $a['balance_c'] > 0 ? 'bad' : 'ok' ?>">Balance <?= e(money($a['balance_c'])) ?></span>
  </div>
  <div class="scroll"><table>
    <thead><tr><th>Installment</th><th>Deadline</th><th>Amount</th><th>Paid</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($a['schedule'] as $s): ?>
      <tr><td><?= e($s['label']) ?></td><td><?= e(fmt_date($s['due_date'])) ?></td><td><?= e(money($s['eff'])) ?></td><td><?= e(money($s['covered'])) ?></td>
          <td><span class="tag <?= $tagCls[$s['status']] ?>"><?= $tagName[$s['status']] ?></span></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if ($a['exemption_reason']): ?><p class="hint">Exemption reason: <?= e($a['exemption_reason']) ?></p><?php endif; ?>
  <?php if ($canExempt): ?>
  <form method="post" action="<?= e(url('account', ['e' => $en['id']])) ?>" class="row-actions gap">
    <?= csrf_field() ?><input type="hidden" name="action" value="exempt"><input type="hidden" name="sf" value="<?= (int)$a['id'] ?>">
    <div><label for="ex<?= (int)$a['id'] ?>">Exemption (₱)</label><input id="ex<?= (int)$a['id'] ?>" name="exemption" inputmode="decimal" value="<?= e(db_amt($a['ex_c'])) ?>"></div>
    <div><label for="rs<?= (int)$a['id'] ?>">Reason</label><input id="rs<?= (int)$a['id'] ?>" name="reason" maxlength="160" value="<?= e((string)$a['exemption_reason']) ?>" placeholder="e.g. scholar"></div>
    <button class="btn small alt" type="submit">Save exemption</button>
  </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$accounts): ?><div class="card"><p class="subtle">No fee has been approved for this term yet.</p></div><?php endif; ?>

<div class="card">
  <h2>Receipts</h2>
  <div class="scroll"><table>
    <thead><tr><th>Receipt</th><th>Date</th><th>Event</th><th>Amount</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr><td><a href="<?= e(url('receipt', ['id' => $p['id']])) ?>"><?= e($p['receipt_no']) ?></a></td><td><?= e(date('M j, Y', strtotime($p['paid_at']))) ?></td>
          <td><?= e((string)$p['event_name']) ?></td><td><?= e(money(dbc((string)$p['amount']))) ?></td>
          <td><?= $p['status'] === 'void' ? '<span class="tag bad">Void</span>' : '' ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="5">No payments yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
