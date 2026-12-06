<?php
$u = require_login();
$sum = $u['base_role'] === 'student' ? student_summary((int)$u['student_id'], (int)current_term()['id']) : null;
$menu = MENUS[$u['role']] ?? [];
if ($u['base_role'] === 'student' && $u['role'] !== 'student') {
    $menu[] = ['My payments', 'mypayments', 4];
    $menu[] = ['My attendance', 'myattendance', 6];
}
render('home', ['u' => $u, 'menu' => $menu, 'sum' => $sum, 'counts' => pending_counts($u)], 'Home');
