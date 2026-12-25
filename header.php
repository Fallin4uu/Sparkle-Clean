<?php
require_once __DIR__ . '/api/db_connect.php';
$current_page = basename($_SERVER['SCRIPT_NAME']);
$nav_link = function (string $page, string $label, string $class = '') use ($current_page): void {
    $class = trim($class . ($page === $current_page ? ' active' : ''));
    echo '<li><a href="' . $page . '"' . ($class ? ' class="' . $class . '"' : '') . '>' . $label . '</a></li>';
};
?>
<header class="main-header">
    <div class="container">
        <h1><a href="home.php">SparkleClean</a></h1>
        <nav>
            <ul>
                <?php
                $nav_link('services.php', 'Services');
                $nav_link('fees.php', 'Pricing');
                $nav_link('reviews.php', 'Reviews');
                $nav_link('workers.php', 'Our Team');
                $nav_link('contact.php', 'Contact');
                if (isset($_SESSION['client_id'])) {
                    // Links for logged-in users
                    $nav_link('dashboard.php', 'Dashboard');
                    $nav_link('schedule.php', 'Schedule');
                    $nav_link('api/logout.php', 'Logout', 'btn-nav');
                } else {
                    // Links for guests
                    $nav_link('login.php', 'Login');
                    $nav_link('registration.php', 'Register', 'btn-nav');
                }
                ?>
            </ul>
        </nav>
    </div>
</header>
<?php if (($_GET['status'] ?? '') === 'expired'): ?>
    <div class="container"><div class="alert alert-danger">Your session expired. Please try again.</div></div>
<?php endif; ?>
