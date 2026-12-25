<?php
include 'db_connect.php';

// Security check: Only admins can perform this action
if (!is_admin()) {
    http_response_code(403); // Forbidden
    die("Access denied.");
}
require_form("../admin_dashboard.php");

$client_id = (int) post('client_id');
$action = post('action'); // 'approve' or 'reject'

$stmt = $conn->prepare("SELECT nid_front_url, nid_back_url FROM clients WHERE id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

if (!$client || !in_array($action, ['approve', 'reject'], true)) {
    redirect("../admin_dashboard.php?status=error");
}

// Either way the photos are no longer needed, so they are deleted. After a rejection the client can upload again.
$verified = $action === 'approve' ? 1 : 0;
$stmt = $conn->prepare("UPDATE clients SET nid_verified = ?, nid_front_url = NULL, nid_back_url = NULL WHERE id = ?");
$stmt->bind_param("ii", $verified, $client_id);
$stmt->execute();
foreach ($client as $file) {
    $path = __DIR__ . '/../uploads/nid/' . basename((string) $file);
    if ($file && is_file($path)) {
        unlink($path);
    }
}
redirect("../admin_dashboard.php?status=success");
