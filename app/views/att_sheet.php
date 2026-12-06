<h1><?= e($s['event_name']) ?> <span class="tag <?= $s['status'] === 'closed' ? 'ok' : 'warn' ?>"><?= $s['status'] === 'closed' ? 'Closed' : 'In progress' ?></span></h1>
<p class="sub"><?= e($s['section']) ?> · <?= $s['event_date'] ? e(fmt_date($s['event_date'])) . ' · ' : '' ?>opened by <?= e($s['opened_name']) ?><?= $s['status'] === 'closed' ? ' · closed by ' . e($s['closed_name']) . ' ' . e(fmt_date($s['closed_at'])) : '' ?></p>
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
<form method="post" action="<?= e(url('att_close')) ?>" class="card" data-confirm="Close this attendance? Only the program chair can reopen it.">
  <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
  <h2>Finish</h2>
  <p class="hint">Everyone must be marked first. Check the photos against who is in the room. A closed sheet is the official record.</p>
  <label class="check"><input type="checkbox" name="confirm" value="1" required> I checked this attendance and it is correct.</label>
  <button class="btn" type="submit">Close attendance</button>
</form>
<script src="assets/att.js"></script>
<?php endif; ?>
<?php if ($canReopen): ?>
<form method="post" action="<?= e(url('att_reopen')) ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
  <h2>Reopen for correction</h2>
  <label for="rs">Reason (recorded in the audit log)</label><input id="rs" name="reason" maxlength="255" required>
  <button class="btn alt" type="submit">Reopen</button>
</form>
<?php endif; ?>
