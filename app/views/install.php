<div class="card narrow">
  <h1>First-time setup</h1>
<?php if ($state === 'noschema'): ?>
  <div class="flash error">The database tables are missing. In phpMyAdmin, select your database and import <code>database/schema.sql</code> first, then reload this page.</div>
<?php elseif ($state === 'done'): ?>
  <div class="flash ok">The administrator account was created.</div>
  <p><strong>Important:</strong> delete <code>install.php</code> from the server now, then <a href="<?= e(url('login')) ?>">sign in</a>.</p>
<?php elseif ($state === 'exists'): ?>
  <div class="flash info">Setup was already completed. Delete <code>install.php</code> from the server.</div>
<?php else: ?>
  <p>Create the first administrator account. This page works only once.</p>
  <?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="install.php">
    <?= csrf_field() ?>
    <label for="username">Username</label><input id="username" name="username" value="<?= e($username) ?>" required maxlength="40">
    <label for="full_name">Full name</label><input id="full_name" name="full_name" value="<?= e($full_name) ?>" required maxlength="120">
    <label for="new">Password (at least 10 characters)</label><input id="new" name="new" type="password" autocomplete="new-password" required>
    <label for="confirm">Type the password again</label><input id="confirm" name="confirm" type="password" autocomplete="new-password" required>
    <button class="btn" type="submit">Create administrator</button>
  </form>
<?php endif; ?>
</div>
