<?php
$me = require_role(['admin']);
$term = current_term();
$id = (int)($_GET['id'] ?? 0);
$student = $enr = $acct = null;
if ($id) {
    $student = q('SELECT * FROM students WHERE id = ?', [$id])->fetch();
    if (!$student) {
        flash('error', 'Student not found.');
        redirect('students');
    }
    $enr = q('SELECT * FROM enrollments WHERE student_id = ? AND term_id = ?', [$id, $term['id']])->fetch() ?: null;
    $acct = q('SELECT id, is_active, must_change_password, last_login FROM users WHERE student_id = ?', [$id])->fetch() ?: null;
}
$reasons = ['Dropped out', 'Transferred', 'On leave of absence', 'Other'];
$errors = [];
$form = $student ? [
    'student_no' => $student['student_no'], 'lastname' => $student['lastname'], 'firstname' => $student['firstname'],
    'middlename' => $student['middlename'], 'address' => $student['address'], 'course' => $student['course'],
    'section' => $enr['section'] ?? '', 'birthday' => $student['birthday'] ?? '',
] : ['student_no' => '', 'lastname' => '', 'firstname' => '', 'middlename' => '', 'address' => '', 'course' => 'BSCS', 'section' => '', 'birthday' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $raw = $_POST;
        if ($student) {
            $raw['student_no'] = $student['student_no'];           // the student no. never changes
        }
        $v = clean_student_fields($raw);
        $errors = check_student_fields($v);
        [$bday, , $be] = parse_birthday(trim((string)($_POST['birthday'] ?? '')));
        if ($be) {
            $errors[] = $be;
        }
        $form = $v + ['birthday' => (string)($_POST['birthday'] ?? '')];
        $existing = null;
        if (!$errors && !$student) {
            $existing = q('SELECT id FROM students WHERE student_no = ?', [$v['student_no']])->fetch();
            if ($existing && q('SELECT 1 FROM enrollments WHERE student_id = ? AND term_id = ?', [$existing['id'], $term['id']])->fetch()) {
                $errors[] = 'This student no. is already on the ' . term_label($term) . ' list. Find the student in the list and edit that record.';
            }
        }
        if (!$errors) {
            if ($student) {
                q('UPDATE students SET lastname = ?, firstname = ?, middlename = ?, address = ?, course = ?, birthday = ? WHERE id = ?',
                    [$v['lastname'], $v['firstname'], $v['middlename'], $v['address'], $v['course'], $bday, $id]);
                if ($enr) {
                    q('UPDATE enrollments SET section = ? WHERE id = ?', [$v['section'], $enr['id']]);
                } else {
                    q("INSERT INTO enrollments (student_id, term_id, section, status) VALUES (?,?,?, 'enrolled')", [$id, $term['id'], $v['section']]);
                }
                sync_student_fees((int)$term['id']);
                audit((int)$me['id'], 'student_updated', 'student', $id, ['student_no' => $v['student_no'], 'section' => $v['section']]);
                flash('ok', 'Changes saved.');
                redirect('student', ['id' => $id]);
            }
            $msg = '';
            if ($existing) {
                $sid = (int)$existing['id'];
                q('UPDATE students SET lastname = ?, firstname = ?, middlename = ?, address = ?, course = ?, birthday = COALESCE(?, birthday) WHERE id = ?',
                    [$v['lastname'], $v['firstname'], $v['middlename'], $v['address'], $v['course'], $bday, $sid]);
                $msg = 'This student was already in the system and is now enrolled for ' . term_label($term) . '. ';
            } else {
                q('INSERT INTO students (student_no, lastname, firstname, middlename, address, course, birthday) VALUES (?,?,?,?,?,?,?)',
                    [$v['student_no'], $v['lastname'], $v['firstname'], $v['middlename'], $v['address'], $v['course'], $bday]);
                $sid = (int)db()->lastInsertId();
            }
            q("INSERT INTO enrollments (student_id, term_id, section, status) VALUES (?,?,?, 'enrolled')", [$sid, $term['id'], $v['section']]);
            $acc = ensure_student_account($sid, $v['student_no'], $v['firstname'], $v['lastname'], $bday ?? ($existing ? q('SELECT birthday FROM students WHERE id = ?', [$sid])->fetch()['birthday'] : null), true);
            sync_student_fees((int)$term['id']);
            audit((int)$me['id'], 'student_added', 'student', $sid, ['student_no' => $v['student_no'], 'section' => $v['section']]);
            if ($acc['status'] === 'created') {
                $how = $bday ? 'the birthday as YYYYMMDD' : 'a random one';
                $msg .= "Login created. Username: {$v['student_no']}, first password: {$acc['password']} ($how). The student must change it at first sign-in.";
            } elseif ($acc['status'] === 'conflict') {
                $msg .= 'No login was created because the username is already used by another account.';
            }
            flash('ok', trim('Student added. ' . $msg));
            redirect('student', ['id' => $sid]);
        }
    } elseif ($student && $action === 'withdraw' && $enr && $enr['status'] === 'enrolled') {
        $reason = in_array($_POST['reason'] ?? '', $reasons, true) ? (string)$_POST['reason'] : 'Other';
        q("UPDATE enrollments SET status = 'withdrawn', withdrawn_reason = ?, withdrawn_at = ? WHERE id = ?", [$reason, now(), $enr['id']]);
        set_student_login_active($id, false);
        audit((int)$me['id'], 'student_withdrawn', 'student', $id, ['reason' => $reason, 'term' => term_label($term)]);
        flash('ok', 'Student withdrawn. Their payments stay on record, and their login is switched off.');
        redirect('student', ['id' => $id]);
    } elseif ($student && $action === 'reinstate' && $enr && $enr['status'] === 'withdrawn') {
        q("UPDATE enrollments SET status = 'enrolled', withdrawn_reason = NULL, withdrawn_at = NULL WHERE id = ?", [$enr['id']]);
        set_student_login_active($id, true);
        sync_student_fees((int)$term['id']);
        audit((int)$me['id'], 'student_reinstated', 'student', $id, ['term' => term_label($term)]);
        flash('ok', 'Student reinstated.');
        redirect('student', ['id' => $id]);
    } elseif ($student && $action === 'photo_reset') {
        delete_student_photo($student['photo_path']);
        q('UPDATE students SET photo_path = NULL WHERE id = ?', [$id]);
        audit((int)$me['id'], 'photo_removed', 'student', $id, ['student_no' => $student['student_no']]);
        flash('ok', 'The photo was removed. The student must upload a new one at the next sign-in.');
        redirect('student', ['id' => $id]);
    } elseif ($student && $action === 'reset_pw') {
        $pw = reset_student_password($id);
        if ($pw === null) {
            flash('error', 'No login could be created because the username is used by another account.');
        } else {
            audit((int)$me['id'], 'student_password_reset', 'student', $id);
            flash('ok', "New one-time password for {$student['student_no']}: $pw (shown once, the student must change it at first sign-in).");
        }
        redirect('student', ['id' => $id]);
    }
}
render('student', compact('student', 'enr', 'acct', 'term', 'form', 'errors', 'reasons'), $student ? 'Edit student' : 'Add student');
