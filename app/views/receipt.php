<div class="card receipt<?= $p['status'] === 'void' ? ' is-void' : '' ?>">
  <?php if ($p['status'] === 'void'): ?><div class="void-mark">VOID</div><?php endif; ?>
  <p class="org"><?= e($org) ?></p>
  <h1>Official Receipt</h1>
  <table class="plain">
    <tr><th>Receipt no.</th><td><?= e($p['receipt_no']) ?></td></tr>
    <tr><th>Date received</th><td><?= e(date('F j, Y', strtotime($p['paid_at']))) ?></td></tr>
    <tr><th>Received from</th><td><?= e($p['firstname'] . ' ' . ($p['middlename'] !== '' ? mb_substr($p['middlename'], 0, 1) . '. ' : '') . $p['lastname']) ?> (<?= e($p['student_no']) ?>, <?= e($p['section']) ?>)</td></tr>
    <?php foreach ($lines as $l): ?>
    <tr><th><?= e($l['event_name']) ?></th><td><?= e($l['label']) ?> (deadline <?= e(fmt_date($l['due_date'])) ?>): <?= e(money(dbc((string)$l['amount']))) ?></td></tr>
    <?php endforeach; ?>
    <tr class="total"><th>Amount received</th><td><?= e(money(dbc((string)$p['amount']))) ?></td></tr>
    <?php if ($after && $p['status'] === 'active'): ?><tr><th>Balance now</th><td><?= e(money($after['balance_c'])) ?> for <?= e($after['event']) ?></td></tr><?php endif; ?>
    <?php if ($p['notes']): ?><tr><th>Note</th><td><?= e($p['notes']) ?></td></tr><?php endif; ?>
    <tr><th>Received by</th><td><?= e($p['received_by_name']) ?></td></tr>
    <?php if ($p['status'] === 'void'): ?>
    <tr><th>Voided</th><td><?= e(date('M j, Y g:i A', strtotime((string)$p['voided_at']))) ?> by <?= e((string)$p['voided_by_name']) ?>. Reason: <?= e((string)$p['void_reason']) ?></td></tr>
    <?php endif; ?>
  </table>
  <p class="sign">This receipt is computer generated.</p>
</div>
<p class="noprint">
  <button class="btn" type="button" id="printbtn">Print</button>
  <a class="btn alt" href="<?= e(url('account', ['e' => $p['enrollment_id']])) ?>">Student account</a>
  <?php if (!empty($canVoid) || $me['role'] === 'treasurer'): ?><a class="btn alt" href="<?= e(url('pay')) ?>">Next payment</a><?php endif; ?>
</p>
<?php if ($canVoid): ?>
<div class="card noprint">
  <h2>Void this receipt</h2>
  <?php if ($err): ?><div class="flash error" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('receipt', ['id' => $p['id']])) ?>" class="row-actions">
    <?= csrf_field() ?>
    <div><label for="reason">Reason (required)</label><input id="reason" name="reason" maxlength="160" required placeholder="e.g. wrong student"></div>
    <button class="btn small alt" type="submit">Void receipt</button>
  </form>
  <p class="hint">A voided receipt stays on record and its number is never reused. The student's balance is restored.</p>
</div>
<?php endif; ?>
<script src="<?= e(asset('print.js')) ?>"></script>
