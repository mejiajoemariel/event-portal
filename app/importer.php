<?php
declare(strict_types=1);

// Reading and checking class lists (CSV or Excel .xlsx) and applying them to the current term.

const IMPORT_MAX_BYTES = 5 * 1024 * 1024;
const IMPORT_MAX_ROWS  = 3000;

function norm_text(string $s): string
{
    $s = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $s) ?? $s;   // invisible characters
    $s = str_replace("\xC2\xA0", ' ', $s);                                // non-breaking space
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    if (class_exists('Normalizer')) {                                      // combine accents (e + ´ = é)
        $n = Normalizer::normalize($s, Normalizer::FORM_C);
        if ($n !== false) {
            $s = $n;
        }
    }
    return $s;
}

/** @return array{0:string,1:string} text in UTF-8, and the encoding that was detected */
function to_utf8(string $raw): array
{
    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
        return [substr($raw, 3), 'UTF-8'];
    }
    if (str_starts_with($raw, "\xFF\xFE")) {
        return [mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE'), 'UTF-16'];
    }
    if (str_starts_with($raw, "\xFE\xFF")) {
        return [mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE'), 'UTF-16'];
    }
    if (mb_check_encoding($raw, 'UTF-8')) {
        return [$raw, 'UTF-8'];
    }
    return [mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'), 'Windows-1252 (older Excel CSV)'];
}

function parse_csv(string $text): array
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $first = explode("\n", ltrim($text, "\n"), 2)[0];
    $delim = ',';
    $best = 0;
    foreach ([',', ';', "\t"] as $d) {
        $c = substr_count($first, $d);
        if ($c > $best) {
            $best = $c;
            $delim = $d;
        }
    }
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $text);
    rewind($fh);
    $rows = [];
    while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
        if ($r === [null]) {
            continue;
        }
        $rows[] = array_map(static fn($x) => norm_text((string)$x), $r);
        if (count($rows) > IMPORT_MAX_ROWS + 5) {
            break;
        }
    }
    fclose($fh);
    return $rows;
}

function xlsx_col_index(string $ref): int
{
    preg_match('/^([A-Z]+)/', strtoupper($ref), $m);
    $n = 0;
    foreach (str_split($m[1] ?? 'A') as $ch) {
        $n = $n * 26 + (ord($ch) - 64);
    }
    return $n - 1;
}

