<?php $isAct = (int)$s['activity_id'] > 0; ?>
<h1><?= e(att_title($s)) ?> <span class="tag <?= $s['status'] === 'closed' ? 'ok' : 'warn' ?>"><?= $s['status'] === 'closed' ? 'Closed' : 'In progress' ?></span></h1>
<p class="sub"><?= e($s['section']) ?> · <?php if ($isAct): ?><?= e(fmt_dt($s['act_starts'])) ?> · <?= e($s['act_venue']) ?> · <?php elseif ($s['event_date']): ?><?= e(fmt_date($s['event_date'])) ?> · <?php endif; ?><?= $isAct ? 'opened automatically at ' . e(fmt_time($s['opened_at'])) : 'opened by ' . e($s['opened_name']) . ' at ' . e(fmt_time($s['opened_at'])) ?><?php if ($s['status'] === 'closed'): ?> · <?= $s['auto_closed'] ? 'closed automatically at ' . e(fmt_time($s['closed_at'])) : 'closed by ' . e((string)$s['closed_name']) . ' at ' . e(fmt_time($s['closed_at'])) ?><?php endif; ?></p>
<?php if ($s['status'] === 'open' && $s['closes_at']): ?>
<div class="flash info timer" data-closes="<?= e((string)strtotime($s['closes_at'])) ?>" data-now="<?= time() ?>">Closes at <?= e(fmt_time($s['closes_at'])) ?> <strong class="left"></strong></div>
<?php endif; ?>
<?php if ($isAct && $s['status'] === 'closed' && $s['auto_closed']): ?><div class="flash info">Time ran out before the class president submitted. Anyone not marked was recorded as Absent.</div><?php endif; ?>
<?php if ($isAct): ?>
<div class="card gphoto">
  <h2>Group photo</h2>
  <?php if ($s['photo_path']): ?>
    <a href="<?= e(url('att_photo', ['id' => $s['id']])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('att_photo', ['id' => $s['id']])) ?>" alt="Group photo of <?= e($s['section']) ?>"></a>
    <p class="hint">Uploaded at <?= e(fmt_time($s['photo_at'])) ?>.<?= $canMark ? ' You can replace it while the attendance is open.' : '' ?></p>
  <?php elseif (!$canMark): ?>
    <p><span class="tag bad">No group photo</span></p>
  <?php endif; ?>
  <?php if ($canMark): ?>
  <form method="post" action="<?= e(url('att_photo')) ?>" enctype="multipart/form-data" class="gp-form">
    <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
    <label for="gp" class="btn gp-pick"><?= $s['photo_path'] ? 'Replace the photo' : 'Take or choose the group photo' ?></label>
    <input id="gp" class="gp-file" type="file" name="photo" accept="image/*" required>
    <p class="gp-status" aria-live="polite"></p>
    <button class="btn small alt gp-send" type="submit">Upload photo</button>
  </form>
  <p class="hint">Required before you can submit. Everyone you mark Present or Late should be in the photo. The photo uploads by itself once chosen; wait for "Photo saved".</p>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($s['reopen_count']): ?><div class="flash info">Reopened <?= (int)$s['reopen_count'] ?> time(s). Last reason: <?= e($s['reopen_reason']) ?></div><?php endif; ?>
<div class="sheetbar">
  <div class="acount">
    <?php foreach (ATT_STATUS as $k => [$lbl]): ?><span><span class="lbl"><?= e($lbl) ?></span> <strong id="c-<?= $k ?>"><?= (int)$c[$k] ?></strong></span><?php endforeach; ?>
    <?php if ($canMark): ?><span><span class="lbl">Not marked</span> <strong id="c-unmarked"><?= (int)$c['unmarked'] ?></strong></span><?php endif; ?>
  </div>
</div>
<?php if ($canMark): ?>
<div class="card bar"><div><label for="flt">Find a name</label><input id="flt" type="search" autocomplete="off" placeholder="Type to filter"></div>
  <form method="post" action="<?= e(url('att_all')) ?>" data-confirm="Set every student you have not marked yet to Present?"><?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>"><button class="btn small alt" type="submit">Mark all unmarked as Present</button></form>
