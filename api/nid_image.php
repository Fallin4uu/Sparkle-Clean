<?php
// Shows a client's NID photo to a logged-in admin. The uploads folder itself is closed to the public.
include 'db_connect.php';

if (!is_admin()) {
    http_response_code(403);
    die("Access denied.");
}
$column = ($_GET['side'] ?? '') === 'back' ? 'nid_back_url' : 'nid_front_url';
$client_id = (int) ($_GET['client'] ?? 0);
$stmt = $conn->prepare("SELECT $column AS file FROM clients WHERE id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc()['file'] ?? '';
$path = __DIR__ . '/../uploads/nid/' . basename((string) $file);
if (!$file || !is_file($path)) {
    http_response_code(404);
    die("Image not found.");
}
header('Content-Type: ' . (getimagesize($path)['mime'] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
