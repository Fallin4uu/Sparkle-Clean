<?php
require '../includes/app.php';
$back = '../login.php';
require_form($back);
$email = mb_substr(post('email'), 0, 100);

if (too_many_tries($email)) {
    fail($back, 'Too many tries. Please wait 15 minutes, or ask us for a new password.');
}
$client = row('SELECT id, password, is_active FROM clients WHERE email = ?', 's', $email);
$right = $client && password_verify((string) ($_POST['password'] ?? ''), $client['password']);
count_try($email, $right);
if (!$right) {
    fail($back, 'That email and password do not match.');
}
if (!$client['is_active']) {
    fail($back, 'This account is suspended. Please contact us.');
}
$next = $_SESSION['next'] ?? 'dashboard.php';
unset($_SESSION['next']);
session_regenerate_id(true); // a new session id, so an old one cannot be reused
$_SESSION['client_id'] = $client['id'];
redirect("../$next");
