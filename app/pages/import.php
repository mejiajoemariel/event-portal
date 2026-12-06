<?php
$me = require_role(['admin']);
$term = current_term();
$dir = STORAGE_ROOT . '/imports';
if (!is_dir($dir)) {
    @mkdir($dir, 0750, true);
}
foreach (glob($dir . '/*.json') ?: [] as $old) {          // clear unfinished uploads after a day
    if (filemtime($old) < time() - 86400) {
        @unlink($old);
    }
}
$uid = (int)$me['id'];
$fileFor = static fn(string $t): string => $dir . '/' . $uid . '_' . $t . '.json';
$validToken = static fn(string $t): bool => (bool)preg_match('/^[a-f0-9]{32}$/', $t);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'upload') {
        $f = $_FILES['file'] ?? null;
        $fail = static function (string $m): never {
            flash('error', $m);
            redirect('import');
        };
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            $fail('Choose a file first.');
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > IMPORT_MAX_BYTES) {
            $fail('The file is larger than 5 MB. Split it into smaller files.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $fail('The upload failed. Please try again.');
        }
        $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
            $fail('Upload a .csv or .xlsx file. (Older .xls files: open them in Excel and use Save As > CSV UTF-8.)');
        }
        $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 4);
        $enc = 'Excel workbook';
        try {
            if ($ext === 'xlsx' || str_starts_with($head, "PK\x03\x04")) {
                $rows = parse_xlsx($f['tmp_name']);
            } else {
                [$text, $enc] = to_utf8((string)file_get_contents($f['tmp_name']));
                $rows = parse_csv($text);
            }
        } catch (RuntimeException $e) {
            $fail($e->getMessage());
        }
        if (count($rows) < 2) {
            $fail('The file has no student rows. The first row must be the column names.');
        }
        $token = bin2hex(random_bytes(16));
        $name = mb_substr((string)preg_replace('/[^\p{L}\p{N}._ -]/u', '', basename((string)$f['name'])), 0, 80);
        file_put_contents($fileFor($token), json_encode(['rows' => $rows, 'name' => $name, 'enc' => $enc, 'term' => (int)$term['id']], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        redirect('import', ['t' => $token]);
    }

    $token = (string)($_POST['t'] ?? '');
    if (!$validToken($token) || !is_file($fileFor($token))) {
        flash('error', 'That upload has expired. Please upload the file again.');
        redirect('import');
    }
    if ($action === 'cancel') {
        @unlink($fileFor($token));
        flash('info', 'Upload cancelled. Nothing was changed.');
        redirect('import');
    }
    if ($action === 'confirm') {
        $data = json_decode((string)file_get_contents($fileFor($token)), true);
        if (!$data || (int)$data['term'] !== (int)$term['id']) {
            @unlink($fileFor($token));
            flash('error', 'The current term changed after you uploaded this file. Please upload it again.');
            redirect('import');
        }
        $prep = prepare_import($data['rows'], (int)$term['id']);      // re-check against the database right now
        if (isset($prep['error'])) {
            flash('error', $prep['error']);
            redirect('import');
        }
        $good = array_values(array_filter($prep['records'], static fn($r) => !$r['errors']));
        if (!$good) {
            flash('error', 'There are no valid rows to import.');
            redirect('import', ['t' => $token]);
        }
        try {
            $sum = apply_import($good, (int)$term['id']);
        } catch (Throwable $e) {
            error_log('Import failed: ' . $e->getMessage());
            flash('error', 'The import could not be completed and nothing was changed. Please try again, or split the file.');
            redirect('import', ['t' => $token]);
        }
        @unlink($fileFor($token));
        audit((int)$me['id'], 'class_list_imported', 'term', $term['id'], $sum + ['file' => $data['name'], 'skipped' => $prep['counts']['errors'], 'term' => term_label($term)]);
        $msg = "Import finished: {$sum['new']} new, {$sum['enroll']} returning, {$sum['update']} updated, {$sum['reinstate']} reinstated. {$sum['accounts']} logins created.";
        if ($sum['no_birthday']) {
            $msg .= " {$sum['no_birthday']} students have no birthday, so they have no login yet. Open the student and press Reset password.";
        }
        if ($sum['conflicts']) {
            $msg .= " {$sum['conflicts']} logins were not created because the username is used by another account.";
        }
        if ($prep['counts']['errors']) {
            $msg .= " {$prep['counts']['errors']} rows with errors were skipped.";
        }
        flash('ok', $msg);
        redirect('students');
    }
    redirect('import');
}

$preview = null;
$token = (string)($_GET['t'] ?? '');
if ($token !== '' && $validToken($token) && is_file($fileFor($token))) {
    $data = json_decode((string)file_get_contents($fileFor($token)), true);
    if ($data) {
        $preview = prepare_import($data['rows'], (int)$term['id']);
        $preview['name'] = $data['name'];
        $preview['enc'] = $data['enc'];
        $preview['token'] = $token;
    }
}
render('import', compact('term', 'preview'), 'Upload class list');
