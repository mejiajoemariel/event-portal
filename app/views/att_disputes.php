<h1>Attendance reports from students</h1>
<p class="sub">A student can report their own mark within <?= ATT_DISPUTE_HOURS ?> hours. Check the group photo, then accept or reject.</p>
<p>
  <a class="btn small <?= $show === 'open' ? '' : 'alt' ?>" href="<?= e(url('att_disputes')) ?>">Waiting</a>
  <a class="btn small <?= $show === 'all' ? '' : 'alt' ?>" href="<?= e(url('att_disputes', ['show' => 'all'])) ?>">All</a>
</p>
<?php if (!$rows): ?><div class="flash info"><?= $show === 'open' ? 'No reports waiting.' : 'No reports yet.' ?></div><?php endif; ?>
<?php foreach ($rows as $d): ?>
<div class="card">
  <div class="row-item">
    <span class="nm"><?= avatar(['sid' => $d['sid'], 'first' => $d['firstname'], 'last' => $d['lastname'], 'has_photo' => $d['has_photo']], 56) ?>
      <span><strong><?= e($d['lastname'] . ', ' . $d['firstname']) ?></strong> <small class="subtle"><?= e($d['student_no']) ?> · <?= e($d['section']) ?></small><br>
      <small class="subtle"><?= e($d['act_name'] ? $d['event_name'] . ' – ' . $d['act_name'] . ' · ' . fmt_dt($d['starts_at']) : $d['event_name']) ?> · marked by <?= e((string)$d['marked_by_name']) ?></small></span></span>
    <span class="tag <?= $d['status'] === 'open' ? 'warn' : ($d['status'] === 'accepted' ? 'ok' : 'bad') ?>"><?= $d['status'] === 'open' ? 'Waiting' : ($d['status'] === 'accepted' ? 'Accepted' : 'Rejected') ?></span>
  </div>
  <p>Marked <strong><?= e(isset(ATT_STATUS[$d['current_status'] ?? '']) ? ATT_STATUS[$d['current_status']][0] : 'Not recorded') ?></strong>; the student says it should be <strong><?= e(ATT_STATUS[$d['wanted']][0]) ?></strong>.</p>
  <p class="hint">“<?= e($d['reason']) ?>” · reported <?= e(fmt_dt($d['created_at'])) ?></p>
  <?php if ($d['gphoto']): ?><p><a href="<?= e(url('att_photo', ['id' => $d['sheet_id']])) ?>" target="_blank" rel="noopener">Open the group photo</a></p><?php else: ?><p><span class="tag bad">No group photo</span></p><?php endif; ?>
  <?php if ($d['status'] !== 'open'): ?>
    <p class="subtle">Decided by <?= e((string)$d['resolver']) ?> on <?= e(fmt_dt($d['resolved_at'])) ?><?= $d['resolve_note'] ? ': ' . e($d['resolve_note']) : '' ?></p>
  <?php elseif ($canDecide): ?>
  <form method="post" action="<?= e(url('att_disputes')) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
    <label for="n<?= (int)$d['id'] ?>">Note to the student (required when rejecting)</label><input id="n<?= (int)$d['id'] ?>" name="note" maxlength="255">
    <button class="btn small" type="submit" name="decision" value="accept">Accept: change to <?= e(ATT_STATUS[$d['wanted']][0]) ?></button>
    <button class="btn small alt" type="submit" name="decision" value="reject">Reject</button>
  </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if ($byPres): ?>
<div class="card">
  <h2>Corrections by class president</h2>
  <p class="hint">Accepted reports against each president's sheets. A high number is worth a closer look.</p>
  <?php foreach ($byPres as $b): ?><div class="row-item"><span><?= e($b['full_name']) ?> <small class="subtle"><?= e($b['section']) ?></small></span><strong><?= (int)$b['n'] ?></strong></div><?php endforeach; ?>
</div>
<?php endif; ?>
