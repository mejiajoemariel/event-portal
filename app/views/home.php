<?php if (email_ready() && empty($u['email_verified_at']) && empty($u['preview'])): ?>
<div class="flash info">Add your email so you can reset your password yourself if you forget it. <a href="<?= e(url('myemail')) ?>">Add my email</a></div>
<?php endif; ?>
<h1>Welcome, <?= e($u['full_name']) ?></h1>
<p class="sub"><?= e(role_label($u['role'])) ?><?= in_array($u['role'], ['class_officer', 'class_treasurer'], true) && $u['section'] ? ' · ' . e($u['section']) : '' ?></p>
<?php if (!empty($sum)): ?>
<div class="kpis">
  <div class="kpi"><span class="lbl">I have paid</span><strong><?= e(money($sum['paid'])) ?></strong></div>
  <div class="kpi <?= $sum['balance'] > 0 ? 'bad' : 'good' ?>"><span class="lbl">My balance</span><strong><?= e(money(max(0, $sum['balance']))) ?></strong>
    <small><?= $sum['next'] ? 'Next: ' . e(money($sum['next']['amount'])) . ' by ' . e(fmt_date($sum['next']['due'])) : 'All paid' ?></small></div>
</div>
<?php endif; ?>
<div class="tiles">
<?php foreach ($menu as [$label, $page, $phase]): ?>
  <?php if ($page): ?>
    <a class="tile" href="<?= e(url($page)) ?>"><strong><?= e($label) ?></strong><?php if (!empty($counts[$page])): ?><span class="badge"><?= (int)$counts[$page] ?> waiting</span><?php endif; ?></a>
  <?php else: ?>
    <div class="tile off"><strong><?= e($label) ?></strong><small>Coming in Phase <?= (int)$phase ?></small></div>
  <?php endif; ?>
<?php endforeach; ?>
</div>
