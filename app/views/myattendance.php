<h1>My attendance</h1>
<p class="sub"><?= e(term_label($term)) ?> · Shown once your class officer closes the attendance for an event.</p>
<?php if (!$rows): ?><div class="flash info">No attendance has been closed for your section yet.</div><?php else: ?>
<div class="kpis">
  <?php foreach (ATT_STATUS as $k => [$lbl]): ?><div class="kpi"><span class="lbl"><?= e($lbl) ?></span><strong><?= (int)$c[$k] ?></strong></div><?php endforeach; ?>
</div>
<div class="card">
<?php foreach ($rows as $r): $ok = isset(ATT_STATUS[$r['status'] ?? '']); ?>
  <div class="row-item"><span><strong><?= e($r['name']) ?></strong><br><small class="subtle"><?= $r['event_date'] ? e(fmt_date($r['event_date'])) : '' ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></small></span>
    <span class="tag <?= $ok ? e(ATT_STATUS[$r['status']][1]) : 'warn' ?>"><?= $ok ? e(ATT_STATUS[$r['status']][0]) : 'Not recorded' ?></span></div>
<?php endforeach; ?>
</div>
<p class="hint">If something looks wrong, talk to your class president or adviser. Only the program chair can reopen a closed record.</p>
<?php endif; ?>
