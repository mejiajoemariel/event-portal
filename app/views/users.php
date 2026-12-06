<h1>Users and roles</h1>
<div class="card">
  <h2>Add an officer or staff account</h2>
  <form method="post" action="<?= e(url('users')) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div><label for="username">Username</label><input id="username" name="username" required maxlength="40"></div>
    <div><label for="full_name">Full name</label><input id="full_name" name="full_name" required maxlength="120"></div>
    <div><label for="role">Role</label>
      <select id="role" name="role" required>
        <option value="">Choose a role</option>
        <?php foreach ($roleChoices as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="section">Section (class presidents and advisers only)</label><input id="section" name="section" maxlength="40" placeholder="e.g. BSCS 1-A"></div>
    <div class="full"><button class="btn" type="submit">Create account</button></div>
  </form>
  <p class="hint">A temporary password is shown once. The person must set their own at first sign-in. Student accounts are created with the class list import (Phase 2).</p>
</div>

<div class="card">
  <h2>All accounts (<?= count($users) ?>)</h2>
  <div class="scroll">
  <table>
    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $x): ?>
      <tr>
        <td><?= e($x['full_name']) ?></td>
        <td><?= e($x['username']) ?></td>
        <td><?= e(role_label($x['role'])) ?><?= $x['section'] ? '<br><small>' . e($x['section']) . '</small>' : '' ?></td>
        <td>
          <?php if (!$x['is_active']): ?><span class="tag bad">Inactive</span>
          <?php elseif ($x['locked_until'] && strtotime($x['locked_until']) > time()): ?><span class="tag warn">Locked</span>
          <?php elseif ($x['must_change_password']): ?><span class="tag warn">New password pending</span>
          <?php else: ?><span class="tag ok">Active</span><?php endif; ?>
        </td>
        <td><?= $x['last_login'] ? e(date('M j, Y g:i A', strtotime($x['last_login']))) : 'Never' ?></td>
        <td class="actions">
          <?php if ($x['id'] != $me['id']): ?>
          <form method="post" action="<?= e(url('users')) ?>" class="inline"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="action" value="reset">
            <button class="btn small" type="submit">Reset password</button></form>
          <form method="post" action="<?= e(url('users')) ?>" class="inline"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="action" value="toggle">
            <button class="btn small alt" type="submit"><?= $x['is_active'] ? 'Deactivate' : 'Reactivate' ?></button></form>
          <?php else: ?><small>This is you</small><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
