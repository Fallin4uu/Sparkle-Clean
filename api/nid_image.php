<?php
// Shows a customer's NID photo to a logged-in admin. The uploads/nid folder itself is closed to everybody.
require '../includes/app.php';
if (!is_admin()) {
    http_response_code(403);
    die('Access denied.');
}
$column = ($_GET['side'] ?? '') === 'back' ? 'nid_back_url' : 'nid_front_url';
$file = value("SELECT $column FROM clients WHERE id = ?", 'i', (int) ($_GET['client'] ?? 0));
$path = __DIR__ . '/../uploads/nid/' . basename((string) $file);
if (!$file || !is_file($path)) {
    http_response_code(404);
    die('Image not found.');
}
header('Content-Type: ' . (getimagesize($path)['mime'] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
