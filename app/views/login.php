<div class="card narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('login')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <label for="username">Username or student no.</label>
    <input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="btn" type="submit">Sign in</button>
  </form>
  <p class="hint"><a href="<?= e(url('forgot')) ?>">Forgot your password?</a></p>
  <p class="hint"><a href="<?= e(url('privacy')) ?>">Privacy notice</a></p>
</div>
