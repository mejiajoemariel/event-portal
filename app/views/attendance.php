<h1>Take attendance</h1>
<p class="sub"><?= e(term_label($term)) ?> · <?= e($me['section'] ?? '') ?></p>
<?php if ($acts): ?>
<div class="card">
  <h2>Activities</h2>
  <p class="hint">Open the attendance at the venue. You have <?= ATT_WINDOW_MIN ?> minutes: mark everyone and upload a group photo of the section. Anyone not marked when time runs out is recorded as Absent.</p>
<?php foreach ($acts as $a): ?>
  <div class="row-item">
    <span><strong><?= e($a['name']) ?></strong> <small class="subtle">(<?= e($a['event_name']) ?>)</small><br><small class="subtle"><?= e(fmt_dt($a['starts_at'])) ?> · <?= e($a['venue']) ?></small></span>
    <div class="right">
    <?php if ($a['sheet_id']): $open = $a['sheet_status'] === 'open'; ?>
      <span class="tag <?= $open ? 'warn' : 'ok' ?>"><?= $open ? 'Open until ' . e(fmt_time($a['closes_at'])) : 'Closed' ?></span>
      <a class="btn small" href="<?= e(url('att_sheet', ['id' => $a['sheet_id']])) ?>"><?= $open ? 'Continue' : 'View' ?></a>
    <?php elseif (!$a['can_open']): ?>
      <span class="subtle"><?= e($a['why']) ?></span>
    <?php else: ?>
      <form method="post" action="<?= e(url('attendance')) ?>" data-confirm="Start the <?= ATT_WINDOW_MIN ?>-minute attendance for <?= e($a['name']) ?> now? The timer cannot be paused."><?= csrf_field() ?><input type="hidden" name="activity" value="<?= (int)$a['id'] ?>"><button class="btn small" type="submit">Start attendance</button></form>
    <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php $plain = array_filter($events, static fn($ev) => !(int)$ev['acts']); ?>
<?php if (!$acts && !$plain): ?><div class="flash info">No event or activity is open yet. The program chair adds activities under Activities.</div><?php endif; ?>
<?php if ($plain): ?>
<div class="card">
  <h2>Events</h2>
<?php foreach ($plain as $ev): ?>
  <div class="row-item">
    <span><strong><?= e($ev['name']) ?></strong><br><small class="subtle"><?= $ev['event_date'] ? e(fmt_date($ev['event_date'])) : 'No date set' ?></small></span>
    <div class="right">
    <?php if ($ev['sheet_id']): ?>
      <span class="tag <?= $ev['sheet_status'] === 'closed' ? 'ok' : 'warn' ?>"><?= $ev['sheet_status'] === 'closed' ? 'Closed' : 'In progress' ?></span>
      <a class="btn small" href="<?= e(url('att_sheet', ['id' => $ev['sheet_id']])) ?>"><?= $ev['sheet_status'] === 'closed' ? 'View' : 'Continue' ?></a>
    <?php elseif ($ev['event_date'] !== null && $ev['event_date'] > date('Y-m-d')): ?>
      <span class="subtle">Opens on the event day</span>
    <?php else: ?>
      <form method="post" action="<?= e(url('attendance')) ?>"><?= csrf_field() ?><input type="hidden" name="event" value="<?= (int)$ev['id'] ?>"><button class="btn small" type="submit">Start attendance</button></form>
    <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<script src="assets/att.js"></script>