</div>
<?php endif; ?>
<div class="card" id="arows">
<?php foreach ($roster as $r): $st = $r['status'] ?? 'unmarked'; ?>
  <div class="arow a-<?= e($st) ?>" data-name="<?= e(mb_strtolower($r['lastname'] . ' ' . $r['firstname'] . ' ' . $r['student_no'])) ?>">
    <span class="nm"><?= avatar(['sid' => $r['sid'], 'first' => $r['firstname'], 'last' => $r['lastname'], 'has_photo' => $r['has_photo']]) ?>
      <span><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong><br><small class="subtle"><?= e($r['student_no']) ?></small></span></span>
    <?php if ($canMark): ?>
      <span class="astats">
      <?php foreach (['present' => 'P', 'late' => 'L', 'absent' => 'A'] as $k => $short): ?>
        <form method="post" action="<?= e(url('att_mark')) ?>" class="astat"><?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>"><input type="hidden" name="enrollment" value="<?= (int)$r['eid'] ?>"><input type="hidden" name="status" value="<?= $k ?>">
          <button type="submit" data-s="<?= $k ?>" class="<?= $st === $k ? 'on' : '' ?>" aria-label="<?= e(ATT_STATUS[$k][0] . ': ' . $r['lastname']) ?>"><?= e(ATT_STATUS[$k][0]) ?></button></form>
      <?php endforeach; ?>
        <button type="button" class="xbtn <?= $st === 'excused' ? 'on' : '' ?>" data-s="excused">Excused</button>
      </span>
      <form method="post" action="<?= e(url('att_mark')) ?>" class="astat xform" <?= $st === 'excused' ? '' : 'hidden' ?>><?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>"><input type="hidden" name="enrollment" value="<?= (int)$r['eid'] ?>"><input type="hidden" name="status" value="excused">
        <input name="note" value="<?= e((string)$r['note']) ?>" placeholder="Reason (required)" maxlength="160" aria-label="Reason for excuse" required><button class="btn small" type="submit">Save excused</button></form>
      <?php if ($st === 'excused' && $r['note']): ?><small class="subtle xnote">Reason: <?= e($r['note']) ?></small><?php endif; ?>
    <?php else: ?>
      <span class="tag <?= isset(ATT_STATUS[$r['status'] ?? '']) ? e(ATT_STATUS[$r['status']][1]) : 'warn' ?>"><?= isset(ATT_STATUS[$r['status'] ?? '']) ? e(ATT_STATUS[$r['status']][0]) : 'Not marked' ?></span>
      <?php if ($r['note']): ?><small class="subtle"><?= e($r['note']) ?></small><?php endif; ?>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$roster): ?><p class="subtle">No enrolled students in this section.</p><?php endif; ?>
</div>
<?php if ($canMark): ?>
<form method="post" action="<?= e(url('att_close')) ?>" class="card" data-confirm="Submit this attendance? Only the program chair can reopen it.">
  <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
  <h2>Finish</h2>
  <p class="hint">Everyone must be marked first<?= $isAct ? ' and the group photo uploaded' : '' ?>. Check the photos against who is in the room. A closed sheet is the official record.</p>
  <label class="check"><input type="checkbox" name="confirm" value="1" required> I checked this attendance and it is correct.</label>
  <button class="btn" type="submit">Submit attendance</button>
</form>
<?php endif; ?>
<?php if ($canReopen): ?>
<form method="post" action="<?= e(url('att_reopen')) ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
  <h2>Reopen for correction</h2>
  <label for="rs">Reason (recorded in the audit log)</label><input id="rs" name="reason" maxlength="255" required>
  <button class="btn alt" type="submit">Reopen</button>
</form>
<?php endif; ?>
<script src="<?= e(asset('att.js')) ?>"></script>
