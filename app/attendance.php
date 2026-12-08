<?php
declare(strict_types=1);

// Attendance: the class president/adviser marks each student for an event or for one activity of an event;
// a closed sheet is the official record.

const ATT_STATUS = ['present' => ['Present', 'ok'], 'late' => ['Late', 'warn'], 'excused' => ['Excused', 'info'], 'absent' => ['Absent', 'bad']];
const ATT_WINDOW_MIN    = 20;    // an activity's attendance opens at its start time and closes this many minutes later
const ATT_DISPUTE_HOURS = 24;    // a student may report a wrong mark for this long after the sheet closes

/** Closes every activity sheet whose 20 minutes are over. Students not marked by then are recorded as Absent. */
function att_autoclose(): void
{
    $due = q("SELECT id, opened_by, closes_at FROM attendance_sheets WHERE status = 'open' AND closes_at IS NOT NULL AND closes_at <= ?", [now()])->fetchAll();
    foreach ($due as $d) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $s = q("SELECT a.*, ev.term_id FROM attendance_sheets a JOIN events ev ON ev.id = a.event_id WHERE a.id = ? AND a.status = 'open' FOR UPDATE", [$d['id']])->fetch();
            if (!$s) {
                $pdo->rollBack();
                continue;
            }
            $n = q("INSERT INTO attendance_marks (sheet_id, enrollment_id, status, note, marked_by, marked_at)
                    SELECT ?, en.id, 'absent', 'Not marked before the time ran out', ?, ? FROM enrollments en
                    WHERE en.term_id = ? AND en.section = ? AND en.status = 'enrolled'
                      AND NOT EXISTS (SELECT 1 FROM attendance_marks m WHERE m.sheet_id = ? AND m.enrollment_id = en.id)",
                [$s['id'], $s['opened_by'], $s['closes_at'], $s['term_id'], $s['section'], $s['id']])->rowCount();
            q("UPDATE attendance_sheets SET status = 'closed', closed_by = NULL, closed_at = closes_at, auto_closed = 1 WHERE id = ?", [$s['id']]);
            audit(null, 'attendance_auto_closed', 'attendance', $s['id'], ['section' => $s['section'], 'unmarked_set_absent' => $n, 'photo' => $s['photo_path'] ? 'yes' : 'no']);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Attendance auto-close failed: ' . $e->getMessage());
        }
    }
}

function act_load(int $id): ?array
{
    $a = q('SELECT a.*, ev.name AS event_name, ev.term_id, ev.status AS event_status FROM event_activities a JOIN events ev ON ev.id = a.event_id WHERE a.id = ?', [$id])->fetch();
    return $a ?: null;
}

/** Opens the attendance of every activity whose start time has come, for every section, at the same time.
 *  The window is the start time plus 20 minutes; att_autoclose() then closes it. */
