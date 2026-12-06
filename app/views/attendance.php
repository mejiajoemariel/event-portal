<h1>Take attendance</h1>
<p class="sub"><?= e(term_label($term)) ?> · <?= e($me['section'] ?? '') ?></p>
<?php if (!$events): ?><div class="flash info">No event is open yet. The program chair or treasurer opens events under Events and fees.</div><?php endif; ?>
<div class="card">
<?php foreach ($events as $ev): ?>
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
