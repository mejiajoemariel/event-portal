<?php
$me = require_role(['governor', 'treasurer', 'chair', 'vice_president', 'org_adviser', 'auditor', 'secretary']);
require_phase5($me);
$a = q("SELECT * FROM attachments WHERE id = ? AND owner_type = 'disbursement'", [(int)($_GET['id'] ?? 0)])->fetch();
if (!$a || !attachment_path_ok($a['file_path']) || !is_file(STORAGE_ROOT . '/attachments/' . $a['file_path'])) {
    http_response_code(404);
    exit('File not found.');
}
$path = STORAGE_ROOT . '/attachments/' . $a['file_path'];
$pdf = str_ends_with($a['file_path'], '.pdf');

if (!$pdf && empty($_GET['raw'])) {                            // pictures open in a page that fits the screen, with the details
    $req = q('SELECT request_no FROM disbursement_requests WHERE id = ?', [$a['owner_id']])->fetch();
    render('attachment_view', ['a' => $a, 'reqNo' => (string)($req['request_no'] ?? '')], 'Receipt');
    exit;
}

$name = preg_replace('/[^A-Za-z0-9._-]/', '_', $a['original_name']) ?: 'receipt';
if ($pdf && !str_ends_with(strtolower($name), '.pdf')) {
    $name .= '.pdf';
}
while (ob_get_level() > 0) {
    ob_end_clean();
}
@ini_set('zlib.output_compression', '0');
// The site-wide policy blocks the browser's own picture and PDF viewers, so these two responses get a narrower one.
header_remove('Content-Security-Policy');
if (!$pdf) {
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
}
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . ($pdf ? 'application/pdf' : 'image/jpeg'));
header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=600');
readfile($path);
exit;
