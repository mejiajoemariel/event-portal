<div class="card narrow">
  <h1>Choose a new password</h1>
  <p class="sub">Account: <strong><?= e($tk['username']) ?></strong></p>
  <?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('reset')) ?>">
    <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
    <input type="text" name="username" value="<?= e($tk['username']) ?>" autocomplete="username" hidden>
    <label for="new">New password (at least <?= (int)cfg('security', 'min_password') ?> characters)</label>
    <input id="new" name="new" type="password" autocomplete="new-password" required>
    <label for="confirm">Type the new password again</label>
    <input id="confirm" name="confirm" type="password" autocomplete="new-password" required>
    <button class="btn" type="submit">Save new password</button>
  </form>
</div>
