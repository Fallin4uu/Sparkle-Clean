<?php
include 'db_connect.php';

if (!isset($_SESSION['client_id'])) {
    redirect("../login.php?error=loginrequired");
}
require_form("../schedule.php");

$client_id = $_SESSION['client_id'];

// Only clients whose NID was approved can book
$stmt = $conn->prepare("SELECT nid_verified FROM clients WHERE id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
if (empty($stmt->get_result()->fetch_assoc()['nid_verified'])) {
    redirect("../dashboard.php?status=verify_first");
}

$service_id = (int) post('service_id');
$address = post('address');
$notes = post('notes');
$date = DateTime::createFromFormat('Y-m-d\TH:i', post('appointment_date'));

$stmt = $conn->prepare("SELECT id FROM services WHERE id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$service_exists = $stmt->get_result()->num_rows === 1;

if (!$service_exists || $address === '') {
    redirect("../schedule.php?status=validation_error");
}
if (!$date || $date < new DateTime()) {
    redirect("../schedule.php?status=bad_date");
}

$appointment_date = $date->format('Y-m-d H:i:s');
$stmt = $conn->prepare("INSERT INTO appointments (client_id, service_id, appointment_date, address, notes) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iisss", $client_id, $service_id, $appointment_date, $address, $notes);
$stmt->execute();
redirect("../dashboard.php?status=booked");
