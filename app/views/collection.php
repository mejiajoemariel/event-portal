<h1>Sheet <?= e($b['batch_no']) ?> <span class="tag <?= e(BATCH_STATUS[$b['status']][1]) ?>"><?= e(BATCH_STATUS[$b['status']][0]) ?></span></h1>
<p class="sub"><?= e($b['event_name']) ?> · <?= e($b['inst_label']) ?> · <?= e($b['section']) ?> · opened by <?= e($b['opened_name']) ?></p>
<?php if ($err): ?><div class="flash error" role="alert"><?= e($err) ?></div><?php endif; ?>
<div class="kpis">
  <div class="kpi"><span class="lbl">Receipts</span><strong><?= count($pays) ?></strong></div>
  <div class="kpi"><span class="lbl">Counted by class treasurer</span><strong><?= $b['counted_cash'] !== null ? e(money(dbc((string)$b['counted_cash']))) : '—' ?></strong></div>
  <div class="kpi"><span class="lbl">Active receipts now</span><strong><?= e(money($active)) ?></strong></div>
  <?php if ($b['status'] === 'received'): ?><div class="kpi"><span class="lbl">Received by <?= e($b['received_name']) ?></span><strong><?= e(money(dbc((string)$b['received_cash']))) ?></strong><small><?= e(fmt_date($b['received_at'])) ?></small></div><?php endif; ?>
</div>
<?php if ($b['variance_note']): ?><div class="flash info">Difference noted at turnover: <?= e($b['variance_note']) ?></div><?php endif; ?>
<div class="card">
  <?php foreach ($pays as $p): ?>
    <a class="row-item" href="<?= e(url('receipt', ['id' => $p['id']])) ?>">
      <span><strong><?= e($p['lastname'] . ', ' . $p['firstname']) ?></strong> <small class="subtle"><?= e($p['student_no']) ?> · <?= e($p['receipt_no']) ?></small></span>
      <span class="<?= $p['status'] === 'void' ? 'is-void' : '' ?>"><?= e(money(dbc((string)$p['amount']))) ?><?= $p['status'] === 'void' ? ' <span class="tag bad">Void</span>' : '' ?></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$pays): ?><p class="subtle">No receipts on this sheet.</p><?php endif; ?>
</div>
<?php if ($b['status'] === 'draft' && batch_can_work($b, $me)): ?>
  <p><a class="btn" href="<?= e(url('sheet', ['id' => $b['id']])) ?>">Continue ticking</a></p>
<?php endif; ?>
<?php if ($b['status'] === 'submitted' && $me['role'] === 'treasurer'): ?>
<form method="post" action="<?= e(url('collection')) ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="action" value="receive">
  <h2>Receive the cash</h2>
  <label for="rc">Count the cash handed to you and type the total</label>
  <input id="rc" name="received" inputmode="decimal" required autocomplete="off" placeholder="Cash received">
  <label for="nt">Note (required only if it differs from <?= e(money($active)) ?>)</label>
  <input id="nt" name="note" maxlength="255" autocomplete="off">
  <label class="check"><input type="checkbox" name="confirm" value="1" required> I counted the cash.</label>
  <button class="btn" type="submit">Confirm turnover</button>
</form>
<?php elseif ($b['status'] === 'submitted'): ?>
  <p class="hint">The class treasurer must hand this cash to the organization treasurer. Until then it is not counted in the event fund<?= turnover_required() ? '' : ' (turnover is optional in settings)' ?>.</p>
<?php endif; ?>
