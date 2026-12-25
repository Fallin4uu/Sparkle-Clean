<?php
require '../includes/app.php';
$back = '../admin_login.php';
require_form($back);
$username = mb_substr(post('username'), 0, 100);

if (too_many_tries("admin:$username")) {
    fail($back, 'Too many tries. Please wait 15 minutes.');
}
$admin = row('SELECT id, password FROM admins WHERE username = ?', 's', $username);
$right = $admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password']);
count_try("admin:$username", $right);
if (!$right) {
    fail($back, 'That username and password do not match.');
}
session_regenerate_id(true); // a new session id, so an old one cannot be reused
$_SESSION['admin_id'] = $admin['id'];
redirect('../admin_dashboard.php');
