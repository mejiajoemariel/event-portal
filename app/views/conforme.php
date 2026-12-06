<h1>Cash-out conforme</h1>
<p class="sub">Your conforme is needed before any cash leaves the fund.</p>
<div class="card">
  <h2>Waiting for your conforme (<?= count($toSign) ?>)</h2>
  <?php foreach ($toSign as $x): ?>
    <div class="row-item"><div><strong><?= e($x['request_no']) ?></strong> · <?= e($x['purpose']) ?><br><small class="subtle"><?= e($x['event_name'] . ' · to ' . $x['payee'] . ' · by ' . $x['requester']) ?></small>
      <?= !empty($x['flagged_at']) ? '<span class="tag bad">Flagged</span>' : '' ?></div>
      <div class="right"><strong><?= e(money($x['amount_c'])) ?></strong><a class="btn small" href="<?= e(url('disbursement', ['id' => $x['id']])) ?>">Review</a></div></div>
  <?php endforeach; ?>
  <?php if (!$toSign): ?><p class="subtle">Nothing is waiting.</p><?php endif; ?>
</div>
<?php if ($returns): ?>
<div class="card">
  <h2>Unspent cash to receive back (<?= count($returns) ?>)</h2>
  <?php foreach ($returns as $x): $un = $x['amount_c'] - dbc((string)$x['liquidated_amount']); ?>
    <div class="row-item"><div><strong><?= e($x['request_no']) ?></strong> · <?= e($x['purpose']) ?><br><small class="subtle">Released <?= e(money($x['amount_c'])) ?>, spent <?= e(money(dbc((string)$x['liquidated_amount']))) ?> · <?= e($x['requester']) ?></small></div>
      <div class="right"><span class="tag warn"><?= e(money($un)) ?> to return</span><a class="btn small" href="<?= e(url('disbursement', ['id' => $x['id']])) ?>">Open</a></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
  <h2>Given conforme, not yet liquidated</h2>
  <?php foreach ($ready as $x): ?>
    <div class="row-item"><div><a href="<?= e(url('disbursement', ['id' => $x['id']])) ?>"><?= e($x['request_no']) ?></a> · <?= e($x['purpose']) ?></div>
      <div class="right"><?= e(money($x['amount_c'])) ?> <span class="tag <?= $x['status'] === 'released' ? 'ok' : 'warn' ?>"><?= $x['status'] === 'released' ? 'Released' : 'Ready to release' ?></span></div></div>
  <?php endforeach; ?>
  <?php if (!$ready): ?><p class="subtle">None.</p><?php endif; ?>
</div>
