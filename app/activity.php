<?php
declare(strict_types=1);

// Site activity: who is online now, page views, daily visitors. No IP addresses are stored for this.

const VISIT_SKIP = ['photofile', 'attachment', 'template', 'backup', 'collect_mark', 'collect_amount', 'att_mark', 'att_all', 'switch', 'logout'];
const ONLINE_MINUTES = 5;

function stats_ready(): bool
{
    static $ok = null;
    return $ok ??= table_exists('visit_stats') && table_exists('visit_users') && col_exists('users', 'last_seen');
}

function track_visit(string $page): void
{
    if (!stats_ready()) {
        return;
    }
    try {
        $day = date('Y-m-d');
        $u = current_user();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !in_array($page, VISIT_SKIP, true)) {
            q('INSERT INTO visit_stats (day, views, guest_views) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE views = views + VALUES(views), guest_views = guest_views + VALUES(guest_views)',
                [$day, $u ? 1 : 0, $u ? 0 : 1]);
        }
        if ($u) {
            if ((int)($_SESSION['seen_at'] ?? 0) < time() - 60) {
                q('UPDATE users SET last_seen = ? WHERE id = ?', [now(), $u['id']]);
                $_SESSION['seen_at'] = time();
            }
            if (($_SESSION['seen_day'] ?? '') !== $day) {
                q('INSERT IGNORE INTO visit_users (day, user_id) VALUES (?, ?)', [$day, $u['id']]);
                $_SESSION['seen_day'] = $day;
            }
        }
    } catch (Throwable $e) {
        error_log('Visit tracking failed: ' . $e->getMessage());
    }
}

function activity_summary(): array
{
    $since = date('Y-m-d H:i:s', time() - ONLINE_MINUTES * 60);
    $o = [];
    $o['online_count'] = (int)q('SELECT COUNT(*) c FROM users WHERE is_active = 1 AND last_seen >= ?', [$since])->fetch()['c'];
    $o['online'] = q('SELECT id, full_name, username, role, last_seen FROM users WHERE is_active = 1 AND last_seen >= ? ORDER BY last_seen DESC LIMIT 60', [$since])->fetchAll();
    $o['online_students'] = (int)q("SELECT COUNT(*) c FROM users WHERE is_active = 1 AND role = 'student' AND last_seen >= ?", [$since])->fetch()['c'];
    $today = date('Y-m-d');
    $week = date('Y-m-d', strtotime('-6 days'));
    $one = static fn(string $sql, array $a = []) => (int)(q($sql, $a)->fetch()['c'] ?? 0);
    $o['views_today'] = $one('SELECT COALESCE(SUM(views + guest_views),0) c FROM visit_stats WHERE day = ?', [$today]);
    $o['views_week'] = $one('SELECT COALESCE(SUM(views + guest_views),0) c FROM visit_stats WHERE day >= ?', [$week]);
    $o['views_all'] = $one('SELECT COALESCE(SUM(views + guest_views),0) c FROM visit_stats');
    $o['users_today'] = $one('SELECT COUNT(*) c FROM visit_users WHERE day = ?', [$today]);
    $o['users_week'] = $one('SELECT COUNT(DISTINCT user_id) c FROM visit_users WHERE day >= ?', [$week]);
    $o['users_all'] = $one('SELECT COUNT(DISTINCT user_id) c FROM visit_users');
    $o['signins_today'] = $one("SELECT COUNT(*) c FROM audit_log WHERE action = 'login' AND created_at >= ?", [$today . ' 00:00:00']);
    $o['signins_week'] = $one("SELECT COUNT(*) c FROM audit_log WHERE action = 'login' AND created_at >= ?", [$week . ' 00:00:00']);
    $o['signins_all'] = $one("SELECT COUNT(*) c FROM audit_log WHERE action = 'login'");
    $o['since'] = q('SELECT MIN(day) d FROM visit_stats')->fetch()['d'] ?? null;
    $o['students_total'] = $one("SELECT COUNT(*) c FROM users WHERE is_active = 1 AND role = 'student'");
    $o['students_in'] = $one("SELECT COUNT(*) c FROM users WHERE is_active = 1 AND role = 'student' AND last_login IS NOT NULL");
    $days = [];
    for ($i = 0; $i < 14; $i++) {
        $days[date('Y-m-d', strtotime("-$i days"))] = ['views' => 0, 'users' => 0, 'signins' => 0];
    }
    $first = array_key_last($days);
    foreach (q('SELECT day, views + guest_views v FROM visit_stats WHERE day >= ?', [$first])->fetchAll() as $r) {
        $days[$r['day']]['views'] = (int)$r['v'];
    }
    foreach (q('SELECT day, COUNT(*) c FROM visit_users WHERE day >= ? GROUP BY day', [$first])->fetchAll() as $r) {
        $days[$r['day']]['users'] = (int)$r['c'];
    }
    foreach (q("SELECT DATE(created_at) d, COUNT(*) c FROM audit_log WHERE action = 'login' AND created_at >= ? GROUP BY DATE(created_at)", [$first . ' 00:00:00'])->fetchAll() as $r) {
        if (isset($days[$r['d']])) {
            $days[$r['d']]['signins'] = (int)$r['c'];
        }
    }
    $o['days'] = $days;
    return $o;
}
