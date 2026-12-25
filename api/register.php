<?php
require '../includes/app.php';
$back = '../registration.php';
require_form($back);
$password = (string) ($_POST['password'] ?? '');

if (post('full_name') === '' || mb_strlen(post('full_name')) > 150) {
    fail($back, 'Please enter your name.');
}
if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 100) {
    fail($back, 'Please enter a valid email address.');
}
if (!preg_match('/^\+?[\d\s-]{7,20}$/', post('phone_number'))) {
    fail($back, 'Please enter a valid phone number.');
}
if (!preg_match('/^(\d{10}|\d{13}|\d{17})$/', post('nid_number'))) { // the lengths of Bangladeshi NID numbers
    fail($back, 'An NID number has 10, 13 or 17 digits.');
}
if (strlen($password) < 8) {
    fail($back, 'Please use a password with at least 8 characters.');
}
try {
    query('INSERT INTO clients (full_name, email, password, phone_number, nid_number) VALUES (?, ?, ?, ?, ?)', 'sssss',
        post('full_name'), post('email'), password_hash($password, PASSWORD_DEFAULT), post('phone_number'), post('nid_number'));
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) { // duplicate email
        fail($back, 'This email already has an account. Try logging in.');
    }
    throw $e;
}
flash('Your account is ready. Please log in.');
redirect('../login.php');
