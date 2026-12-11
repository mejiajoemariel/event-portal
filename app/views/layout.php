<?php $u = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' | ' : '') . e((string)cfg('app', 'name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
</head>
<body>
<header class="top">
  <a class="brand" href="<?= e(url('home')) ?>"><?= e((string)cfg('app', 'name')) ?></a>
  <?php if ($u): ?>
  <div class="who">
    <span class="name"><?= e($u['full_name']) ?> <small><?= e(role_label($u['role'])) ?></small></span>
    <?php if (!empty($u['hats'])): ?>
      <form method="post" action="<?= e(url('switch')) ?>" class="inline"><?= csrf_field() ?><button class="link" type="submit"><?= $u['role'] === 'student' ? 'Act as ' . e(POSITIONS[$u['position']['position']][0]) : 'Switch to my student view' ?></button></form>
    <?php endif; ?>
    <?php if (notif_ready()): $nUnread = notif_unread_count((int)$u['id']); ?>
      <a class="bell" href="<?= e(url('notifications')) ?>" aria-label="Notifications<?= $nUnread ? ', ' . $nUnread . ' unread' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <?php if ($nUnread): ?><span class="badge"><?= $nUnread > 99 ? '99+' : (int)$nUnread ?></span><?php endif; ?>
      </a>
    <?php endif; ?>
    <a href="<?= e(url('password')) ?>">Change password</a>
    <a href="<?= e(url('myemail')) ?>">My email</a>
    <form method="post" action="<?= e(url('logout')) ?>" class="inline"><?= csrf_field() ?><button class="link" type="submit">Sign out</button></form>
  </div>
  <?php endif; ?>
</header>
<?php if ($u && !empty($u['preview'])): ?>
<div class="preview-bar noprint" role="status"><span>Preview: <strong><?= e(PREVIEW_ROLES[$u['role']]) ?></strong> of <strong><?= e((string)$u['section']) ?></strong> · read-only, nothing is saved</span>
  <span><a href="<?= e(url('preview')) ?>">Change</a> <form method="post" action="<?= e(url('preview')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="stop"><button class="btn small" type="submit">Exit preview</button></form></span></div>
<?php endif; ?>
<main class="wrap">
<?php foreach (take_flash() as $f): ?>
  <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
<?= $content ?>
</main>
<footer class="wrap noprint"><p class="hint"><a href="<?= e(url('privacy')) ?>">Privacy notice</a></p></footer>
</body>
</html>
