<?php
$me = require_login();
if (!notif_ready()) {
    render('upgrade_needed', ['isAdmin' => $me['role'] === 'admin'], 'System upgrade needed');
    exit;
}
$uid = (int)$me['id'];
if (isset($_GET['go'])) {                                   // open one notice: mark it read, then go to the item
    $n = q('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int)$_GET['go'], $uid])->fetch();
    if ($n) {
        q('UPDATE notifications SET read_at = COALESCE(read_at, ?) WHERE id = ?', [now(), $n['id']]);
        header('Location: ' . notif_url($n));
        exit;
    }
    redirect('notifications');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now(), $uid]);
    redirect('notifications');
}
q('DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL AND read_at < ?', [$uid, date('Y-m-d H:i:s', time() - 60 * 86400)]);
$rows = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 60', [$uid])->fetchAll();
$unread = notif_unread_count($uid);
render('notifications', compact('me', 'rows', 'unread'), 'Notifications');
