<?php
$st = $r['status'];
$role = $me['role'];
$when = static fn(?string $ts): string => $ts ? date('M j, Y g:i A', strtotime($ts)) : '';
$isGov = $role === 'governor';
$unspent = unspent_c($r);
$roleName = ['chair' => 'Program chair', 'vice_president' => 'Vice Governor', 'org_adviser' => 'Org adviser'];
$self = url('disbursement', ['id' => $r['id']]);
?>
<h1><?= e($r['request_no']) ?> <?= disb_tag($r) ?></h1>
<p class="sub"><?= e($r['purpose']) ?> <a class="inline-link" href="<?= e(url('disbursements')) ?>">All requests</a></p>

<?php if (!empty($r['flagged_at'])): ?>
  <div class="flash error" role="alert">Flagged <?= $who['flagged_name'] ? 'by ' . e($who['flagged_name']) : 'by a system check' ?>: <?= e((string)$r['flag_note']) ?>
  <?php if (in_array($role, ['auditor', 'chair'], true)): ?>
    <form method="post" action="<?= e($self) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="unflag"><button class="link" type="submit">Clear the flag</button></form>
  <?php endif; ?></div>
<?php endif; ?>
<?php if ($overBudget > 0): ?><div class="flash info">This request puts <?= e($r['category']) ?> <?= e(money($overBudget)) ?> over its planned budget.</div><?php endif; ?>
<?php if ($st === 'rejected'): ?><div class="flash error" role="alert">Rejected<?= $who['rejected_name'] ? ' by ' . e($who['rejected_name']) : '' ?>: <?= e((string)$r['rejected_reason']) ?></div><?php endif; ?>

<div class="card">
  <h2>Request</h2>
  <table class="plain">
    <tr><th>Event</th><td><?= e($r['event_name']) ?></td></tr>
    <tr><th>Category</th><td><?= e($r['category']) ?></td></tr>
    <tr><th>Pay to</th><td><?= e($r['payee']) ?></td></tr>
    <tr class="total"><th>Amount</th><td><?= e(money($r['amount_c'])) ?></td></tr>
    <tr><th>Type</th><td><?= $r['kind'] === 'reimbursement' ? 'Reimbursement (already spent, receipt required)' : 'Cash advance' ?></td></tr>
    <tr><th>Approval route</th><td><?= $r['route'] === 'full' ? 'Program chair, vice governor, and org adviser (all three), then treasurer conforme' : 'Governor, then treasurer conforme' ?></td></tr>
    <tr><th>Requested by</th><td><?= e($r['requester']) ?>, <?= e($when($r['requested_at'])) ?></td></tr>
    <?php if ($r['remarks']): ?><tr><th>Note</th><td><?= e($r['remarks']) ?></td></tr><?php endif; ?>
  </table>
  <div class="stats gap">
    <span class="tag ok">Event cash in hand <?= e(money($fund['cash'])) ?></span><?php if ($fund['pending_turnover'] > 0): ?><span class="tag warn">Not yet turned over <?= e(money($fund['pending_turnover'])) ?></span><?php endif; ?>
    <span class="tag info">Spent <?= e(money($fund['spent'])) ?></span>
    <span class="tag warn">Promised <?= e(money($fund['promised'])) ?></span>
    <span class="tag <?= $fund['available'] >= 0 ? 'ok' : 'bad' ?>">Available <?= e(money($fund['available'])) ?></span>
  </div>
</div>

