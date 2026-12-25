<?php
include 'db_connect.php';
require_form("../login.php");

$email = post('email');
$stmt = $conn->prepare("SELECT id, full_name, password FROM clients WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

if ($client && password_verify((string) ($_POST['password'] ?? ''), $client['password'])) {
    session_regenerate_id(true); // a new session id, so an old one cannot be reused
    $_SESSION['client_id'] = $client['id'];
    $_SESSION['client_name'] = $client['full_name'];
    redirect("../dashboard.php");
}
redirect("../login.php?error=invalid");
