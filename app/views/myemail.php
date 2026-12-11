<div class="card narrow">
  <h1>My email</h1>
  <p class="sub">Used to send you a link when you forget your password.</p>
  <?php if ($me['email'] && $me['email_verified_at']): ?>
    <p>Your email: <strong><?= e($me['email']) ?></strong> <span class="tag ok">Confirmed</span></p>
  <?php else: ?>
    <div class="flash info">You have no confirmed email yet. Without one, only the administrator can reset your password.</div>
  <?php endif; ?>
  <?php if ($pending): ?><p class="hint">Waiting for confirmation: <?= e($pending['email']) ?>. Open the link we sent (check Spam too).</p><?php endif; ?>
  <form method="post" action="<?= e(url('myemail')) ?>">
    <?= csrf_field() ?>
    <label for="em"><?= $me['email_verified_at'] ? 'Change to a new email' : 'Your email' ?></label>
    <input id="em" name="email" type="email" maxlength="190" autocomplete="email" required placeholder="name@gmail.com">
    <button class="btn" type="submit">Send confirmation link</button>
  </form>
  <?php if ($me['email']): ?>
  <form method="post" action="<?= e(url('myemail')) ?>" data-confirm="Remove your email? You will not be able to reset your password yourself."><?= csrf_field() ?><input type="hidden" name="action" value="remove"><button class="btn small alt" type="submit">Remove my email</button></form>
  <?php endif; ?>
  <p class="hint">Use an email only you can open. Your current email stays until the new one is confirmed.</p>
</div>
<script src="<?= e(asset('att.js')) ?>"></script>
