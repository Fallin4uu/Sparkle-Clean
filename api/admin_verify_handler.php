<?php
require '../includes/app.php';
if (!is_admin()) {
    http_response_code(403);
    die('Access denied.');
}
$back = '../admin_dashboard.php?tab=customers';
require_form($back);
$id = (int) post('client_id');
$photos = row('SELECT nid_front_url, nid_back_url FROM clients WHERE id = ?', 'i', $id);
if (!$photos || !in_array(post('action'), ['approve', 'reject'], true)) {
    fail($back, 'That customer was not found.');
}
// Either way the photos are no longer needed, so they are deleted. After a rejection the customer can send new ones.
$approved = post('action') === 'approve';
query('UPDATE clients SET nid_verified = ?, nid_front_url = NULL, nid_back_url = NULL WHERE id = ?', 'ii', $approved ? 1 : 0, $id);
foreach ($photos as $file) {
    $path = __DIR__ . '/../uploads/nid/' . basename((string) $file);
    if ($file && is_file($path)) {
        unlink($path);
    }
}
flash($approved ? 'Approved. The customer can book now, and the photos are deleted.' : 'Rejected. The photos are deleted.');
redirect($back);
