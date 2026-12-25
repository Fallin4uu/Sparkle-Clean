<?php
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['client_id'])) {
    redirect("../login.php?error=loginrequired");
}
require_form("../reviews.php");

$rating = (int) post('rating');
$comment = post('comment');
if ($rating < 1 || $rating > 5 || $comment === '') {
    redirect("../reviews.php?status=error");
}
$stmt = $conn->prepare("INSERT INTO reviews (client_id, rating, comment) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $_SESSION['client_id'], $rating, $comment);
$stmt->execute();
redirect("../reviews.php?status=success");
