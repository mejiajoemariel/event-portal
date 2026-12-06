<?php
$me = require_role(['admin']);
if (!phase6_ready()) {
    render('upgrade_needed', ['isAdmin' => true], 'System upgrade needed');
    exit;
}
$term = current_term();
$tid = (int)$term['id'];

/** Why this student cannot take this position, or null when fine. */
function position_problem(int $tid, array $st, string $pos): ?string
{
    if (!isset(POSITIONS[$pos])) {
        return 'Choose a position.';
    }
    if ($pos === 'secretary' && !liq_ready()) {
        return 'Run the System upgrade first. It adds the Secretary position.';
    }
    if (!$st['uid']) {
        return 'This student has no login yet.';
    }
    if (!$st['is_active']) {
        return 'This student\'s login is deactivated.';
    }
    if (q('SELECT 1 FROM positions WHERE term_id = ? AND student_id = ?', [$tid, $st['sid']])->fetch()) {
        return 'This student already holds a position this term. Remove it first to change it.';
    }
    $scoped = POSITIONS[$pos][1];
    $taken = $scoped
        ? q('SELECT s.firstname, s.lastname FROM positions p JOIN students s ON s.id = p.student_id WHERE p.term_id = ? AND p.position = ? AND p.section = ?', [$tid, $pos, $st['section']])->fetch()
        : q('SELECT s.firstname, s.lastname FROM positions p JOIN students s ON s.id = p.student_id WHERE p.term_id = ? AND p.position = ?', [$tid, $pos])->fetch();
    if ($taken) {
        return POSITIONS[$pos][0] . ($scoped ? ' of ' . $st['section'] : '') . ' is already ' . $taken['firstname'] . ' ' . $taken['lastname'] . '. Remove that assignment first.';
    }
    return null;
}

function position_student(int $tid, int $studentId): ?array
{
    return q("SELECT s.id AS sid, s.student_no, s.firstname, s.lastname, en.section, u.id AS uid, u.is_active
              FROM students s JOIN enrollments en ON en.student_id = s.id AND en.term_id = ? AND en.status = 'enrolled'
              LEFT JOIN users u ON u.student_id = s.id AND u.role = 'student' WHERE s.id = ?", [$tid, $studentId])->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'assign') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('SELECT id FROM terms WHERE id = ? FOR UPDATE', [$tid]);          // serialises assignments so two admins cannot double-book a seat
            $st = position_student($tid, (int)($_POST['student'] ?? 0));
            $pos = (string)($_POST['position'] ?? '');
            $err = $st ? position_problem($tid, $st, $pos) : 'That student is not enrolled this term.';
            if ($err) {
                $pdo->rollBack();
                flash('error', $err);
            } else {
                q('INSERT INTO positions (term_id, student_id, position, section, assigned_by) VALUES (?,?,?,?,?)',
                    [$tid, $st['sid'], $pos, POSITIONS[$pos][1] ? $st['section'] : null, $me['id']]);
                $pdo->commit();
                audit((int)$me['id'], 'position_assigned', 'student', $st['sid'], ['student_no' => $st['student_no'], 'position' => $pos, 'section' => $st['section']]);
                flash('ok', $st['firstname'] . ' ' . $st['lastname'] . ' is now ' . POSITIONS[$pos][0] . '. They use their own account and can switch hats after signing in again.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Assign failed: ' . $e->getMessage());
            flash('error', 'The position could not be saved.');
        }
    } elseif ($action === 'remove') {
        $p = q('SELECT p.*, s.firstname, s.lastname FROM positions p JOIN students s ON s.id = p.student_id WHERE p.id = ? AND p.term_id = ?', [(int)($_POST['id'] ?? 0), $tid])->fetch();
        if (!$p) {
            flash('error', 'Assignment not found.');
        } elseif ($p['position'] === 'class_treasurer' && q("SELECT 1 FROM collection_batches b JOIN users u ON u.student_id = ? AND u.id = b.opened_by WHERE b.status = 'draft' AND b.term_id = ?", [$p['student_id'], $tid])->fetch()) {
            flash('error', 'This class treasurer still has an unfinished collection sheet. Ask them to submit or discard it first.');
        } else {
            q('DELETE FROM positions WHERE id = ?', [$p['id']]);
            audit((int)$me['id'], 'position_removed', 'student', $p['student_id'], ['position' => $p['position'], 'section' => $p['section']]);
            flash('ok', $p['firstname'] . ' ' . $p['lastname'] . ' no longer holds that position.');
        }
    } elseif ($action === 'copy_last') {
        $prev = q('SELECT term_id FROM positions WHERE term_id <> ? ORDER BY term_id DESC LIMIT 1', [$tid])->fetch();
        $n = 0;
        $skipped = 0;
        if ($prev) {
            foreach (q('SELECT * FROM positions WHERE term_id = ?', [$prev['term_id']])->fetchAll() as $old) {
                $st = position_student($tid, (int)$old['student_id']);
                if ($st && !position_problem($tid, $st, $old['position'])) {
                    q('INSERT INTO positions (term_id, student_id, position, section, assigned_by) VALUES (?,?,?,?,?)',
                        [$tid, $st['sid'], $old['position'], POSITIONS[$old['position']][1] ? $st['section'] : null, $me['id']]);
                    $n++;
                } else {
                    $skipped++;
                }
            }
        }
        audit((int)$me['id'], 'positions_copied', 'term', $tid, ['copied' => $n, 'skipped' => $skipped]);
        flash($n ? 'ok' : 'info', "$n position(s) copied from the last term" . ($skipped ? ", $skipped skipped (not enrolled, no login, or seat taken)." : '.'));
    }
    redirect('positions', isset($_POST['q']) && $_POST['q'] !== '' ? ['q' => (string)$_POST['q']] : []);
}

$qs = trim((string)($_GET['q'] ?? ''));
$results = [];
if ($qs !== '') {
    $like = '%' . like_escape($qs) . '%';
    $results = q("SELECT s.id AS sid, s.student_no, s.firstname, s.lastname, en.section, u.id AS uid, u.is_active,
                         (SELECT position FROM positions p WHERE p.student_id = s.id AND p.term_id = en.term_id) AS held
                  FROM students s JOIN enrollments en ON en.student_id = s.id AND en.term_id = ? AND en.status = 'enrolled'
                  LEFT JOIN users u ON u.student_id = s.id AND u.role = 'student'
                  WHERE s.student_no LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR CONCAT(s.lastname, ', ', s.firstname) LIKE ?
                  ORDER BY s.lastname, s.firstname LIMIT 12", [$tid, $like, $like, $like, $like])->fetchAll();
}
$held = q("SELECT p.id, p.position, p.section, s.student_no, s.firstname, s.lastname, en.section AS enrolled_section
           FROM positions p JOIN students s ON s.id = p.student_id LEFT JOIN enrollments en ON en.student_id = s.id AND en.term_id = p.term_id
           WHERE p.term_id = ? ORDER BY FIELD(p.position, 'governor','vice_president','treasurer','auditor','secretary','class_officer','class_treasurer'), p.section, s.lastname", [$tid])->fetchAll();
render('positions', compact('term', 'qs', 'results', 'held'), 'Officer positions');
