<?php
// Admin actions: change an appointment's status, mark a message as read, change the admin password.
include 'db_connect.php';

if (!is_admin()) {
    http_response_code(403);
    die("Access denied.");
}
require_form("../admin_dashboard.php");
$id = (int) post('id');

switch (post('action')) {
    case 'appointment':
        $status = post('appointment_status');
        if (!in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) {
            redirect("../admin_dashboard.php?status=error");
        }
        $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        redirect("../admin_dashboard.php?status=success#appointments");

    case 'message_read':
        $stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        redirect("../admin_dashboard.php?status=success#messages");

    case 'password':
        $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $new = (string) ($_POST['new_password'] ?? '');
        if (!$admin || !password_verify((string) ($_POST['current_password'] ?? ''), $admin['password']) || strlen($new) < 8) {
            redirect("../admin_dashboard.php?status=password_error#password");
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $_SESSION['admin_id']);
        $stmt->execute();
        redirect("../admin_dashboard.php?status=success");
}
redirect("../admin_dashboard.php?status=error");
