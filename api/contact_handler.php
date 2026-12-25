<?php
require '../includes/app.php';
$back = '../contact.php';
require_form($back);

if (post('name') === '' || mb_strlen(post('name')) > 150 || !filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 100 || post('message') === '' || mb_strlen(post('message')) > 3000) {
    fail($back, 'Please enter your name, a valid email and a message.');
}
query('INSERT INTO contact_messages (full_name, email, message) VALUES (?, ?, ?)', 'sss', post('name'), post('email'), post('message'));
flash('Your message was sent.');
redirect($back);
