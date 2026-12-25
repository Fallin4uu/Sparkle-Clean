<?php
include 'db_connect.php';
require_form("../admin_login.php");

$username = post('username');
$stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if ($admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password'])) {
    session_regenerate_id(true); // a new session id, so an old one cannot be reused
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    redirect("../admin_dashboard.php");
}
redirect("../admin_login.php?error=1");
