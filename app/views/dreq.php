<h1><?= $req ? 'Edit ' . e($req['request_no']) : 'New disbursement request' ?></h1>
<p class="sub"><?= e(term_label($term)) ?> <a class="inline-link" href="<?= e(url('disbursements')) ?>">All requests</a></p>
<?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<?php if ($req): ?><div class="flash info">Saving changes clears any approvals already given, and the request starts again with the right approvers for its amount.</div><?php endif; ?>
<?php if (!$events): ?>
  <div class="card"><p class="subtle">No event has an approved fee yet, so there is no money to spend. The program chair approves fees first.</p></div>
<?php else: ?>
<div class="card">
  <form method="post" action="<?= e(url('dreq', $req ? ['id' => $req['id']] : [])) ?>" class="grid">
    <?= csrf_field() ?>
    <div><label for="event">Event (whose money is spent)</label><select id="event" name="event" required><option value="">Choose an event</option>
      <?php foreach ($events as $x): $f = event_fund((int)$x['id'], $req ? (int)$req['id'] : 0); ?>
        <option value="<?= (int)$x['id'] ?>"<?= (string)$x['id'] === $form['event'] ? ' selected' : '' ?>><?= e($x['name'] . ' (available ' . money(max(0, $f['available'])) . ')') ?></option><?php endforeach; ?></select></div>
    <div><label for="category">Category</label><select id="category" name="category" required><option value="">Choose a category</option>
      <?php foreach (DISB_CATEGORIES as $c): ?><option<?= $c === $form['category'] ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="full"><label for="purpose">Purpose</label><input id="purpose" name="purpose" value="<?= e($form['purpose']) ?>" maxlength="200" required placeholder="e.g. Trophies and medals for Intramurals"></div>
    <div><label for="payee">Pay to</label><input id="payee" name="payee" value="<?= e($form['payee']) ?>" maxlength="120" required placeholder="store, person, or supplier"></div>
    <div><label for="amount">Amount (₱)</label><input id="amount" name="amount" value="<?= e($form['amount']) ?>" inputmode="decimal" required></div>
    <div><label for="kind">Type</label><select id="kind" name="kind">
      <option value="advance"<?= $form['kind'] === 'advance' ? ' selected' : '' ?>>Cash advance (spend after release)</option>
      <option value="reimbursement"<?= $form['kind'] === 'reimbursement' ? ' selected' : '' ?>>Reimbursement (already spent, receipt required)</option></select></div>
    <div><label for="remarks">Note (optional)</label><input id="remarks" name="remarks" value="<?= e($form['remarks']) ?>" maxlength="255"></div>
    <div class="full"><button class="btn" type="submit"><?= $req ? 'Save changes' : 'Submit request' ?></button></div>
  </form>
  <p class="hint">Below <?= e(money(threshold_c())) ?>, the governor approves it. <?= e(money(threshold_c())) ?> or more needs the program chair, vice governor, and org adviser, all three. Either way, the treasurer gives conforme before any cash is released.
    You can attach quotations or receipts on the next screen.</p>
</div>
<?php endif; ?>
