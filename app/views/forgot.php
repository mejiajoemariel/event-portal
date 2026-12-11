<div class="card narrow">
  <h1>Forgot password</h1>
  <?php if (!$ready): ?>
    <div class="flash info">Password reset by email is not set up yet. Ask your administrator to reset your password.</div>
  <?php elseif ($done): ?>
    <div class="flash ok" role="status">If the account <strong><?= e($username) ?></strong> has a confirmed email, a reset link is on its way. It works for <?= RESET_MINUTES ?> minutes. Check your Spam folder too.</div>
    <p class="hint">No email arrived? Your account may have no confirmed email yet. Ask the administrator to reset your password, then add your email under <strong>My email</strong> after you sign in.</p>
    <p><a class="btn alt" href="<?= e(url('login')) ?>">Back to sign in</a></p>
  <?php else: ?>
    <p class="sub">We will email a reset link to the confirmed email of your account.</p>
    <form method="post" action="<?= e(url('forgot')) ?>">
      <?= csrf_field() ?>
      <label for="username">Username or student no.</label>
      <input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
      <button class="btn" type="submit">Send reset link</button>
    </form>
    <p class="hint"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
  <?php endif; ?>
</div>
