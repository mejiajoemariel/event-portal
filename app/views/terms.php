<h1>Terms and settings</h1>
<div class="card">
  <h2>School terms</h2>
  <div class="scroll"><table>
    <thead><tr><th>Term</th><th>Enrolled</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($terms as $t): ?>
      <tr>
        <td><?= e(term_label($t)) ?></td>
        <td><?= (int)$t['enrolled'] ?></td>
        <td><?= $t['is_current'] ? '<span class="tag ok">Current</span>' : '' ?></td>
        <td><?php if (!$t['is_current']): ?>
          <form method="post" action="<?= e(url('terms')) ?>" class="inline"><?= csrf_field() ?>
            <input type="hidden" name="action" value="make_current"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button class="btn small" type="submit">Make current</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <h2 class="gap">Add a term</h2>
  <form method="post" action="<?= e(url('terms')) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_term">
    <div><label for="school_year">School year</label><input id="school_year" name="school_year" placeholder="2026-2027" maxlength="9" required></div>
    <div><label for="semester">Semester</label>
      <select id="semester" name="semester" required><option>1st Sem</option><option>2nd Sem</option><option>Summer</option></select></div>
    <div class="full"><button class="btn" type="submit">Add term</button></div>
  </form>
  <p class="hint">At the start of a semester: add the term, make it current, then upload that semester's class list. Earlier terms keep all their records.</p>
</div>

<div class="card">
  <h2>System settings</h2>
  <form method="post" action="<?= e(url('terms')) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_settings">
    <div class="full"><label for="org_name">Organization name printed on receipts</label><input id="org_name" name="org_name" maxlength="80" value="<?= e($settings['org_name']) ?>" required></div>
    <div><label for="session_minutes">Sign out after (minutes idle)</label><input id="session_minutes" name="session_minutes" type="number" min="5" max="240" value="<?= e($settings['session_minutes']) ?>" required></div>
    <div><label for="disbursement_threshold">Disbursement threshold (₱)</label><input id="disbursement_threshold" name="disbursement_threshold" type="number" min="1" value="<?= e($settings['disbursement_threshold']) ?>" required></div>
    <label class="check"><input type="checkbox" name="require_turnover" value="1" <?= $settings['require_turnover'] === '1' ? 'checked' : '' ?>> Class collections count in the event fund only after the organization treasurer receives the cash</label>
    <div><label for="due_soon_days">"Due soon" warning (days before deadline)</label><input id="due_soon_days" name="due_soon_days" type="number" min="1" max="60" value="<?= e($settings['due_soon_days']) ?>" required></div>
    <div class="full"><button class="btn" type="submit">Save settings</button></div>
  </form>
  <p class="hint">Disbursements of this amount or more need the program chair, vice governor, and org adviser. Below it, the governor decides.</p>
</div>
