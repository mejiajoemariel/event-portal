<h1><?= $student ? e($student['lastname'] . ', ' . $student['firstname']) : 'Add one student' ?></h1>
<p class="sub"><?= $student ? e($student['student_no']) . ' · ' : '' ?><?= e(term_label($term)) ?>
  <a class="inline-link" href="<?= e(url('students')) ?>">Back to the list</a></p>
<?php foreach ($errors as $er): ?><div class="flash error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<?php if ($student && !$enr): ?><div class="flash info">This student is not enrolled in <?= e(term_label($term)) ?>. Choose a section and save to enroll them.</div><?php endif; ?>

<div class="card">
  <h2>Details</h2>
  <form method="post" action="<?= e(url('student', $student ? ['id' => $student['id']] : [])) ?>" class="grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div><label for="student_no">Student no.</label><input id="student_no" name="student_no" value="<?= e($form['student_no']) ?>" maxlength="30" required<?= $student ? ' readonly' : '' ?>></div>
    <div><label for="lastname">Last name</label><input id="lastname" name="lastname" value="<?= e($form['lastname']) ?>" maxlength="80" required></div>
    <div><label for="firstname">First name</label><input id="firstname" name="firstname" value="<?= e($form['firstname']) ?>" maxlength="80" required></div>
    <div><label for="middlename">Middle name</label><input id="middlename" name="middlename" value="<?= e($form['middlename']) ?>" maxlength="80"></div>
    <div><label for="course">Course</label><input id="course" name="course" value="<?= e($form['course']) ?>" maxlength="60" required></div>
    <div><label for="section">Section</label><input id="section" name="section" value="<?= e($form['section']) ?>" maxlength="40" placeholder="e.g. BSCS 1-A" required></div>
    <div><label for="birthday">Birthday</label><input id="birthday" name="birthday" type="date" value="<?= e($form['birthday']) ?>"></div>
    <div><label for="address">Address</label><input id="address" name="address" value="<?= e($form['address']) ?>" maxlength="255"></div>
    <div class="full"><button class="btn" type="submit"><?= $student ? 'Save changes' : 'Add student' ?></button></div>
  </form>
  <?php if (!$student): ?><p class="hint">A login is created automatically. The username is the student no. and the first password is the birthday written as YYYYMMDD (for example 20070314). Without a birthday, a random one-time password is shown instead.</p><?php endif; ?>
</div>

<?php if ($student): ?>
<div class="card">
  <h2>Photo</h2>
  <div class="who-line"><?= avatar(['sid' => $student['id'], 'first' => $student['firstname'], 'last' => $student['lastname'], 'has_photo' => !empty($student['photo_path'])], 72) ?>
    <span><?= $student['photo_path'] ? '<span class="tag ok">Added by the student</span>' : '<span class="tag warn">Not uploaded yet</span>' ?></span></div>
  <?php if ($student['photo_path']): ?>
  <form method="post" action="<?= e(url('student', ['id' => $student['id']])) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="photo_reset">
    <button class="btn small alt" type="submit">Remove photo</button>
  </form>
  <p class="hint">Use this if the photo is wrong or inappropriate, or if the student asks for it to be removed. They will be asked for a new one at their next sign-in.</p>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Login</h2>
  <p><?php if (!$acct): ?><span class="tag warn">No login yet</span>
     <?php elseif (!$acct['is_active']): ?><span class="tag bad">Switched off</span>
     <?php elseif ($acct['must_change_password']): ?><span class="tag warn">First password not changed yet</span>
     <?php else: ?><span class="tag ok">Active</span><?php endif; ?>
     <?php if ($acct && $acct['last_login']): ?> <span class="subtle">Last sign-in <?= e(date('M j, Y g:i A', strtotime($acct['last_login']))) ?></span><?php endif; ?></p>
  <form method="post" action="<?= e(url('student', ['id' => $student['id']])) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="reset_pw">
    <button class="btn small" type="submit"><?= $acct ? 'Reset password' : 'Create login' ?></button>
  </form>
  <p class="hint">Shows a new one-time password once. The student must change it at first sign-in.</p>
</div>

<?php if ($enr): ?>
<div class="card">
  <h2>Enrollment status</h2>
  <?php if ($enr['status'] === 'enrolled'): ?>
    <form method="post" action="<?= e(url('student', ['id' => $student['id']])) ?>" class="row-actions">
      <?= csrf_field() ?><input type="hidden" name="action" value="withdraw">
      <div><label for="reason">Reason for withdrawal</label>
        <select id="reason" name="reason"><?php foreach ($reasons as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select></div>
      <button class="btn small alt" type="submit">Withdraw student</button>
    </form>
    <p class="hint">Payments already made stay on record. The student is removed from targets and unpaid lists, and their login is switched off.</p>
  <?php else: ?>
    <p><span class="tag bad">Withdrawn</span> <?= e((string)$enr['withdrawn_reason']) ?><?= $enr['withdrawn_at'] ? ' · ' . e(date('M j, Y', strtotime($enr['withdrawn_at']))) : '' ?></p>
    <form method="post" action="<?= e(url('student', ['id' => $student['id']])) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="reinstate">
      <button class="btn small" type="submit">Reinstate student</button>
    </form>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>
