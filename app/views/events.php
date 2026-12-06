<h1>Events and fees</h1>
<p class="sub"><?= e(term_label($term)) ?></p>
<?php if ($canEdit): ?>
<div class="card">
  <h2>New event</h2>
  <form method="post" action="<?= e(url('events')) ?>" class="grid">
    <?= csrf_field() ?>
    <div><label for="name">Event name</label><input id="name" name="name" maxlength="120" required placeholder="e.g. Intramurals 2026"></div>
    <div><label for="event_date">Date (optional)</label><input id="event_date" name="event_date" type="date"></div>
    <div class="full"><button class="btn" type="submit">Create event</button></div>
  </form>
</div>
<?php endif; ?>
<div class="card">
  <h2>This term's events (<?= count($events) ?>)</h2>
  <div class="scroll"><table>
    <thead><tr><th>Event</th><th>Date</th><th>Status</th><th>Fee</th><th>Collected</th></tr></thead>
    <tbody>
    <?php foreach ($events as $x): $target = (int)$x['target_c']; $coll = (int)$x['collected_c']; ?>
      <tr>
        <td><a href="<?= e(url('event', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a></td>
        <td><?= e(fmt_date($x['event_date'])) ?></td>
        <td><?= $x['status'] === 'open' ? '<span class="tag ok">Open</span>' : ($x['status'] === 'closed' ? '<span class="tag info">Closed</span>' : '<span class="tag warn">Draft</span>') ?></td>
        <td><?php if (!$x['fee_id']): ?><span class="subtle">No fee yet</span>
            <?php else: ?><?= e(money(dbc((string)$x['fee_amount']))) ?> <?= $x['fee_status'] === 'approved' ? '<span class="tag ok">Approved</span>' : '<span class="tag warn">Waiting for approval</span>' ?><?php endif; ?></td>
        <td><?php if ($x['fee_status'] === 'approved'): ?>
            <?= e(money($coll)) ?> of <?= e(money($target)) ?> (<?= $target ? (int)round($coll / $target * 100) : 0 ?>%)
            <progress max="<?= max(1, $target) ?>" value="<?= min($coll, max(1, $target)) ?>"></progress><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$events): ?><tr><td colspan="5">No events yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
