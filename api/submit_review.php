<?php
require '../includes/app.php';
require_client();
$back = '../dashboard.php#past';
require_form($back);

$rating = (int) post('rating');
if ($rating < 1 || $rating > 5 || post('comment') === '' || mb_strlen(post('comment')) > 1000) {
    fail($back, 'Please choose from 1 to 5 stars and write a few words.');
}
// Only for a finished visit of this customer, and once for each visit
query("INSERT IGNORE INTO reviews (client_id, service_id, worker_id, appointment_id, rating, comment)
    SELECT client_id, service_id, worker_id, id, ?, ? FROM appointments WHERE id = ? AND client_id = ? AND status = 'Completed'", 'isii', $rating, post('comment'), (int) post('appointment_id'), client_id());
$conn->affected_rows ? flash('Thank you. Your review is on the site.') : flash('That visit cannot be reviewed.', 'bad');
redirect($back);
