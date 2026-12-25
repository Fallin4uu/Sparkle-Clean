<?php
// Everything an admin can change, except NID checks
require '../includes/app.php';
if (!is_admin()) {
    http_response_code(403);
    die('Access denied.');
}
$id = (int) post('id');
$number = fn(string $name, float $max): float => is_numeric(post($name)) ? max(0, min($max, (float) post($name))) : 0;
$page = fn(string $tab): string => "../admin_dashboard.php?tab=$tab";
require_form($page('bookings'));

switch (post('action')) {
    case 'appointment':
        $status = post('appointment_status');
        $visit = row('SELECT * FROM appointments WHERE id = ?', 'i', $id);
        $back = '../admin_dashboard.php';
        if (!$visit || !in_array($status, ['Confirmed', 'Completed', 'Cancelled'], true) || !in_array($visit['status'], ['Pending', 'Confirmed'], true)) {
            fail($back, 'That visit cannot be changed.');
        }
        if ($status === 'Completed' && new DateTime($visit['appointment_date']) > new DateTime()) {
            fail($back, 'That visit has not started yet.');
        }
        $worker = (int) post('worker_id') ?: (int) $visit['worker_id'];
        if ($status === 'Confirmed') {
            query("SELECT GET_LOCK('sparkle_booking', 10)"); // so two visits cannot get the same cleaner
            $free = array_filter(array_keys(team()), fn($w) => slot_free(new DateTime($visit['appointment_date']), (float) $visit['hours'], $w, $id));
            $worker = $worker ?: (int) reset($free);
            if (!in_array($worker, $free)) {
                fail($back, $worker ? 'That cleaner has another visit then. Please choose somebody else.' : 'Nobody is free then.');
            }
        }
        query('UPDATE appointments SET status = ?, worker_id = NULLIF(?, 0) WHERE id = ?', 'sii', $status, $worker, $id);
        flash(['Confirmed' => 'Confirmed. The customer sees who is coming.', 'Completed' => 'Marked as done.', 'Cancelled' => 'The visit was cancelled.'][$status]);
        redirect($back);

    case 'worker':
        $back = $page('team');
        if (post('full_name') === '' || mb_strlen(post('full_name')) > 150 || mb_strlen(post('specialty')) > 100 || mb_strlen(post('bio')) > 600) {
            fail($back, 'Please enter the name.');
        }
        $photo = null;
        $file = $_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            $type = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 5 * 1024 * 1024 ? [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][@getimagesize($file['tmp_name'])[2] ?? 0] ?? null : null;
            $photo = 'uploads/team/' . bin2hex(random_bytes(12)) . ".$type";
            is_dir('../uploads/team') || mkdir('../uploads/team', 0755, true);
            if (!$type || !move_uploaded_file($file['tmp_name'], "../$photo")) {
                fail($back, 'Please use a JPG, PNG or WebP photo, up to 5 MB.');
            }
        }
        $active = post('is_active') === '1' ? 1 : 0;
        if ($id) {
            $old = (string) value('SELECT photo_url FROM workers WHERE id = ?', 'i', $id);
            query('UPDATE workers SET full_name = ?, specialty = ?, bio = ?, is_active = ?, photo_url = COALESCE(?, photo_url) WHERE id = ?', 'sssisi', post('full_name'), post('specialty'), post('bio'), $active, $photo, $id);
            if ($photo && str_starts_with($old, 'uploads/team/') && is_file('../uploads/team/' . basename($old))) {
                unlink('../uploads/team/' . basename($old));
            }
        } else {
            query('INSERT INTO workers (full_name, specialty, bio, is_active, photo_url, hire_date) VALUES (?, ?, ?, ?, ?, CURDATE())', 'sssis', post('full_name'), post('specialty'), post('bio'), $active, $photo);
        }
        flash('The team was saved.');
        redirect($back);

    case 'service':
        $back = $page('services');
        $look = isset(LOOKS[post('look')]) ? post('look') : 'home';
        if (post('service_name') === '' || mb_strlen(post('service_name')) > 100 || post('unit_name') === '' || mb_strlen(post('unit_name')) > 30 || mb_strlen(post('includes')) > 1000) {
            fail($back, 'Please enter the name and what the price is for.');
        }
        $values = [post('service_name'), post('description'), post('includes'), $look, $number('base_fee', 999999), $number('unit_fee', 999999), post('unit_name'), max(0.5, $number('hours', 12)), $number('unit_hours', 6), post('is_active') === '1' ? 1 : 0];
        $id ? query('UPDATE services SET service_name = ?, description = ?, includes = ?, look = ?, base_fee = ?, unit_fee = ?, unit_name = ?, hours = ?, unit_hours = ?, is_active = ? WHERE id = ?', 'ssssddsddii', ...[...$values, $id])
            : query('INSERT INTO services (service_name, description, includes, look, base_fee, unit_fee, unit_name, hours, unit_hours, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 'ssssddsddi', ...$values);
        flash('The service was saved. Visits that are already booked keep their price.');
        redirect($back);

    case 'extra':
        if (post('name') === '' || mb_strlen(post('name')) > 100) {
            fail($page('services'), 'Please enter a name for the extra.');
        }
        $values = [post('name'), $number('fee', 99999), post('is_active') === '1' ? 1 : 0];
        $id ? query('UPDATE extras SET name = ?, fee = ?, is_active = ? WHERE id = ?', 'sdii', ...[...$values, $id]) : query('INSERT INTO extras (name, fee, is_active) VALUES (?, ?, ?)', 'sdi', ...$values);
        flash('The extra was saved.');
        redirect($page('services'));

    case 'suspend':
    case 'restore':
        query('UPDATE clients SET is_active = ? WHERE id = ?', 'ii', post('action') === 'restore' ? 1 : 0, $id);
        flash(post('action') === 'restore' ? 'The account works again.' : 'The account is suspended.');
        redirect($page('customers'));

    case 'password_link':
        $token = bin2hex(random_bytes(24));
        $name = value('SELECT full_name FROM clients WHERE id = ?', 'i', $id);
        if ($name !== null) {
            query('UPDATE clients SET reset_hash = ?, reset_until = NOW() + INTERVAL 1 DAY WHERE id = ?', 'si', hash('sha256', $token), $id);
            $folder = dirname($_SERVER['SCRIPT_NAME'], 2);
            $_SESSION['reset_link'] = [$name, (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim($folder, '/\\') . "/reset.php?token=$token"];
        }
        redirect($page('customers'));

    case 'delete_review':
        query('DELETE FROM reviews WHERE id = ?', 'i', $id);
        flash('The review was deleted.');
        redirect($page('reviews'));

    case 'message_read':
        query('UPDATE contact_messages SET is_read = 1 WHERE id = ?', 'i', $id);
        redirect($page('messages'));

    case 'password':
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), (string) value('SELECT password FROM admins WHERE id = ?', 'i', $_SESSION['admin_id']))) {
            fail($page('password'), 'Your current password is not right.');
        }
        if (strlen($new) < 8) {
            fail($page('password'), 'Please use a password with at least 8 characters.');
        }
        query('UPDATE admins SET password = ? WHERE id = ?', 'si', password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']);
        session_regenerate_id(true);
        flash('Your password was changed.');
        redirect($page('password'));
}
redirect($page('bookings'));
