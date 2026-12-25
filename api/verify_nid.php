<?php
include 'db_connect.php';

if (!isset($_SESSION['client_id'])) {
    redirect("../login.php?error=loginrequired");
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$_POST && !$_FILES) {
    redirect("../dashboard.php?status=upload_error"); // PHP drops everything when the upload is too large
}
require_form("../dashboard.php");
$client_id = $_SESSION['client_id'];
$target_dir = __DIR__ . "/../uploads/nid/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0750, true);
}

/** Checks one uploaded photo and returns the new file name to store it under, or null. */
function check_photo(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        return null;
    }
    // Decide by the file's contents, never by the name the visitor gave it
    $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][@getimagesize($file['tmp_name'])[2] ?? 0] ?? null;
    return $extension ? bin2hex(random_bytes(16)) . ".$extension" : null; // a name nobody can guess
}

// A client who is verified, or waiting for a review, cannot replace the photos
$stmt = $conn->prepare("SELECT nid_verified, nid_front_url FROM clients WHERE id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();
if (!$client || $client['nid_verified'] || $client['nid_front_url']) {
    redirect("../dashboard.php");
}

$front = check_photo("nid_front");
$back = check_photo("nid_back");
if (
    !$front || !$back
    || !move_uploaded_file($_FILES['nid_front']['tmp_name'], $target_dir . $front)
    || !move_uploaded_file($_FILES['nid_back']['tmp_name'], $target_dir . $back)
) {
    redirect("../dashboard.php?status=upload_error");
}

$stmt = $conn->prepare("UPDATE clients SET nid_front_url = ?, nid_back_url = ? WHERE id = ?");
$stmt->bind_param("ssi", $front, $back, $client_id);
$stmt->execute();
redirect("../dashboard.php?status=nid_success");
