<?php
// Liquidation report card. Needs: $r (request), $liq, $liqItems, $liqName, $role, $self.
$editable = in_array($role, LIQ_PREPARERS, true) && liq_editable($liq, $r);
$sum = 0;
foreach ($liqItems as $it) {
    $sum += $it['amount_c'];
}
$noRec = count(array_filter($liqItems, static fn($i) => !$i['attachment_id']));
$showCard = $liq || in_array($r['status'], ['released', 'liquidated'], true);
if (!$showCard) {
    return;
}
?>
<div class="card" id="liquidation">
  <h2>Liquidation report <?= liq_tag($liq) ?></h2>
  <?php if (!$liq && $r['status'] === 'released' && !in_array($role, LIQ_PREPARERS, true)): ?>
    <p>The Secretary or Vice Governor lists what was spent here, with a receipt for each line. The auditor then checks it.</p>
  <?php endif; ?>
  <?php if ($liq && $liq['status'] === 'returned'): ?>
    <div class="flash error" role="alert">The auditor returned this report<?= $liqName['audited'] ? ' (' . e($liqName['audited']) . ')' : '' ?>: <?= e((string)$liq['audit_remarks']) ?></div>
  <?php endif; ?>
  <?php if ($liqItems): ?>
  <div class="scroll"><table class="plain">
    <thead><tr><th>Date of purchase</th><th>Store, invoice no., item and receipt</th><th class="num">Amount paid</th><?php if ($editable): ?><th></th><?php endif; ?></tr></thead>
    <?php foreach ($liqItems as $it): ?>
    <tr>
      <td><?= e(date('M j', strtotime($it['item_date']))) ?></td>
      <td><strong><?= e((string)$it['store_name']) ?></strong><?= $it['invoice_no'] !== null && $it['invoice_no'] !== '' ? ' <small class="subtle">· Inv. No. ' . e($it['invoice_no']) . '</small>' : '' ?><br><?= e($it['description']) ?><br>
        <?php if ($it['attachment_id']): ?><a class="inline-link" href="<?= e(url('attachment', ['id' => $it['attachment_id']])) ?>" target="_blank" rel="noopener"><?php if (!str_ends_with((string)$it['file_path'], '.pdf')): ?><img class="liqthumb" src="<?= e(url('attachment', ['id' => $it['attachment_id'], 'raw' => 1])) ?>" alt="" width="56" height="44" loading="lazy"><br><?php endif; ?>View receipt</a>
        <?php else: ?><span class="tag warn">No receipt</span><?php endif; ?></td>
      <td class="num"><?= e(money($it['amount_c'])) ?></td>
      <?php if ($editable): ?><td>
        <form method="post" action="<?= e($self) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="liq_remove"><input type="hidden" name="item" value="<?= (int)$it['id'] ?>">
          <button class="link" type="submit" aria-label="Remove <?= e($it['description']) ?>">Remove</button></form></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <tr class="total"><th colspan="2">Total spent</th><td class="num"><?= e(money($sum)) ?></td><?php if ($editable): ?><td></td><?php endif; ?></tr>
    <tr><th colspan="2">Released</th><td class="num"><?= e(money($r['amount_c'])) ?></td><?php if ($editable): ?><td></td><?php endif; ?></tr>
    <tr><th colspan="2">Unspent (return it)</th><td class="num"><?= e(money(max(0, $r['amount_c'] - $sum))) ?></td><?php if ($editable): ?><td></td><?php endif; ?></tr>
  </table></div>
  <?php if ($noRec): ?><p class="hint"><?= (int)$noRec ?> line(s) have no receipt. The auditor will look at these closely.</p><?php endif; ?>
  <?php endif; ?>
  <?php if ($liq && $liq['submitted_at']): ?>
    <p class="hint">Prepared by <?= e($liqName['prepared']) ?>, submitted <?= e(date('M j, Y g:i A', strtotime($liq['submitted_at']))) ?><?= (int)$liq['revision'] > 1 ? ', revision ' . (int)$liq['revision'] : '' ?>.
    <?php if ($liq['note']): ?> Note: <?= e($liq['note']) ?><?php endif; ?></p>
  <?php endif; ?>
  <?php if ($liq && $liq['status'] === 'approved'): ?>
    <p class="hint">Approved by <?= e($liqName['audited']) ?>, <?= e(date('M j, Y g:i A', strtotime($liq['audited_at']))) ?>.<?= $liq['audit_remarks'] ? ' ' . e($liq['audit_remarks']) : '' ?></p>
  <?php endif; ?>

  <?php if ($editable): ?>
  <h3>Add an expense</h3>
  <form method="post" action="<?= e($self) ?>" enctype="multipart/form-data" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="liq_add">
    <div><label for="item_date">Date of purchase</label><input id="item_date" name="item_date" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div><label for="store_name">Store name</label><input id="store_name" name="store_name" maxlength="120" autocomplete="off" required></div>
    <div><label for="invoice_no">Receipt / Invoice No.</label><input id="invoice_no" name="invoice_no" maxlength="40" autocomplete="off"></div>
    <div><label for="description">What was bought</label><input id="description" name="description" maxlength="160" required></div>
    <div><label for="amount">Amount paid (₱)</label><input id="amount" name="amount" inputmode="decimal" autocomplete="off" required></div>
    <div><label for="amount2">Type the amount again</label><input id="amount2" name="amount2" inputmode="decimal" autocomplete="off" required></div>
    <div class="full"><label for="file">Receipt (photo or PDF)</label><input id="file" name="file" type="file" accept="image/*,application/pdf" capture="environment"></div>
    <div class="full"><label><input type="checkbox" name="no_receipt" value="1"> No receipt available (the invoice number becomes optional; explain it in the description)</label></div>
    <div class="full"><button class="btn" type="submit">Add expense</button></div>
  </form>
  <?php if ($liqItems): ?>
  <h3>Submit for audit</h3>
  <form method="post" action="<?= e($self) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="liq_submit">
    <div class="full"><label for="remarks">Note<?= $sum < $r['amount_c'] ? ' (required: explain the ' . e(money($r['amount_c'] - $sum)) . ' unspent)' : ' (optional)' ?></label><input id="remarks" name="remarks" maxlength="255"></div>
    <div class="full"><button class="btn" type="submit">Submit to the auditor (<?= e(money($sum)) ?> spent)</button></div>
  </form>
  <?php endif; ?>
  <?php endif; ?>

  <?php if ($role === 'auditor' && $liq && $liq['status'] === 'submitted'): ?>
  <h3>Audit decision</h3>
  <p class="hint">Open each receipt and check that the lines match what was released. Approve only when everything is supported.</p>
  <form method="post" action="<?= e($self) ?>" class="grid">
    <?= csrf_field() ?>
    <div class="full"><label for="remarks2">Remarks (required to return it)</label><input id="remarks2" name="remarks" maxlength="255"></div>
    <div class="full row-actions"><button class="btn" type="submit" name="action" value="liq_approve">Approve</button>
      <button class="btn alt" type="submit" name="action" value="liq_return">Return for correction</button></div>
  </form>
  <?php endif; ?>
</div>
