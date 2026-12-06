<div class="card narrow">
  <h1>System upgrade needed</h1>
  <p>This feature needs a small database update that has not been applied yet.</p>
  <?php if ($isAdmin): ?><p><a class="btn" href="<?= e(url('upgrade')) ?>">Open System upgrade</a></p>
  <?php else: ?><p>Please ask your system administrator to open <strong>System upgrade</strong> from their home page. It takes one click.</p><?php endif; ?>
</div>