function parse_xlsx(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('This server cannot read Excel files because the PHP "zip" extension is off. Save your sheet as CSV UTF-8 and upload that instead, or turn on "zip" in hPanel > PHP Configuration.');
    }
    $bad = 'This file is not a valid Excel (.xlsx) workbook.';
    $z = new ZipArchive();
    if ($z->open($path) !== true) {
        throw new RuntimeException($bad);
    }
    $read = static function (string $name) use ($z): ?string {
        $i = $z->locateName($name);
        if ($i === false) {
            return null;
        }
        $st = $z->statIndex($i);
        if ($st === false || $st['size'] > 30 * 1024 * 1024) {
            throw new RuntimeException('The workbook is too large to read.');
        }
        $d = $z->getFromIndex($i);
        return $d === false ? null : $d;
    };
    try {
        $wbXml = $read('xl/workbook.xml');
        if ($wbXml === null) {
            throw new RuntimeException($bad);
        }
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wb = @simplexml_load_string($wbXml, 'SimpleXMLElement', LIBXML_NONET);
        $relsXml = $read('xl/_rels/workbook.xml.rels');
        if ($wb && $relsXml && isset($wb->sheets->sheet[0])) {
            $rid = (string)$wb->sheets->sheet[0]->attributes('r', true)['id'];
            $rels = @simplexml_load_string($relsXml, 'SimpleXMLElement', LIBXML_NONET);
            if ($rels) {
                foreach ($rels->Relationship as $rel) {
                    if ((string)$rel['Id'] === $rid) {
                        $t = ltrim((string)$rel['Target'], '/');
                        $sheetPath = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
                    }
                }
            }
        }
        $shared = [];
        $ssXml = $read('xl/sharedStrings.xml');
        if ($ssXml !== null) {
            $ss = @simplexml_load_string($ssXml, 'SimpleXMLElement', LIBXML_NONET);
            if ($ss) {
                foreach ($ss->si as $si) {
                    $t = isset($si->t) ? (string)$si->t : '';
                    foreach ($si->r as $run) {
                        $t .= (string)$run->t;
                    }
                    $shared[] = $t;
                }
            }
        }
        $sheetXml = $read($sheetPath);
        if ($sheetXml === null) {
            throw new RuntimeException($bad);
        }
        $sheet = @simplexml_load_string($sheetXml, 'SimpleXMLElement', LIBXML_NONET);
        if (!$sheet) {
            throw new RuntimeException($bad);
        }
    } finally {
        $z->close();
    }

    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $cells = [];
        $max = -1;
        foreach ($row->c as $c) {
            $idx = xlsx_col_index((string)$c['r']);
            $type = (string)$c['t'];
            if ($type === 's') {
                $v = $shared[(int)$c->v] ?? '';
            } elseif ($type === 'inlineStr') {
                $v = '';
                if (isset($c->is)) {
                    $v = isset($c->is->t) ? (string)$c->is->t : '';
                    foreach ($c->is->r as $run) {
                        $v .= (string)$run->t;
                    }
                }
            } elseif ($type === 'b') {
                $v = (string)$c->v === '1' ? '1' : '0';
            } else {
                $v = (string)$c->v;
                if ($type === '' || $type === 'n') {
                    if (is_numeric($v)) {
                        $f = (float)$v;
                        if ($f == floor($f) && abs($f) < 1e15) {
                            $v = (string)(int)$f;      // 202601.0 -> 202601
                        }
                    }
                }
            }
            $cells[$idx] = norm_text($v);
            $max = max($max, $idx);
        }
        if ($max < 0) {
            continue;
        }
        $out = [];
        for ($i = 0; $i <= $max; $i++) {
            $out[] = $cells[$i] ?? '';
        }
        if (implode('', $out) === '') {
            continue;
        }
        $rows[] = $out;
        if (count($rows) > IMPORT_MAX_ROWS + 5) {
            break;
        }
    }
    return $rows;
}

function map_header(array $header): array
{
    $aliases = [
        'student_no' => ['studentno', 'studentnumber', 'studentid', 'idnumber', 'idno', 'studno'],
        'lastname'   => ['lastname', 'surname', 'familyname'],
        'firstname'  => ['firstname', 'givenname'],
        'middlename' => ['middlename', 'middle'],
        'address'    => ['address', 'homeaddress'],
        'course'     => ['course', 'program', 'degree'],
        'section'    => ['section', 'yearsection', 'yearandsection', 'block'],
        'birthday'   => ['birthday', 'birthdate', 'dateofbirth', 'bday', 'dob'],
    ];
    $map = [];
    foreach ($header as $i => $h) {
        $k = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string)$h)) ?? '';
        foreach ($aliases as $field => $list) {
            if (!isset($map[$field]) && in_array($k, $list, true)) {
                $map[$field] = $i;
            }
        }
    }
    return $map;
}

/** @return array{0:?string,1:?string,2:?string} [iso date, warning, error] */
function parse_birthday(string $s): array
{
    $s = trim($s);
    if ($s === '') {
        return [null, null, null];
    }
    $warn = null;
    if (is_numeric($s) && (float)$s >= 10000 && (float)$s <= 80000) {            // Excel serial date
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . (int)floor((float)$s) . ' days');
        [$y, $m, $d] = [(int)$dt->format('Y'), (int)$dt->format('n'), (int)$dt->format('j')];
    } elseif (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $s, $x)) {
        [$y, $m, $d] = [(int)$x[1], (int)$x[2], (int)$x[3]];
    } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $s, $x)) {
        $a = (int)$x[1];
        $b = (int)$x[2];
        $y = (int)$x[3];
        if ($a > 12) {
            [$d, $m] = [$a, $b];
        } elseif ($b > 12) {
            [$m, $d] = [$a, $b];
        } else {
            [$m, $d] = [$a, $b];
            if ($a !== $b) {
                $warn = "Birthday \"$s\" was read as month/day/year.";
            }
        }
    } elseif (preg_match('/[A-Za-z]{3,}/', $s) && ($t = strtotime($s)) !== false) {
        [$y, $m, $d] = [(int)date('Y', $t), (int)date('n', $t), (int)date('j', $t)];
    } else {
        return [null, null, "Birthday \"$s\" is not a date. Use YYYY-MM-DD."];
    }
    if (!checkdate($m, $d, $y)) {
        return [null, null, "Birthday \"$s\" is not a real date."];
    }
    if ($y < 1940 || $y > (int)date('Y') - 10) {
        return [null, null, "Birthday year $y looks wrong."];
    }
    return [sprintf('%04d-%02d-%02d', $y, $m, $d), $warn, null];
}

