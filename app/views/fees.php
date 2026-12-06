<h1>Approve fees</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<div class="card">
  <h2>Waiting for approval (<?= count($pending) ?>)</h2>
  <?php foreach ($pending as $x): ?>
    <div class="row-item">
      <div><strong><?= e($x['name']) ?></strong> <span class="subtle"><?= e(fmt_date($x['event_date'])) ?></span><br>
        <?= e(money(dbc((string)$x['amount']))) ?> per student in <?= (int)$x['parts'] ?> installment<?= (int)$x['parts'] === 1 ? '' : 's' ?></div>
      <a class="btn small" href="<?= e(url('event', ['id' => $x['id']])) ?>">Review</a>
    </div>
  <?php endforeach; ?>
  <?php if (!$pending): ?><p class="subtle">Nothing is waiting for approval.</p><?php endif; ?>
</div>
<?php if ($nofee): ?>
<div class="card">
  <h2>Events without a fee</h2>
  <?php foreach ($nofee as $x): ?><p><a href="<?= e(url('event', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a></p><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
  <h2>Approved fees</h2>
  <div class="scroll"><table>
    <thead><tr><th>Event</th><th>Fee</th><th>Approved by</th><th>On</th></tr></thead>
    <tbody>
    <?php foreach ($approved as $x): ?>
      <tr><td><a href="<?= e(url('event', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a></td><td><?= e(money(dbc((string)$x['amount']))) ?></td>
          <td><?= e((string)$x['approver']) ?></td><td><?= e(fmt_date($x['approved_at'])) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$approved): ?><tr><td colspan="4">No approved fees yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
