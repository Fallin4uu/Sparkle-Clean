<?php
// Loaded first by every page: session, database connection and shared helpers.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
    ]);
    session_start();
}

// XAMPP defaults. On a real server set these environment variables instead of editing this file.
$servername = getenv('DB_HOST') ?: "localhost";
$username = getenv('DB_USER') ?: "root";
$password = getenv('DB_PASSWORD') ?: "";
$dbname = getenv('DB_NAME') ?: "sparkle_clean";

// Create connection
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die("The website cannot reach its database right now. Please try again later.");
}

/** Escapes text for HTML. */
function h($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header("Location: $to");
    exit();
}

/** Text from a submitted form, trimmed. Never fails on missing or odd input. */
function post(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Hidden field that proves a form was sent from this website. */
function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

/** Stops anything that is not a genuine form submission. $back is where to send the visitor. */
function require_form(string $back): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirect($back);
    }
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        redirect($back . (str_contains($back, '?') ? '&' : '?') . 'status=expired');
    }
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}
