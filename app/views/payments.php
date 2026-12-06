<h1>Payments</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="payments">
  <div><label for="q">Student or receipt no.</label><input id="q" name="q" value="<?= e($qs) ?>"></div>
  <div><label for="event">Event</label><select id="event" name="event"><option value="0">All events</option>
    <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$x['id'] === $evf ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
  <div><label for="status">Show</label><select id="status" name="status">
    <option value="all"<?= $stat === 'all' ? ' selected' : '' ?>>All receipts</option><option value="active"<?= $stat === 'active' ? ' selected' : '' ?>>Valid only</option><option value="void"<?= $stat === 'void' ? ' selected' : '' ?>>Voided only</option></select></div>
  <div><label for="from">From</label><input id="from" name="from" type="date" value="<?= e($from) ?>"></div>
  <div><label for="to">To</label><input id="to" name="to" type="date" value="<?= e($to) ?>"></div>
  <button class="btn small" type="submit">Filter</button>
</form>
<div class="card">
  <div class="stats">
    <span class="tag info"><?= (int)$sum['n'] ?> receipts</span>
    <span class="tag ok">Valid total <?= e(money((int)$sum['c'])) ?></span>
    <?php if ((int)$sum['voids']): ?><span class="tag bad"><?= (int)$sum['voids'] ?> voided</span><?php endif; ?>
  </div>
  <div class="scroll"><table>
    <thead><tr><th>Receipt</th><th>Date</th><th>Student</th><th>Event</th><th>Amount</th><th>Received by</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(url('receipt', ['id' => $r['id']])) ?>"><?= e($r['receipt_no']) ?></a></td>
        <td><?= e(date('M j, Y g:i A', strtotime($r['paid_at']))) ?></td>
        <td><?= e($r['lastname'] . ', ' . $r['firstname']) ?><br><small class="subtle"><?= e($r['student_no'] . ' · ' . $r['section']) ?></small></td>
        <td><?= e((string)$r['event_name']) ?></td>
        <td><?= e(money(dbc((string)$r['amount']))) ?></td>
        <td><?= e($r['received_by_name']) ?></td>
        <td><?= $r['status'] === 'void' ? '<span class="tag bad">Void</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No payments match.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php $pages = max(1, (int)ceil($sum['n'] / $per)); $qq = ['q' => $qs, 'event' => $evf, 'status' => $stat, 'from' => $from, 'to' => $to]; ?>
  <p class="pager">Page <?= (int)$page ?> of <?= (int)$pages ?>
    <?php if ($page > 1): ?> · <a href="<?= e(url('payments', $qq + ['n' => $page - 1])) ?>">Newer</a><?php endif; ?>
    <?php if ($page < $pages): ?> · <a href="<?= e(url('payments', $qq + ['n' => $page + 1])) ?>">Older</a><?php endif; ?></p>
</div>
