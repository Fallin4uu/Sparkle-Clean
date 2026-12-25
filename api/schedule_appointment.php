<?php
// Saves a new visit, or moves an existing one when appointment_id is given
require '../includes/app.php';
require_client();
$moving = (int) post('appointment_id');
$back = '../schedule.php?' . http_build_query($moving ? ['change' => $moving] : ['service_id' => (int) post('service_id'), 'size' => (int) post('size'), 'extras' => chosen_extras($_POST['extras'] ?? [])]);
require_form($back);

if (!value('SELECT nid_verified FROM clients WHERE id = ?', 'i', client_id())) { // only after the NID check
    flash('We check your NID once before the first visit.', 'info');
    redirect('../dashboard.php#check');
}
$start = visit_start(post('day'), post('time'));
if (!$start) {
    fail($back, 'Please choose one of the days and times shown.');
}
$worker = (int) post('worker_id');
if ($worker && !isset(team()[$worker])) {
    fail($back, 'That cleaner is not available. Please choose somebody else.');
}

if ($moving) {
    $old = row("SELECT hours, worker_id FROM appointments WHERE id = ? AND client_id = ? AND status IN ('Pending', 'Confirmed') AND appointment_date > NOW()", 'ii', $moving, client_id());
    if (!$old) {
        flash('That visit cannot be moved any more.', 'bad');
        redirect('../dashboard.php');
    }
    $hours = (float) $old['hours'];
} else {
    $visit = visit((int) post('service_id'), (int) post('size'), chosen_extras($_POST['extras'] ?? []));
    if (!$visit) {
        fail($back, 'Please choose a service and a size from 1 to ' . MAX_SIZE . '.');
    }
    if (post('address') === '' || mb_strlen(post('address')) > 500 || mb_strlen(post('notes')) > 1000) {
        fail($back, 'Please enter the address of the visit.');
    }
    $hours = $visit['hours'];
}

// One booking at a time, so two people cannot take the last free cleaner together
query("SELECT GET_LOCK('sparkle_booking', 10)");
if (!slot_free($start, $hours, $worker, $moving)) {
    query("SELECT RELEASE_LOCK('sparkle_booking')");
    fail($back, 'Somebody has just taken that time. Please choose another one.');
}
$at = $start->format('Y-m-d H:i:s');
if ($moving) {
    query("UPDATE appointments SET appointment_date = ?, worker_id = NULLIF(?, 0), status = 'Pending' WHERE id = ?", 'sii', $at, $worker, $moving);
} else {
    $conn->begin_transaction();
    query('INSERT INTO appointments (client_id, service_id, size, worker_id, appointment_date, hours, total, address, notes) VALUES (?, ?, ?, NULLIF(?, 0), ?, ?, ?, ?, ?)', 'iiiisddss',
        client_id(), $visit['service']['id'], $visit['size'], $worker, $at, $hours, $visit['total'], post('address'), post('notes'));
    $id = $conn->insert_id;
    foreach ($visit['extras'] as $extra) {
        query('INSERT INTO appointment_extras (appointment_id, extra_id, name, fee) VALUES (?, ?, ?, ?)', 'iisd', $id, $extra['id'], $extra['name'], $extra['fee']);
    }
    $conn->commit();
    query("UPDATE clients SET address = ? WHERE id = ? AND (address IS NULL OR address = '')", 'si', post('address'), client_id());
}
query("SELECT RELEASE_LOCK('sparkle_booking')");
flash(($moving ? 'Your visit was moved to ' : 'Booked for ') . when($at) . '. We will confirm it soon.');
redirect('../dashboard.php');
