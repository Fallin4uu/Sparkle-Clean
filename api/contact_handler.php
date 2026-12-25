<?php
include 'db_connect.php';
require_form("../contact.php");

$full_name = post('name');
$email = post('email');
$message = post('message');

if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
    redirect("../contact.php?status=validation_error");
}
$stmt = $conn->prepare("INSERT INTO contact_messages (full_name, email, message) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $full_name, $email, $message);
$stmt->execute();
redirect("../contact.php?status=success");
