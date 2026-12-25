<?php
// Loaded first by every page: session, database connection and shared helpers.

error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? '1' : '0'); // errors go to the server log

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
    ]);
    session_start();
}
date_default_timezone_set('Asia/Dhaka');

// XAMPP defaults. On a real server set these environment variables instead of editing this file.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'sparkle_clean');
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+06:00'");
} catch (mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('The website cannot reach its database right now. Please try again later.');
}

// Files in api/ need ../ in front of every address
define('ROOT', basename(dirname($_SERVER['SCRIPT_NAME'])) === 'api' ? '../' : '');

const TIMES = ['08:00', '10:00', '12:00', '14:00', '16:00'];
const CLOSED_ON = 5;    // Friday
const DAYS_AHEAD = 30;  // how early a visit can be booked
const MAX_SIZE = 8;     // bedrooms, rooms or items in one visit
const LOOKS = ['home' => 'House', 'office' => 'Office', 'sofa' => 'Sofa', 'move' => 'Moving boxes'];

/* ---------- Database ---------- */

/** Runs a prepared query and returns its result (or true for INSERT, UPDATE and DELETE). */
function query(string $sql, string $types = '', ...$params)
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result() ?: true;
}

function rows(string $sql, string $types = '', ...$params): array
{
    return query($sql, $types, ...$params)->fetch_all(MYSQLI_ASSOC);
}

function row(string $sql, string $types = '', ...$params): ?array
{
    return query($sql, $types, ...$params)->fetch_assoc();
}

/** The first column of the first row. */
function value(string $sql, string $types = '', ...$params)
{
    return query($sql, $types, ...$params)->fetch_row()[0] ?? null;
}

/* ---------- Forms ---------- */

/** Escapes text for HTML. */
function h($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header("Location: $to");
    exit;
}

/** Text from a submitted form, trimmed. Never fails on missing or odd input. */
function post(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Shows a message on the next page. $type is good, info, warn or bad. */
function flash(string $message, string $type = 'good'): void
{
    $_SESSION['flash'] = [$type, $message];
}

/** Sends the visitor back to a form with a message, and keeps what they typed (never passwords). */
function fail(string $back, string $message): never
{
    flash($message, 'bad');
    $_SESSION['old'] = array_filter($_POST, fn($v, $k) => is_string($v) && !str_contains($k, 'password') && $k !== 'csrf', ARRAY_FILTER_USE_BOTH);
    redirect($back);
}

/** What the visitor typed before a form came back with a problem. */
function old(string $name, $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return (string) ($old[$name] ?? $default);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Hidden field that proves a form was sent from this website. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Stops anything that is not a genuine form submission. $back is where to send the visitor. */
function require_form(string $back): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($back);
    }
    if (!hash_equals(csrf_token(), post('csrf'))) {
        fail($back, 'The page was open for too long. Please try again.');
    }
}

/* ---------- People ---------- */

