<?php
$me = require_role(['class_treasurer']);
$id = (int)($_REQUEST['id'] ?? $_REQUEST['batch'] ?? 0);
$b = batch_load($id);
if (!$b || !batch_can_work($b, $me)) {
    flash('error', 'This sheet is no longer open.');
    redirect('collect');
}
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $counted = cents((string)($_POST['counted'] ?? ''));
    $expect = cents((string)($_POST['expect'] ?? '')) ?? -1;
    if ($counted === null) {
        $err = 'Type the cash you counted (for example 1250 or 1,250.50).';
    } elseif (empty($_POST['confirm'])) {
        $err = 'Tick the box to confirm you counted the cash.';
    } else {
        try {
            $t = submit_batch($id, $me, $counted, $expect);
            flash('ok', 'Sheet ' . $b['batch_no'] . ' submitted: ' . $t['count'] . ' receipt(s), ' . money($t['total']) . '. Hand the cash to the organization treasurer for turnover.');
            redirect('collection', ['id' => $id]);
        } catch (RuntimeException $e) {
            $err = $e->getMessage();
        }
    }
}
$rows = sheet_rows($b, $me);
$tot = batch_totals($rows);
render('collect_review', compact('b', 'rows', 'tot', 'err'), 'Review sheet');
