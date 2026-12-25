<?php
require '../includes/app.php';
require_client();
$back = '../dashboard.php#check';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES) {
    fail($back, 'The photos are too large. Each one can have up to 5 MB.'); // PHP drops everything when an upload is too large
}
require_form($back);
$folder = __DIR__ . '/../uploads/nid/';
if (!is_dir($folder)) {
    mkdir($folder, 0750, true);
}

/** Checks one uploaded photo and returns the new file name to store it under, or null. */
function check_photo(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        return null;
    }
    // Decide by the file's contents, never by the name the visitor gave it
    $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][@getimagesize($file['tmp_name'])[2] ?? 0] ?? null;
    return $extension ? bin2hex(random_bytes(16)) . ".$extension" : null; // a name nobody can guess
}

// Somebody who is verified, or waiting for the check, cannot replace the photos
$client = row('SELECT nid_verified, nid_front_url FROM clients WHERE id = ?', 'i', client_id());
if ($client['nid_verified'] || $client['nid_front_url']) {
    redirect($back);
}
$front = check_photo('nid_front');
$rear = check_photo('nid_back');
if (!$front || !$rear || !move_uploaded_file($_FILES['nid_front']['tmp_name'], $folder . $front) || !move_uploaded_file($_FILES['nid_back']['tmp_name'], $folder . $rear)) {
    fail($back, 'Please add two JPG or PNG photos, up to 5 MB each.');
}
query('UPDATE clients SET nid_front_url = ?, nid_back_url = ? WHERE id = ?', 'ssi', $front, $rear, client_id());
flash('Thank you. We will check your NID soon.');
redirect($back);