<div class="card">
  <h2>Progress</h2>
  <div class="row-item"><span>1. Requested</span><span><?= e($when($r['requested_at'])) ?></span></div>
  <?php if ($r['route'] === 'full'): ?>
    <?php foreach (APPROVER_ROLES as $ar): $a = $ap[$ar] ?? null; ?>
    <div class="row-item"><span>2. <?= e($roleName[$ar]) ?></span>
      <span><?php if (!$a): ?><span class="tag warn">Waiting</span>
        <?php else: ?><span class="tag <?= $a['decision'] === 'approved' ? 'ok' : 'bad' ?>"><?= $a['decision'] === 'approved' ? 'Approved' : 'Rejected' ?></span> <?= e($a['full_name']) ?>, <?= e($when($a['decided_at'])) ?><?= $a['remarks'] ? ' · ' . e($a['remarks']) : '' ?><?php endif; ?></span></div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="row-item"><span>2. Governor</span><span><?= isset($ap['governor']) ? '<span class="tag ok">Approved</span> ' . e($when($ap['governor']['decided_at'])) : '<span class="tag warn">Waiting for the receipt</span>' ?></span></div>
  <?php endif; ?>
  <div class="row-item"><span>3. Treasurer conforme</span><span><?= $r['conforme_at'] ? '<span class="tag ok">Given</span> ' . e($who['conforme_name']) . ', ' . e($when($r['conforme_at'])) : '<span class="tag warn">Waiting</span>' ?></span></div>
  <div class="row-item"><span>4. Funds released</span><span><?= $r['released_at'] ? '<span class="tag ok">Released</span> ' . e($who['released_name']) . ', ' . e($when($r['released_at'])) : '<span class="tag warn">Waiting</span>' ?></span></div>
  <div class="row-item"><span>5. Liquidated</span><span><?php if ($r['liquidated_at']): ?><span class="tag ok">Done</span> spent <?= e(money(dbc((string)$r['liquidated_amount']))) ?>, <?= e($when($r['liquidated_at'])) ?>
      <?php if ($unspent > 0): ?><br><?= $r['returned_at'] ? '<span class="tag ok">' . e(money($unspent)) . ' returned ' . e($when($r['returned_at'])) . '</span>' : '<span class="tag warn">' . e(money($unspent)) . ' still to be returned to the treasurer</span>' ?><?php endif; ?>
      <?= !empty($liq) ? '<br>' . liq_tag($liq) : '' ?>
      <?= $r['liquidation_note'] ? '<br><small class="subtle">' . e($r['liquidation_note']) . '</small>' : '' ?>
      <?php else: ?><span class="tag warn">Waiting</span><?php endif; ?></span></div>
</div>

<div class="card">
  <h2>Receipts and proof (<?= count($atts) ?>)</h2>
  <div class="attgrid">
  <?php foreach ($atts as $a): $isPdf = str_ends_with($a['file_path'], '.pdf'); ?>
    <div class="attitem">
      <a href="<?= e(url('attachment', ['id' => $a['id']])) ?>" target="_blank" rel="noopener">
        <?php if ($isPdf): ?><span class="pdfbox">PDF</span><?php else: ?><img src="<?= e(url('attachment', ['id' => $a['id'], 'raw' => 1])) ?>" alt="Receipt photo" loading="lazy" width="130" height="100"><?php endif; ?></a>
      <span><?= e($a['original_name']) ?><br><small class="subtle">added by <?= e($a['full_name']) ?>, <?= e($when($a['uploaded_at'])) ?></small></span>
      <?php if ($isGov && in_array($st, ['requested', 'rejected'], true)): ?>
      <form method="post" action="<?= e($self) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="remove_att"><input type="hidden" name="att" value="<?= (int)$a['id'] ?>"><button class="btn small alt" type="submit">Remove</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <?php if (!$atts): ?><p class="subtle"><?= $r['kind'] === 'reimbursement' ? 'A receipt is required before this reimbursement can be approved.' : 'No files yet.' ?></p><?php endif; ?>
  <?php if ($isGov && in_array($st, ['requested', 'approved', 'conforme', 'released'], true)): ?>
  <form method="post" action="<?= e($self) ?>" enctype="multipart/form-data" class="row-actions gap">
    <?= csrf_field() ?><input type="hidden" name="action" value="attach">
    <div><label for="file">Add a receipt, quotation, or picture (JPG, PNG, WebP, or PDF, up to 5 MB)</label><input id="file" name="file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
    <button class="btn small" type="submit">Upload</button>
  </form>
  <?php endif; ?>
</div>

<?php if ($canDecide): ?>
<div class="card">
  <h2>Your decision as <?= e($roleName[$role]) ?></h2>
  <form method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?>
    <label for="remarks">Remarks (required if you reject)</label><input id="remarks" name="remarks" maxlength="255">
    <button class="btn" type="submit" name="action" value="approve">Approve</button>
    <button class="btn alt" type="submit" name="action" value="reject">Reject</button>
  </form>
