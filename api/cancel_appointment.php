<?php
require '../includes/app.php';
require_client();
require_form('../dashboard.php');

// Customers can cancel only their own visits, and only before they start
query("UPDATE appointments SET status = 'Cancelled' WHERE id = ? AND client_id = ? AND status IN ('Pending', 'Confirmed') AND appointment_date > NOW()", 'ii', (int) post('appointment_id'), client_id());
$conn->affected_rows ? flash('Your visit was cancelled.') : flash('That visit cannot be cancelled any more.', 'bad');
redirect('../dashboard.php');
