<h1>Approve disbursements</h1>
<p class="sub"><?= e(role_label($me['role'])) ?> · every request of <?= e(money(threshold_c())) ?> or more needs the program chair, vice governor, and org adviser.</p>
<div class="card">
  <h2>Waiting for you (<?= count($ready) ?>)</h2>
  <?php foreach ($ready as $x): ?>
    <div class="row-item">
      <div><strong><?= e($x['request_no']) ?></strong> · <?= e($x['purpose']) ?><br>
        <small class="subtle"><?= e($x['event_name'] . ' · ' . $x['category'] . ' · to ' . $x['payee'] . ' · by ' . $x['requester']) ?></small>
        <?= !empty($x['flagged_at']) ? '<span class="tag bad">Flagged</span>' : '' ?></div>
      <div class="right"><strong><?= e(money(dbc((string)$x['amount']))) ?></strong><a class="btn small" href="<?= e(url('disbursement', ['id' => $x['id']])) ?>">Review</a></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$ready): ?><p class="subtle">Nothing is waiting for your approval.</p><?php endif; ?>
</div>
<?php if ($waiting): ?>
<div class="card">
  <h2>Waiting for a receipt first</h2>
  <?php foreach ($waiting as $x): ?>
    <div class="row-item"><div><strong><?= e($x['request_no']) ?></strong> · <?= e($x['purpose']) ?><br><small class="subtle">Reimbursement of <?= e(money(dbc((string)$x['amount']))) ?>. The governor must attach the receipt before it can be approved.</small></div>
      <a class="btn small alt" href="<?= e(url('disbursement', ['id' => $x['id']])) ?>">Open</a></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
  <h2>Your recent decisions</h2>
  <?php foreach ($decided as $x): ?>
    <div class="row-item"><div><a href="<?= e(url('disbursement', ['id' => $x['id']])) ?>"><?= e($x['request_no']) ?></a> · <?= e($x['purpose']) ?><br>
      <small class="subtle"><?= e(fmt_date(substr($x['decided_at'], 0, 10))) ?><?= $x['my_remarks'] ? ' · ' . e($x['my_remarks']) : '' ?></small></div>
      <div class="right"><?= e(money(dbc((string)$x['amount']))) ?> <span class="tag <?= $x['decision'] === 'approved' ? 'ok' : 'bad' ?>"><?= $x['decision'] === 'approved' ? 'Approved' : 'Rejected' ?></span></div></div>
  <?php endforeach; ?>
  <?php if (!$decided): ?><p class="subtle">No decisions yet.</p><?php endif; ?>
</div>
