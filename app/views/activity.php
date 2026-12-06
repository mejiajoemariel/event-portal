<h1>Site activity</h1>
<p class="sub">Who is using the portal. "Online now" means active in the last <?= (int)ONLINE_MINUTES ?> minutes. Page views and visitors are counted from <?= $a['since'] ? e(fmt_date($a['since'])) : 'today' ?>. Sign-in counts include earlier days.</p>

<div class="stats">
  <div class="stat"><div class="n"><?= (int)$a['online_count'] ?></div><div class="l">Online now<br><small><?= (int)$a['online_students'] ?> student<?= $a['online_students'] === 1 ? '' : 's' ?></small></div></div>
  <div class="stat"><div class="n"><?= (int)$a['signins_today'] ?></div><div class="l">Sign-ins today<br><small><?= (int)$a['users_today'] ?> different people active</small></div></div>
  <div class="stat"><div class="n"><?= number_format($a['views_today']) ?></div><div class="l">Page views today</div></div>
  <div class="stat"><div class="n"><?= number_format($a['views_all']) ?></div><div class="l">Page views in all<br><small><?= number_format($a['views_week']) ?> in the last 7 days</small></div></div>
</div>

<div class="card">
  <h2>Totals</h2>
  <table class="plain">
    <tr><th></th><th class="num">Today</th><th class="num">7 days</th><th class="num">All time</th></tr>
    <tr><th>Sign-ins</th><td class="num"><?= number_format($a['signins_today']) ?></td><td class="num"><?= number_format($a['signins_week']) ?></td><td class="num"><?= number_format($a['signins_all']) ?></td></tr>
    <tr><th>Different people active</th><td class="num"><?= number_format($a['users_today']) ?></td><td class="num"><?= number_format($a['users_week']) ?></td><td class="num"><?= number_format($a['users_all']) ?></td></tr>
    <tr><th>Page views</th><td class="num"><?= number_format($a['views_today']) ?></td><td class="num"><?= number_format($a['views_week']) ?></td><td class="num"><?= number_format($a['views_all']) ?></td></tr>
  </table>
  <p class="hint"><?= (int)$a['students_in'] ?> of <?= (int)$a['students_total'] ?> student accounts have signed in at least once
    (<?= $a['students_total'] ? (int)round($a['students_in'] * 100 / $a['students_total']) : 0 ?>%).</p>
</div>

<div class="card">
  <h2>Online now</h2>
  <?php if (!$a['online']): ?>
    <p class="subtle">Nobody else is active right now.</p>
  <?php else: ?>
  <div class="scroll"><table class="plain">
    <tr><th>Name</th><th>Role</th><th>Last active</th></tr>
    <?php foreach ($a['online'] as $x): ?>
      <tr><td><?= e($x['full_name']) ?> <small class="subtle"><?= e($x['username']) ?></small></td><td><?= e(role_label($x['role'])) ?></td><td><?= e(date('g:i:s A', strtotime($x['last_seen']))) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php if ($a['online_count'] > count($a['online'])): ?><p class="hint">Showing the 60 most recent of <?= (int)$a['online_count'] ?>.</p><?php endif; ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Last 14 days</h2>
  <div class="scroll"><table class="plain">
    <tr><th>Day</th><th class="num">Sign-ins</th><th class="num">People</th><th class="num">Views</th></tr>
    <?php foreach ($a['days'] as $d => $x): ?>
      <tr><td><?= e(date('D M j', strtotime($d))) ?></td><td class="num"><?= (int)$x['signins'] ?></td><td class="num"><?= (int)$x['users'] ?></td><td class="num"><?= number_format($x['views']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <p class="hint">No IP addresses are stored for these counts.</p>
</div>