/** Checks one student's fields. Returns a list of problems (empty = fine). */
function check_student_fields(array $v): array
{
    $e = [];
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]{1,29}$/', $v['student_no'])) {
        $e[] = 'Student no. must be 2 to 30 letters, numbers, dots, dashes, or slashes, with no spaces.';
    }
    foreach (['lastname' => 'Last name', 'firstname' => 'First name', 'course' => 'Course', 'section' => 'Section'] as $k => $label) {
        if ($v[$k] === '') {
            $e[] = "$label is missing.";
        }
    }
    $limits = ['lastname' => 80, 'firstname' => 80, 'middlename' => 80, 'address' => 255, 'course' => 60, 'section' => 40];
    foreach ($limits as $k => $max) {
        if (mb_strlen($v[$k]) > $max) {
            $e[] = ucfirst($k) . " is longer than $max characters.";
        }
    }
    return $e;
}

function clean_student_fields(array $v): array
{
    return [
        'student_no' => norm_text($v['student_no'] ?? ''),
        'lastname'   => norm_text($v['lastname'] ?? ''),
        'firstname'  => norm_text($v['firstname'] ?? ''),
        'middlename' => norm_text($v['middlename'] ?? ''),
        'address'    => norm_text($v['address'] ?? ''),
        'course'     => mb_strtoupper(norm_text($v['course'] ?? '')),
        'section'    => mb_strtoupper(norm_text($v['section'] ?? '')),
    ];
}

/** Turns raw rows (first row = header) into checked records and a summary. */
function prepare_import(array $rows, int $termId): array
{
    if (count($rows) < 2) {
        return ['error' => 'The file has a header but no student rows.'];
    }
    $map = map_header($rows[0]);
    $need = ['student_no' => 'StudentNo', 'lastname' => 'Lastname', 'firstname' => 'Firstname', 'course' => 'Course', 'section' => 'Section'];
    $missing = [];
    foreach ($need as $k => $label) {
        if (!isset($map[$k])) {
            $missing[] = $label;
        }
    }
    if ($missing) {
        return ['error' => 'These columns are missing from the first row: ' . implode(', ', $missing) . '. Download the template to see the expected columns.'];
    }
    if (count($rows) - 1 > IMPORT_MAX_ROWS) {
        return ['error' => 'The file has more than ' . IMPORT_MAX_ROWS . ' students. Split it (for example by program) and upload the parts one at a time.'];
    }

    $known = [];
    $st = q('SELECT s.id, s.student_no, e.status FROM students s LEFT JOIN enrollments e ON e.student_id = s.id AND e.term_id = ?', [$termId]);
    foreach ($st as $r) {
        $known[mb_strtolower($r['student_no'])] = $r;
    }

    $records = [];
    $seen = [];
    $counts = ['rows' => 0, 'new' => 0, 'enroll' => 0, 'update' => 0, 'reinstate' => 0, 'errors' => 0, 'warnings' => 0];
    $sections = [];
    $get = static fn(array $r, string $k): string => isset($map[$k]) ? (string)($r[$map[$k]] ?? '') : '';

    foreach (array_slice($rows, 1) as $i => $r) {
        if (implode('', $r) === '') {
            continue;
        }
        $v = clean_student_fields([
            'student_no' => $get($r, 'student_no'), 'lastname' => $get($r, 'lastname'), 'firstname' => $get($r, 'firstname'),
            'middlename' => $get($r, 'middlename'), 'address' => $get($r, 'address'), 'course' => $get($r, 'course'), 'section' => $get($r, 'section'),
        ]);
        $errors = check_student_fields($v);
        $warnings = [];
        [$bday, $bw, $be] = parse_birthday($get($r, 'birthday'));
        if ($be) {
            $errors[] = $be;
        }
        if ($bw) {
            $warnings[] = $bw;
        }
        $key = mb_strtolower($v['student_no']);
        if ($v['student_no'] !== '' && isset($seen[$key])) {
            $errors[] = 'Student no. already appears on line ' . $seen[$key] . '.';
        }
        $line = $i + 2;
        $seen[$key] ??= $line;
        $kind = 'new';
        if (isset($known[$key])) {
            $kind = $known[$key]['status'] === null ? 'enroll' : ($known[$key]['status'] === 'withdrawn' ? 'reinstate' : 'update');
        }
        $counts['rows']++;
        if ($errors) {
            $counts['errors']++;
        } else {
            $counts[$kind]++;
            $sections[$v['section']] = ($sections[$v['section']] ?? 0) + 1;
        }
        if ($warnings) {
            $counts['warnings']++;
        }
        $records[] = $v + ['birthday' => $bday, 'line' => $line, 'kind' => $kind, 'errors' => $errors, 'warnings' => $warnings];
    }

    $notInFile = 0;
    foreach (q("SELECT s.student_no FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.term_id = ? AND e.status = 'enrolled'", [$termId]) as $r) {
        if (!isset($seen[mb_strtolower($r['student_no'])])) {
            $notInFile++;
        }
    }
    ksort($sections);
    return ['records' => $records, 'counts' => $counts, 'sections' => $sections, 'not_in_file' => $notInFile];
}

