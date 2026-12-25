<?php
// Saves a client's rating of a team member (form on workers.php)
require_once "api/db_connect.php";

if (!isset($_SESSION['client_id'])) {
    redirect("login.php?error=loginrequired");
}
require_form("workers.php");

$worker_id = (int) post('worker_id');
$rating = (int) post('rating');
$comment = post('comment');

$stmt = $conn->prepare("SELECT id FROM workers WHERE id = ? AND is_active = TRUE");
$stmt->bind_param("i", $worker_id);
$stmt->execute();
if ($stmt->get_result()->num_rows !== 1 || $rating < 1 || $rating > 5) {
    redirect("workers.php?status=invalid");
}

// One rating per client and worker: rating again replaces the old one
$stmt = $conn->prepare("INSERT INTO ratings (worker_id, client_id, rating, comment) VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)");
$stmt->bind_param("iiis", $worker_id, $_SESSION['client_id'], $rating, $comment);
$stmt->execute();
redirect("workers.php?status=success");
