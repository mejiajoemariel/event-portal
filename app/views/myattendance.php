<h1>My attendance</h1>
<p class="sub"><?= e(term_label($term)) ?> · Shown once your class president submits the attendance.</p>
<?php if (!$rows): ?><div class="flash info">No attendance has been recorded for your section yet.</div><?php else: ?>
<div class="kpis">
  <?php foreach (ATT_STATUS as $k => [$lbl]): ?><div class="kpi"><span class="lbl"><?= e($lbl) ?></span><strong><?= (int)$c[$k] ?></strong></div><?php endforeach; ?>
</div>
<div class="card">
<?php foreach ($rows as $r): $ok = isset(ATT_STATUS[$r['status'] ?? '']); ?>
  <div class="row-item"><span><strong><?= e($r['act_name'] ? $r['act_name'] : $r['name']) ?></strong><?php if ($r['act_name']): ?> <small class="subtle">(<?= e($r['name']) ?>)</small><?php endif; ?><br>
      <small class="subtle"><?= $r['act_name'] ? e(fmt_dt($r['starts_at'])) . ' · ' . e($r['venue']) : ($r['event_date'] ? e(fmt_date($r['event_date'])) : '') ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></small>
      <?php if ($r['dispute'] === 'open'): ?><br><small class="note">You reported this mark (should be <?= e(ATT_STATUS[$r['wanted']][0]) ?>). Waiting for the program chair.</small>
      <?php elseif ($r['dispute'] === 'accepted'): ?><br><small class="subtle">Corrected after your report.<?= $r['resolve_note'] ? ' ' . e($r['resolve_note']) : '' ?></small>
      <?php elseif ($r['dispute'] === 'rejected'): ?><br><small class="problem">Your report was not accepted.<?= $r['resolve_note'] ? ' ' . e($r['resolve_note']) : '' ?></small><?php endif; ?></span>
    <span class="right"><span class="tag <?= $ok ? e(ATT_STATUS[$r['status']][1]) : 'warn' ?>"><?= $ok ? e(ATT_STATUS[$r['status']][0]) : 'Not recorded' ?></span>
      <?php if ($r['can_dispute']): ?><a class="btn small alt" href="<?= e(url('att_dispute', ['sheet' => $r['sheet_id']])) ?>">Wrong?</a><?php endif; ?></span></div>
<?php endforeach; ?>
</div>
<p class="hint">If a mark is wrong, press <strong>Wrong?</strong> within <?= ATT_DISPUTE_HOURS ?> hours after the attendance was submitted. The program chair reviews it. Your class president is not told who reported.</p>
<?php endif; ?>
