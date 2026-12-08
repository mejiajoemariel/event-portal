<h1>Activities</h1>
<p class="sub"><?= e(term_label($term)) ?> · Attendance opens for every section at the activity's start time and closes by itself <?= ATT_WINDOW_MIN ?> minutes later.</p>
<?php if (!$events): ?><div class="flash info">There is no event yet. Create the event first under Events and fees.</div><?php else: ?>
<form method="get" action="index.php" class="card bar"><input type="hidden" name="p" value="att_activities">
  <div><label for="ev">Event</label><select id="ev" name="event"><?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $ev && (int)$ev['id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?><?= $x['status'] !== 'open' ? ' (' . e($x['status']) . ')' : '' ?></option><?php endforeach; ?></select></div>
  <button class="btn small" type="submit">Show</button></form>
<?php if ($ev): ?>
<div class="card">
  <h2><?= e($ev['name']) ?><?= $ev['status'] !== 'open' ? ' <span class="tag warn">' . e(ucfirst($ev['status'])) . '</span>' : '' ?>: <?= count($acts) ?> activit<?= count($acts) === 1 ? 'y' : 'ies' ?></h2>
  <?php foreach ($acts as $a): ?>
  <div class="row-item">
    <span><strong><?= e($a['name']) ?></strong><br><small class="subtle"><?= e(fmt_dt($a['starts_at'])) ?> · <?= e($a['venue']) ?></small><br>
      <small class="subtle">Attendance: <?= (int)$a['closed'] ?> of <?= $sectionCount ?> sections closed<?= (int)$a['sheets'] > (int)$a['closed'] ? ', ' . ((int)$a['sheets'] - (int)$a['closed']) . ' in progress' : '' ?></small></span>
    <div class="right">
      <a class="btn small alt" href="<?= e(url('att_report', ['event' => $ev['id'], 'activity' => $a['id']])) ?>">Report</a>
      <?php if ($canEdit): ?>
      <a class="btn small alt" href="<?= e(url('att_activities', ['event' => $ev['id'], 'edit' => $a['id']])) ?>">Edit</a>
      <?php if (!(int)$a['sheets']): ?>
      <form method="post" action="<?= e(url('att_activities')) ?>" data-confirm="Delete this activity?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn small danger" type="submit">Delete</button></form>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (!$acts): ?><p class="subtle">No activities yet.<?= $canEdit ? ' Add the first one below.' : '' ?></p><?php endif; ?>
</div>
<?php if ($canEdit): ?>
<div class="card" id="form">
  <h2><?= $edit ? 'Edit activity' : 'Add an activity' ?></h2>
  <form method="post" action="<?= e(url('att_activities')) ?>" class="grid">
    <?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="full"><label for="ae">Event</label><select id="ae" name="event"><?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>" <?= (int)$ev['id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?><?= $x['status'] !== 'open' ? ' (' . e($x['status']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="full"><label for="an">Activity</label><input id="an" name="name" maxlength="100" required placeholder="e.g. Opening parade, Cheer dance, Basketball finals" value="<?= e($edit['name'] ?? '') ?>"></div>
    <div><label for="ad">Date</label><input id="ad" name="date" type="date" required value="<?= e($edit ? date('Y-m-d', strtotime($edit['starts_at'])) : (string)($ev['event_date'] ?? '')) ?>"></div>
    <div><label for="at">Start time</label><input id="at" name="time" type="time" required value="<?= e($edit ? date('H:i', strtotime($edit['starts_at'])) : '') ?>"></div>
    <div class="full"><label for="av">Venue</label><input id="av" name="venue" maxlength="120" required placeholder="e.g. School gymnasium" value="<?= e($edit['venue'] ?? '') ?>"></div>
    <div class="full"><button class="btn" type="submit"><?= $edit ? 'Save changes' : 'Add activity' ?></button>
      <?php if ($edit): ?><a class="btn alt" href="<?= e(url('att_activities', ['event' => $ev['id']])) ?>">Cancel</a><?php endif; ?></div>
  </form>
  <p class="hint">The start time is the attendance time. At that moment attendance opens by itself for all class presidents and stays open for <?= ATT_WINDOW_MIN ?> minutes (for example 8:00 to 8:<?= sprintf('%02d', ATT_WINDOW_MIN) ?> AM). They must mark everyone and upload a group photo. Anyone not marked when it closes is recorded as Absent.</p>
</div>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<script src="<?= e(asset('att.js')) ?>"></script>
