<div class="card narrow">
  <h1><?= $forced ? 'Set a new password' : 'Change password' ?></h1>
  <?php if ($forced): ?><p>For your security, choose your own password before you continue.</p><?php endif; ?>
  <?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('password')) ?>">
    <?= csrf_field() ?>
    <label for="current"><?= $forced ? 'Temporary password' : 'Current password' ?></label>
    <input id="current" name="current" type="password" autocomplete="current-password" required>
    <label for="new">New password (at least <?= (int)cfg('security', 'min_password') ?> characters)</label>
    <input id="new" name="new" type="password" autocomplete="new-password" required>
    <label for="confirm">Type the new password again</label>
    <input id="confirm" name="confirm" type="password" autocomplete="new-password" required>
    <button class="btn" type="submit">Save password</button>
  </form>
</div>
