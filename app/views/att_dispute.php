<h1>Report a wrong mark</h1>
<p class="sub"><?= e(att_title($s)) ?> · <?= e($s['section']) ?><?= $s['act_starts'] ? ' · ' . e(fmt_dt($s['act_starts'])) : '' ?></p>
<div class="card">
  <p>Your mark: <span class="tag <?= isset(ATT_STATUS[$mark['status'] ?? '']) ? e(ATT_STATUS[$mark['status']][1]) : 'warn' ?>"><?= isset(ATT_STATUS[$mark['status'] ?? '']) ? e(ATT_STATUS[$mark['status']][0]) : 'Not recorded' ?></span></p>
  <form method="post" action="<?= e(url('att_dispute')) ?>">
    <?= csrf_field() ?><input type="hidden" name="sheet" value="<?= (int)$s['id'] ?>">
    <label for="w">It should be</label>
    <select id="w" name="wanted" required><option value="">Choose</option>
      <?php foreach (ATT_STATUS as $k => [$lbl]): if ($k === $mark['status']) { continue; } ?><option value="<?= $k ?>"><?= e($lbl) ?></option><?php endforeach; ?></select>
    <label for="r">What happened?</label>
    <input id="r" name="reason" maxlength="255" required placeholder="e.g. I was at the gym from 8:00, beside the stage; I am in the group photo">
    <button class="btn" type="submit">Send to the program chair</button>
    <a class="btn alt" href="<?= e(url('myattendance')) ?>">Cancel</a>
  </form>
  <p class="hint">Only the program chair sees this report. You can report each mark once. False reports are recorded in the audit log.</p>
</div>
