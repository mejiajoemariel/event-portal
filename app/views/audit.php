<h1>Audit log</h1>
<p class="sub">Every sign-in, account change, and (in later phases) every payment, approval, and release is recorded here. Nothing on this page can be edited.</p>
<form method="get" action="index.php" class="filter">
  <input type="hidden" name="p" value="audit">
  <label for="action">Show</label>
  <select id="action" name="action">
    <option value="">All actions</option>
    <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>"<?= $a === $action ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
  </select>
  <button class="btn small" type="submit">Filter</button>
</form>
<div class="card">
  <div class="scroll">
  <table>
    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Item</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('M j, Y g:i:s A', strtotime($r['created_at']))) ?></td>
        <td><?= e($r['username'] ?? 'not signed in') ?></td>
        <td><?= e($r['action']) ?></td>
        <td><?= e(trim(($r['entity'] ?? '') . ' ' . ($r['entity_id'] ?? ''))) ?></td>
        <td><small><?= e((string)$r['detail']) ?></small></td>
        <td><small><?= e((string)$r['ip']) ?></small></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6">No entries yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <p class="pager">
    <?= number_format($total) ?> entries · page <?= (int)$page ?> of <?= (int)$pages ?>
    <?php if ($page > 1): ?> · <a href="<?= e(url('audit', ['action' => $action, 'n' => $page - 1])) ?>">Newer</a><?php endif; ?>
    <?php if ($page < $pages): ?> · <a href="<?= e(url('audit', ['action' => $action, 'n' => $page + 1])) ?>">Older</a><?php endif; ?>
  </p>
</div>
