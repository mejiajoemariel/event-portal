<h1>Disbursements</h1>
<p class="sub"><?= e(term_label($term)) ?> · released so far <?= e(money($spent)) ?><?= $flagged ? ' · <span class="problem">' . (int)$flagged . ' flagged</span>' : '' ?></p>
<?php if ($me['role'] === 'governor'): ?><p><a class="btn small" href="<?= e(url('dreq')) ?>">New request</a> <a class="btn small alt" href="<?= e(url('budgets')) ?>">Budgets</a></p>
<?php else: ?><p><a class="btn small alt" href="<?= e(url('budgets')) ?>">Budgets and expenses</a></p><?php endif; ?>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="disbursements">
  <div><label for="show">Show</label><select id="show" name="show">
    <?php foreach (['all' => 'All requests', 'open' => 'In progress', 'released' => 'Released, not liquidated', 'liquidated' => 'Liquidated', 'rejected' => 'Rejected or withdrawn', 'flagged' => 'Flagged'] as $k => $l): ?>
      <option value="<?= e($k) ?>"<?= $k === $show ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div><label for="event">Event</label><select id="event" name="event"><option value="0">All events</option>
    <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $eventId ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <div><label for="q">Search</label><input id="q" name="q" value="<?= e($qs) ?>" placeholder="request no., purpose, payee"></div>
  <button class="btn small" type="submit">Filter</button>
</form>
<div class="card">
  <div class="scroll"><table>
    <thead><tr><th>Request</th><th>Event</th><th>Purpose</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $x): ?>
      <tr>
        <td><a href="<?= e(url('disbursement', ['id' => $x['id']])) ?>"><?= e($x['request_no']) ?></a><br><small class="subtle"><?= e(fmt_date(substr($x['requested_at'], 0, 10))) ?></small></td>
        <td><?= e($x['event_name']) ?><br><small class="subtle"><?= e($x['category']) ?></small></td>
        <td><?= e($x['purpose']) ?><br><small class="subtle">to <?= e($x['payee']) ?> · <?= $x['kind'] === 'reimbursement' ? 'reimbursement' : 'cash advance' ?></small></td>
        <td><?= e(money(dbc((string)$x['amount']))) ?><br><small class="subtle"><?= $x['route'] === 'full' ? 'three approvals' : 'governor' ?></small></td>
        <td><?= disb_tag($x) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">No requests match.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php $pages = max(1, (int)ceil($total / $per)); $qq = ['show' => $show, 'event' => $eventId, 'q' => $qs]; ?>
  <p class="pager"><?= (int)$total ?> requests · page <?= (int)$page ?> of <?= (int)$pages ?>
    <?php if ($page > 1): ?> · <a href="<?= e(url('disbursements', $qq + ['n' => $page - 1])) ?>">Newer</a><?php endif; ?>
    <?php if ($page < $pages): ?> · <a href="<?= e(url('disbursements', $qq + ['n' => $page + 1])) ?>">Older</a><?php endif; ?></p>
</div>
