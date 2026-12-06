<h1><?= e($ev['name']) ?></h1>
<p class="sub"><?= e(fmt_date($ev['event_date'])) ?><?= $ev['event_date'] ? ' · ' : '' ?>
  <?= $ev['status'] === 'open' ? '<span class="tag ok">Open</span>' : ($ev['status'] === 'closed' ? '<span class="tag info">Closed</span>' : '<span class="tag warn">Draft</span>') ?>
  <a class="inline-link" href="<?= e(url('events')) ?>">All events</a></p>
<?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>

<?php if ($editable): ?>
<div class="card">
  <h2>Event details</h2>
  <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_event">
    <div><label for="name">Event name</label><input id="name" name="name" value="<?= e($ev['name']) ?>" maxlength="120" required></div>
    <div><label for="event_date">Date</label><input id="event_date" name="event_date" type="date" value="<?= e((string)$ev['event_date']) ?>"></div>
    <div class="full"><button class="btn small" type="submit">Save details</button></div>
  </form>
  <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>" class="gap">
    <?= csrf_field() ?><input type="hidden" name="action" value="set_status">
    <?php if ($ev['status'] !== 'open'): ?><button class="btn small" type="submit" name="to" value="open"><?= $ev['status'] === 'closed' ? 'Reopen event' : 'Open event' ?></button>
    <?php else: ?><button class="btn small alt" type="submit" name="to" value="closed">Close event</button><?php endif; ?>
    <span class="hint">Payments can be recorded only while the event is open and its fee is approved.</span>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2>Fee and installments</h2>
<?php if ($fee && $fee['status'] === 'approved'): ?>
  <p><span class="tag ok">Approved</span> <strong><?= e(money(dbc((string)$fee['amount']))) ?></strong> per student, the same for everyone.</p>
  <div class="scroll"><table>
    <thead><tr><th>Installment</th><th>Deadline</th><th>Amount</th></tr></thead>
    <tbody><?php foreach ($inst as $r): ?><tr><td><?= e($r['label']) ?></td><td><?= e(fmt_date($r['due_date'])) ?></td><td><?= e(money($r['amount_c'])) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php if ($stats): $t = (int)$stats['target_c']; $c = (int)$stats['collected_c']; ?>
    <div class="stats gap">
      <span class="tag info"><?= (int)$stats['charged'] ?> students charged</span>
      <span class="tag info">Target <?= e(money($t)) ?></span>
      <span class="tag ok">Collected <?= e(money($c)) ?></span>
      <span class="tag <?= $t - $c > 0 ? 'warn' : 'ok' ?>">Outstanding <?= e(money(max(0, $t - $c))) ?></span>
    </div>
  <?php endif; ?>
  <?php if ($canApprove): ?>
    <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="revert">
      <button class="btn small alt" type="submit">Send back for changes</button>
      <span class="hint">Possible only while no payment has been recorded for this fee.</span>
    </form>
  <?php endif; ?>
<?php elseif ($editable): ?>
  <p class="hint">The fee is the same for every student. Split it into installments, each with a deadline. The program chair approves it before collection starts.</p>
  <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="generate">
    <div><label for="g_amount">Fee (₱)</label><input id="g_amount" name="amount" value="<?= e($feeForm['amount']) ?>" inputmode="decimal" required></div>
    <div><label for="g_n">Number of installments</label><input id="g_n" name="n" type="number" min="1" max="6" value="3" required></div>
    <div><label for="g_first">First deadline</label><input id="g_first" name="first_due" type="date" required></div>
    <div><label for="g_every">Days between deadlines</label><input id="g_every" name="every" type="number" min="1" max="180" value="30" required></div>
    <div class="full"><button class="btn small alt" type="submit">Fill in an even schedule</button></div>
  </form>

  <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>" class="gap">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_fee">
    <label for="amount">Fee (₱)</label><input id="amount" name="amount" value="<?= e($feeForm['amount']) ?>" inputmode="decimal" required>
    <div class="scroll"><table>
      <thead><tr><th>#</th><th>Name</th><th>Deadline</th><th>Amount (₱)</th></tr></thead>
      <tbody>
      <?php foreach ($feeForm['rows'] as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><input name="label[]" value="<?= e($r['label']) ?>" maxlength="40" aria-label="Installment <?= $i + 1 ?> name"></td>
          <td><input name="due[]" type="date" value="<?= e($r['due']) ?>" aria-label="Installment <?= $i + 1 ?> deadline"></td>
          <td><input name="amt[]" value="<?= e($r['amt']) ?>" inputmode="decimal" aria-label="Installment <?= $i + 1 ?> amount"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint">Leave unused rows empty. The amounts must add up to the fee, and each deadline must be later than the one before.</p>
    <button class="btn" type="submit"><?= $fee ? 'Save changes' : 'Save fee' ?></button>
  </form>

  <?php if ($fee && $inst): ?>
  <div class="gap">
    <h2>Approval</h2>
    <p>Waiting for the program chair. When approved, <strong><?= (int)$enrolled ?> enrolled students</strong> are charged <?= e(money(dbc((string)$fee['amount']))) ?> each (a total of <?= e(money($enrolled * dbc((string)$fee['amount']))) ?>) and the event opens for payments.</p>
    <?php if ($canApprove): ?>
    <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="approve">
      <button class="btn" type="submit">Approve fee</button>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
<?php else: ?>
  <p class="subtle"><?= $fee ? 'This fee is waiting for approval.' : 'No fee has been set for this event.' ?></p>
  <?php if ($fee): ?><div class="scroll"><table><thead><tr><th>Installment</th><th>Deadline</th><th>Amount</th></tr></thead>
    <tbody><?php foreach ($inst as $r): ?><tr><td><?= e($r['label']) ?></td><td><?= e(fmt_date($r['due_date'])) ?></td><td><?= e(money($r['amount_c'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endif; ?>
</div>