/** Writes the valid records to the database in one transaction. */
function apply_import(array $records, int $termId): array
{
    $pdo = db();
    $sum = ['new' => 0, 'enroll' => 0, 'update' => 0, 'reinstate' => 0, 'accounts' => 0, 'no_birthday' => 0, 'conflicts' => 0];
    $pdo->beginTransaction();
    try {
        $selS = $pdo->prepare('SELECT id FROM students WHERE student_no = ?');
        $insS = $pdo->prepare('INSERT INTO students (student_no, lastname, firstname, middlename, address, course, birthday) VALUES (?,?,?,?,?,?,?)');
        $updS = $pdo->prepare("UPDATE students SET lastname = ?, firstname = ?, middlename = ?, address = COALESCE(NULLIF(?, ''), address), course = ?, birthday = COALESCE(?, birthday) WHERE id = ?");
        $selE = $pdo->prepare('SELECT id, status FROM enrollments WHERE student_id = ? AND term_id = ?');
        $insE = $pdo->prepare("INSERT INTO enrollments (student_id, term_id, section, status) VALUES (?,?,?, 'enrolled')");
        $updE = $pdo->prepare("UPDATE enrollments SET section = ?, status = 'enrolled', withdrawn_reason = NULL, withdrawn_at = NULL WHERE id = ?");
        foreach ($records as $r) {
            $selS->execute([$r['student_no']]);
            $row = $selS->fetch();
            if ($row) {
                $sid = (int)$row['id'];
                $updS->execute([$r['lastname'], $r['firstname'], $r['middlename'], $r['address'], $r['course'], $r['birthday'], $sid]);
            } else {
                $insS->execute([$r['student_no'], $r['lastname'], $r['firstname'], $r['middlename'], $r['address'], $r['course'], $r['birthday']]);
                $sid = (int)$pdo->lastInsertId();
            }
            $selE->execute([$sid, $termId]);
            $en = $selE->fetch();
            if ($en) {
                $updE->execute([$r['section'], $en['id']]);
                $sum[$en['status'] === 'withdrawn' ? 'reinstate' : 'update']++;
            } else {
                $insE->execute([$sid, $termId, $r['section']]);
                $sum[$row ? 'enroll' : 'new']++;
            }
            $acc = ensure_student_account($sid, $r['student_no'], $r['firstname'], $r['lastname'], $r['birthday']);
            if ($acc['status'] === 'created') {
                $sum['accounts']++;
            } elseif ($acc['status'] === 'no_birthday') {
                $sum['no_birthday']++;
            } elseif ($acc['status'] === 'conflict') {
                $sum['conflicts']++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    sync_student_fees($termId);
    return $sum;
}