</div>
<?php endif; ?>

<?php if ($role === 'treasurer' && $st === 'approved'): ?>
<div class="card">
  <h2>Treasurer conforme</h2>
  <p>All required approvals are in. By giving conforme you confirm that the cash for this request is available and may leave the fund.</p>
  <form method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?>
    <label for="remarks">Reason (required only if you decline)</label><input id="remarks" name="remarks" maxlength="255">
    <button class="btn" type="submit" name="action" value="conforme">Give conforme</button>
    <button class="btn alt" type="submit" name="action" value="decline">Decline</button>
  </form>
</div>
<?php endif; ?>

<?php if (liq_ready()) { require __DIR__ . '/liq_card.php'; } ?>

<?php if ($role === 'treasurer' && $unspent > 0 && !$r['returned_at'] && (!$liq || $liq['status'] === 'approved')): ?>
<div class="card">
  <h2>Unspent cash</h2>
  <p>Confirm only after you have received <strong><?= e(money($unspent)) ?></strong> back in cash.</p>
  <form method="post" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="confirm_return"><button class="btn" type="submit">I received the cash</button></form>
</div>
<?php endif; ?>

<?php if ($isGov): ?>
  <?php if ($st === 'conforme'): ?>
  <div class="card"><h2>Release the funds</h2>
    <p>The approvals and the treasurer's conforme are complete. Release <strong><?= e(money($r['amount_c'])) ?></strong> to <?= e($r['payee']) ?>.</p>
    <form method="post" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="release"><button class="btn" type="submit">Release funds</button></form></div>
  <?php elseif ($st === 'released' && liq_ready()): ?>
  <div class="card"><h2>Liquidation</h2><p>The Secretary or Vice Governor lists the expenses and receipts in the liquidation report below. The auditor then checks it.</p></div>
  <?php elseif ($st === 'released'): ?>
  <div class="card"><h2>Liquidation</h2>
    <p>After spending, attach the receipts above and report what was actually spent.</p>
    <form method="post" action="<?= e($self) ?>" class="grid">
      <?= csrf_field() ?><input type="hidden" name="action" value="liquidate">
      <div><label for="actual">Amount actually spent (₱)</label><input id="actual" name="actual" inputmode="decimal" value="<?= e(db_amt($r['amount_c'])) ?>"<?= $r['kind'] === 'reimbursement' ? ' readonly' : '' ?>></div>
      <div><label for="remarks">Note (required if less than released)</label><input id="remarks" name="remarks" maxlength="255"></div>
      <div class="full"><button class="btn" type="submit">Submit liquidation</button></div>
    </form>
    <p class="hint">Any unspent cash must be returned to the treasurer, who confirms it.</p></div>
  <?php endif; ?>
  <?php if (in_array($st, ['requested', 'approved', 'rejected'], true)): ?>
  <div class="card"><h2>Change this request</h2>
    <p><a class="btn small" href="<?= e(url('dreq', ['id' => $r['id']])) ?>"><?= $st === 'rejected' ? 'Revise and resubmit' : 'Edit' ?></a>
      <span class="hint">Any change clears the approvals already given.</span></p>
  </div>
  <?php endif; ?>
  <?php if (in_array($st, ['requested', 'approved', 'conforme'], true)): ?>
  <div class="card"><h2>Withdraw</h2>
    <form method="post" action="<?= e($self) ?>" class="row-actions"><?= csrf_field() ?><input type="hidden" name="action" value="withdraw">
      <div><label for="remarks">Reason (optional)</label><input id="remarks" name="remarks" maxlength="255"></div>
      <button class="btn small alt" type="submit">Withdraw request</button></form></div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($role === 'auditor' && empty($r['flagged_at'])): ?>
<div class="card"><h2>Flag for review</h2>
  <form method="post" action="<?= e($self) ?>" class="row-actions"><?= csrf_field() ?><input type="hidden" name="action" value="flag">
    <div><label for="remarks">What looks wrong?</label><input id="remarks" name="remarks" maxlength="255" required></div>
    <button class="btn small alt" type="submit">Add flag</button></form></div>
<?php endif; ?>
