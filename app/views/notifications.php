<h1>Notifications</h1>
<p class="sub"><?= $unread ? (int)$unread . ' unread. ' : 'You are all caught up. ' ?>A notice clears by itself once the task is done.</p>
<?php if ($unread): ?>
<form method="post" action="<?= e(url('notifications')) ?>" class="inline"><?= csrf_field() ?><button class="btn alt small" type="submit">Mark all as read</button></form>
<?php endif; ?>
<div class="card">
<?php if (!$rows): ?>
  <p class="subtle">Nothing yet. You will see a notice here when something needs you.</p>
<?php else: foreach ($rows as $n): ?>
  <a class="notice<?= $n['read_at'] === null ? ' unread' : '' ?>" href="<?= e(url('notifications', ['go' => $n['id']])) ?>">
    <?= e($n['title']) ?>
    <?php if ($n['body']): ?><small><?= e($n['body']) ?></small><?php endif; ?>
    <small><?= e(date('M j, Y g:i A', strtotime($n['created_at']))) ?><?= $n['read_at'] === null ? '' : ' · read' ?></small>
  </a>
<?php endforeach; endif; ?>
</div>