function client_id(): int
{
    return (int) ($_SESSION['client_id'] ?? 0);
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_client(): void
{
    if (!client_id()) {
        flash('Please log in first.', 'info');
        redirect(ROOT . 'login.php');
    }
}

/** Eight wrong passwords for one name pause its login for 15 minutes. */
function too_many_tries(string $who): bool
{
    return value('SELECT COUNT(*) FROM login_attempts WHERE who = ? AND tried_at > NOW() - INTERVAL 15 MINUTE', 's', $who) >= 8;
}

function count_try(string $who, bool $worked): void
{
    if ($worked) {
        query('DELETE FROM login_attempts WHERE who = ? OR tried_at < NOW() - INTERVAL 1 DAY', 's', $who);
    } else {
        query('INSERT INTO login_attempts (who) VALUES (?)', 's', $who);
    }
}

// A suspended account is signed out on its next page
if (client_id()) {
    $me = row('SELECT full_name FROM clients WHERE id = ? AND is_active = 1', 'i', client_id());
    if ($me) {
        $_SESSION['client_name'] = $me['full_name'];
    } else {
        unset($_SESSION['client_id'], $_SESSION['client_name']);
        flash('You have been signed out. Contact us if you think this is a mistake.', 'warn');
    }
}

/* ---------- Prices and times ---------- */

function services(): array
{
    static $services = null;
    return $services ??= array_column(rows('SELECT * FROM services WHERE is_active = 1 ORDER BY id'), null, 'id');
}

function extras(): array
{
    static $extras = null;
    return $extras ??= array_column(rows('SELECT * FROM extras WHERE is_active = 1 ORDER BY id'), null, 'id');
}

function team(): array
{
    static $team = null;
    return $team ??= array_column(rows('SELECT w.*, AVG(r.rating) AS average, COUNT(r.id) AS votes FROM workers w LEFT JOIN reviews r ON r.worker_id = w.id WHERE w.is_active = 1 GROUP BY w.id ORDER BY w.id'), null, 'id');
}

/** Extra ids from a form or address, only the ones that exist. */
function chosen_extras($ids): array
{
    return array_values(array_intersect(array_keys(extras()), array_map('intval', array_filter((array) $ids, 'is_scalar'))));
}

/** Works out the price and length of a visit. Returns null when the choice does not exist. */
function visit(int $service_id, int $size, array $extra_ids): ?array
{
    $service = services()[$service_id] ?? null;
    if (!$service || $size < 1 || $size > MAX_SIZE) {
        return null;
    }
    $chosen = array_intersect_key(extras(), array_flip($extra_ids));
    return [
        'service' => $service,
        'size' => $size,
        'extras' => $chosen,
        'total' => $service['base_fee'] + ($size - 1) * $service['unit_fee'] + array_sum(array_column($chosen, 'fee')),
        'hours' => $service['hours'] + ($size - 1) * $service['unit_hours'] + count($chosen) * 0.5,
    ];
}

/** A day and time from a form, or null when we do not work then. */
function visit_start(string $day, string $time): ?DateTime
{
    $start = DateTime::createFromFormat('!Y-m-d H:i', "$day $time");
    $fits = $start && $start->format('Y-m-d H:i') === "$day $time" && in_array($time, TIMES, true) && $start->format('w') != CLOSED_ON
        && $start > new DateTime('tomorrow') && $start < new DateTime('+' . (DAYS_AHEAD + 1) . ' days');
    return $fits ? $start : null;
}

/** Is somebody free then? One cleaner does one visit at a time. $except is a booking that is being moved. */
function slot_free(DateTime $start, float $hours, int $worker = 0, int $except = 0): bool
{
    $end = (clone $start)->modify('+' . (int) round($hours * 60) . ' minutes');
    $busy = rows("SELECT worker_id FROM appointments WHERE status IN ('Pending', 'Confirmed') AND id <> ? AND appointment_date < ? AND appointment_date + INTERVAL ROUND(hours * 60) MINUTE > ?",
        'iss', $except, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s'));
    return count($busy) < count(team()) && (!$worker || !in_array($worker, array_column($busy, 'worker_id')));
}

/** The next days a visit can be booked on. */
function open_days(int $count = 12): array
{
    $days = [];
    for ($day = new DateTime('tomorrow'); count($days) < $count; $day->modify('+1 day')) {
        if ($day->format('w') != CLOSED_ON) {
            $days[] = clone $day;
        }
    }
    return $days;
}

/** "3 bedrooms", "1 item" */
function size_text(array $service, int $size): string
{
    return $size . ' ' . $service['unit_name'] . ($size === 1 ? '' : 's');
}

function hours_text($hours): string
{
    $hours = (float) $hours;
    return rtrim(rtrim(number_format($hours, 1), '0'), '.') . ($hours == 1 ? ' hour' : ' hours');
}

function taka($amount): string
{
    return '৳' . number_format((float) $amount);
}

function when($date): string
{
    return str_replace(':00', '', (new DateTime($date))->format('l j F, g:i a'));
}
