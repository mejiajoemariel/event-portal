<?php
post_only();
$u = current_user();
if ($u) {
    audit((int)$u['id'], 'logout', 'user', $u['id']);
}
clear_session();
redirect('login');
