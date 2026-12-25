<?php
include 'db_connect.php';

if (!isset($_SESSION['client_id'])) {
    redirect("../login.php?error=loginrequired");
}
require_form("../dashboard.php");

// Clients can cancel only their own appointments, and only before they are completed
$id = (int) post('appointment_id');
$stmt = $conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE id = ? AND client_id = ? AND status IN ('Pending', 'Confirmed')");
$stmt->bind_param("ii", $id, $_SESSION['client_id']);
$stmt->execute();
redirect("../dashboard.php?status=" . ($stmt->affected_rows ? 'cancelled' : 'error'));