function att_autoopen(): void
{
    $due = q("SELECT act.id, act.event_id, act.name, act.starts_at, act.created_by, ev.term_id, ev.name AS event_name
              FROM event_activities act JOIN events ev ON ev.id = act.event_id AND ev.status <> 'closed'
              JOIN terms t ON t.id = ev.term_id AND t.is_current = 1
              WHERE act.starts_at <= ? AND act.starts_at > ? AND EXISTS (SELECT 1 FROM enrollments en WHERE en.term_id = ev.term_id AND en.status = 'enrolled'
                    AND NOT EXISTS (SELECT 1 FROM attendance_sheets s WHERE s.activity_id = act.id AND s.section = en.section))",
        [now(), date('Y-m-d H:i:s', time() - ATT_WINDOW_MIN * 60)])->fetchAll();   // only during the 20 minutes
    foreach ($due as $a) {
        $closes = date('Y-m-d H:i:s', strtotime($a['starts_at']) + ATT_WINDOW_MIN * 60);
        $secs = q("SELECT DISTINCT en.section FROM enrollments en WHERE en.term_id = ? AND en.status = 'enrolled'
                   AND NOT EXISTS (SELECT 1 FROM attendance_sheets s WHERE s.activity_id = ? AND s.section = en.section)", [$a['term_id'], $a['id']])->fetchAll(PDO::FETCH_COLUMN);
        $made = 0;
        foreach ($secs as $sec) {
            try {
                q("INSERT INTO attendance_sheets (event_id, activity_id, section, status, opened_by, opened_at, closes_at) VALUES (?,?,?,'open',?,?,?)",
                    [$a['event_id'], $a['id'], $sec, $a['created_by'], $a['starts_at'], $closes]);
                $made++;
            } catch (Throwable $e) {
                // another request opened it at the same moment
            }
        }
        if ($made && $closes > now()) {
            notify_roles(['class_officer'], 'activity_open', 'activity', (int)$a['id'], 'Attendance is open: ' . $a['name'],
                $a['event_name'] . ' · until ' . fmt_time($closes) . '. Mark your section and upload the group photo.');
        }
        if ($made) {
            audit(null, 'attendance_auto_opened', 'activity', (int)$a['id'], ['activity' => $a['name'], 'sections' => $made, 'closes_at' => $closes]);
        }
    }
}

function fmt_dt(?string $dt): string
{
    return $dt ? date('M j, Y g:i A', strtotime($dt)) : '';
}

function fmt_time(?string $dt): string
{
    return $dt ? date('g:i A', strtotime($dt)) : '';
}

function att_photo_dir(): string
{
    $d = STORAGE_ROOT . '/attendance';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

/** Stores the section's group photo (shrunk to 1600 px on the long side). Returns the file name. */
function save_group_photo(int $sheetId, ?array $file): string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Take or choose the group photo first.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 25 * 1024 * 1024) {
        throw new RuntimeException('The photo is too large. Try again; the portal shrinks it before sending.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The upload failed. Please try again.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP photo.');
    }
    if ($info[0] * $info[1] > 120000000) {
        throw new RuntimeException('The photo is too large. Use a lower camera quality setting.');
    }
    $name = 'g' . $sheetId . '_' . bin2hex(random_bytes(8)) . '.jpg';
    $dst = att_photo_dir() . '/' . $name;
    if (!function_exists('imagecreatefromstring')) {
        if ($info[2] !== IMAGETYPE_JPEG || !move_uploaded_file($file['tmp_name'], $dst)) {
            throw new RuntimeException('This server cannot resize photos. Upload a JPG photo.');
        }
        @chmod($dst, 0640);
        return $name;
    }
    @ini_set('memory_limit', '512M');                     // a phone photo can need a few hundred MB to decode
    $img = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if (!$img) {
        throw new RuntimeException('This photo could not be read. Try another one.');
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $ex = @exif_read_data($file['tmp_name']);
        $deg = [3 => 180, 6 => -90, 8 => 90][(int)($ex['Orientation'] ?? 1)] ?? 0;
        if ($deg && ($rot = imagerotate($img, $deg, 0))) {
            $img = $rot;
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $k = min(1, 1600 / max($w, $h));
    $nw = max(1, (int)round($w * $k));
    $nh = max(1, (int)round($h * $k));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    ob_start();
    imagejpeg($out, null, 80);
    $bytes = (string)ob_get_clean();
    if ($bytes === '' || file_put_contents($dst, $bytes) === false) {
        throw new RuntimeException('The photo could not be saved.');
    }
    @chmod($dst, 0640);
    return $name;
}

function att_open_disputes(): int
{
    return (int)q("SELECT COUNT(*) FROM attendance_disputes WHERE status = 'open'")->fetchColumn();
}

function att_sheet_load(int $id): ?array
{
    $s = q('SELECT a.*, ev.name AS event_name, ev.event_date, ev.term_id, u.full_name AS opened_name, c.full_name AS closed_name,
                   act.name AS act_name, act.starts_at AS act_starts, act.venue AS act_venue
            FROM attendance_sheets a JOIN events ev ON ev.id = a.event_id JOIN users u ON u.id = a.opened_by LEFT JOIN users c ON c.id = a.closed_by
            LEFT JOIN event_activities act ON act.id = a.activity_id
            WHERE a.id = ?', [$id])->fetch();
    return $s ?: null;
}

function att_can_mark(array $s, array $u): bool
{
    return $u['role'] === 'class_officer' && $s['status'] === 'open' && $s['section'] === $u['section']
        && ($s['closes_at'] === null || $s['closes_at'] > now());
}

/** "Intramurals" or "Intramurals – Cheer dance". */
function att_title(array $s): string
{
    return $s['event_name'] . (!empty($s['act_name']) ? ' – ' . $s['act_name'] : '');
}

function att_can_view(array $s, array $u): bool
{
    if (in_array($u['role'], ['chair', 'admin', 'auditor', 'org_adviser'], true)) {
        return true;
    }
    return $u['role'] === 'class_officer' && $s['section'] === $u['section'];
}

/** Everyone enrolled in the section, with their mark (if any). */
function att_roster(array $s): array
{
    return q("SELECT en.id AS eid, st.id AS sid, st.student_no, st.lastname, st.firstname, (st.photo_path IS NOT NULL) AS has_photo, m.status, m.note
              FROM enrollments en JOIN students st ON st.id = en.student_id
              LEFT JOIN attendance_marks m ON m.sheet_id = ? AND m.enrollment_id = en.id
              WHERE en.term_id = ? AND en.section = ? AND (en.status = 'enrolled' OR m.status IS NOT NULL)
              ORDER BY st.lastname, st.firstname", [$s['id'], $s['term_id'], $s['section']])->fetchAll();
}

function att_counts(array $roster): array
{
    $c = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'unmarked' => 0, 'total' => count($roster)];
    foreach ($roster as $r) {
        $c[$r['status'] ?? 'unmarked']++;
    }
    return $c;
}

/** Rate = (present + late) / (everyone except excused). */
function att_rate(array $c): ?float
{
    $den = $c['present'] + $c['late'] + $c['absent'];
    return $den > 0 ? ($c['present'] + $c['late']) / $den * 100 : null;
}

function att_pct(?float $r): string
{
    return $r === null ? '–' : number_format($r, 0) . '%';
}
