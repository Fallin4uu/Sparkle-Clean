<?php
include 'db_connect.php';
require_form("../registration.php");

$full_name = post('full_name');
$email = post('email');
$phone_number = post('phone_number');
$nid_number = post('nid_number');
$plain_password = (string) ($_POST['password'] ?? '');

// Bangladeshi NID numbers have 10, 13 or 17 digits
if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^(\d{10}|\d{13}|\d{17})$/', $nid_number)) {
    redirect("../registration.php?status=validation_error");
}
if (strlen($plain_password) < 8) {
    redirect("../registration.php?status=weak_password");
}

$password_hash = password_hash($plain_password, PASSWORD_BCRYPT);
try {
    $stmt = $conn->prepare("INSERT INTO clients (full_name, email, password, phone_number, nid_number) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $full_name, $email, $password_hash, $phone_number, $nid_number);
    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) { // duplicate email
        redirect("../registration.php?status=email_exists");
    }
    throw $e;
}
redirect("../login.php?status=registered_successfully");
