<?php
// Which start times are free on a day, as JSON: {"08:00": true, ...}
require '../includes/app.php';
$get = fn(string $k): string => is_scalar($_GET[$k] ?? null) ? (string) $_GET[$k] : '';
$moving = (int) $get('appointment_id');
$old = $moving ? row('SELECT hours FROM appointments WHERE id = ? AND client_id = ?', 'ii', $moving, client_id()) : null;
$visit = visit((int) $get('service_id'), (int) $get('size'), chosen_extras($_GET['extras'] ?? []));
$hours = (float) ($old['hours'] ?? $visit['hours'] ?? 2);
$free = [];
foreach (TIMES as $time) {
    $start = visit_start($get('day'), $time);
    $free[$time] = $start && slot_free($start, $hours, (int) $get('worker_id'), $old ? $moving : 0);
}
header('Content-Type: application/json');
echo json_encode($free);
