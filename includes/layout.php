<?php
// The parts pages share: top bar, footer, drawings and small pieces.
require_once __DIR__ . '/app.php';

function icon(string $name): string
{
    return "<svg class=\"i\" aria-hidden=\"true\"><use href=\"#i-$name\"/></svg>";
}

/** Prints everything above the page's own content. */
function page_start(string $title, string $description = 'Home, office, carpet and move-out cleaning in Dhaka. See your price before you book.'): void
{
    $here = basename($_SERVER['SCRIPT_NAME']);
    $current = fn(string $page): string => $page === $here ? ' aria-current="page"' : '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | SparkleClean</title>
<meta name="description" content="<?= h($description) ?>">
<meta name="theme-color" content="#8fd3ff">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%238fd3ff'/%3E%3Cpath d='M16 4c1.500 8 4 10.500 12 12-8 1.500-10.500 4-12 12-1.500-8-4-10.500-12-12 8-1.500 10.500-4 12-12z' fill='%232746ff'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mona+Sans:wdth,wght@75..125,200..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="site.js" defer></script>
</head>
<body>
<?php readfile(__DIR__ . '/icons.svg'); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
<a class="logo" href="index.php">SparkleClean</a>
<div class="sheet" id="sheet">
<nav class="menu" aria-label="Main"><i></i>
<?php foreach (['services.php' => 'Services', 'fees.php' => 'Prices', 'workers.php' => 'Team', 'reviews.php' => 'Reviews', 'contact.php' => 'Contact'] as $page => $label): ?>
<a href="<?= $page ?>"<?= $current($page) ?>><?= $label ?></a>
<?php endforeach; ?>
</nav>
<?php if (is_admin() || client_id()): ?>
<details class="who">
<summary><?= h(is_admin() ? 'Admin' : $_SESSION['client_name']) ?><?= icon('down') ?></summary>
<ul>
<?php if (is_admin()): ?><li><a href="admin_dashboard.php"<?= $current('admin_dashboard.php') ?>>Admin area</a></li><?php endif; ?>
<?php if (client_id()): ?><li><a href="dashboard.php"<?= $current('dashboard.php') ?>>My cleanings</a></li><li><a href="profile.php"<?= $current('profile.php') ?>>Profile and password</a></li><?php endif; ?>
<li><a href="api/logout.php">Log out</a></li>
</ul>
</details>
<?php else: ?>
<nav class="menu" aria-label="Account"><a href="login.php"<?= $current('login.php') ?>>Log in</a></nav>
<?php endif; ?>
<?php if (!is_admin()): ?><a class="btn" href="schedule.php">Book</a><?php endif; ?>
</div>
<button class="burger" type="button" aria-expanded="false" aria-controls="sheet" aria-label="Menu"><?= icon('menu') ?></button>
</header>
<?php
    if (!empty($_SESSION['flash'])) {
        [$type, $message] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="say toast ' . h($type) . '" role="status"><span>' . h($message) . '</span><button type="button" aria-label="Close">' . icon('x') . '</button></div>';
    }
    echo '<main id="main">';
}

/** The coloured band with the page's heading. */
function page_head(string $title, string $text = '', string $extra = ''): void
{
    echo '<header class="head"><div class="in"><h1>' . h($title) . '</h1>' . ($text ? '<p class="lead">' . h($text) . '</p>' : '') . $extra . '</div></header>';
}

function page_end(): void
{
    ?>
</main>
<footer class="foot"><div class="in">
<div class="cols">
<div><h3>Book</h3><ul><?php foreach (services() as $service): ?><li><a href="schedule.php?service_id=<?= $service['id'] ?>"><?= h($service['service_name']) ?></a></li><?php endforeach; ?></ul></div>
<div><h3>SparkleClean</h3><ul><li><a href="fees.php">Prices</a></li><li><a href="workers.php">Team</a></li><li><a href="reviews.php">Reviews</a></li></ul></div>
<div><h3>Help</h3><ul><li><a href="faq.php">Questions</a></li><li><a href="contact.php">Contact</a></li><li><a href="dashboard.php">My cleanings</a></li></ul></div>
<div><h3>Rules</h3><ul><li><a href="terms.php">Terms</a></li><li><a href="privacy.php">Privacy</a></li><li><a href="admin_login.php">Staff login</a></li></ul></div>
</div>
<a class="word" href="index.php" aria-label="SparkleClean home page">SparkleClean</a>
<div class="end"><p>&copy; <?= date('Y') ?> SparkleClean. The team, prices and reviews shown are samples.</p><p>Designed and built by <a href="https://ashfaqaraf.github.io/">Ashfaq Rahman Khan Araf</a></p></div>
</div></footer>
</body>
</html>
<?php
}

function stars($rating): string
{
    $full = (int) round((float) $rating);
    return '<span class="rate" role="img" aria-label="' . $full . ' out of 5">' . str_repeat('★', $full) . '<b>' . str_repeat('★', 5 - $full) . '</b></span>';
}

/** Five stars to choose from. */
function star_input(string $id): string
{
    $html = '<div class="stars">';
    for ($n = 5; $n >= 1; $n--) {
        $html .= "<input type=\"radio\" name=\"rating\" id=\"$id$n\" value=\"$n\" required><label for=\"$id$n\" title=\"$n of 5\">★<span class=\"sr\">$n of 5</span></label>";
    }
    return $html . '</div>';
}

function status_tag(string $status): string
{
    [$kind, $text] = ['Pending' => ['wait', 'Waiting for us'], 'Confirmed' => ['good', 'Confirmed'], 'Completed' => ['', 'Done']][$status] ?? ['off', $status];
    return "<span class=\"tag $kind\">$text</span>";
}

/** <option> tags for a select. */
function options(array $choices, $selected): string
{
    $html = '';
    foreach ($choices as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $html;
}

/** One review, as shown on the home and review pages. */
function review_card(array $r): string
{
    return '<figure class="said">' . stars($r['rating']) . '<p>' . h($r['comment']) . '</p><figcaption><b>' . h($r['full_name']) . '</b>'
        . ($r['service_name'] ? ', ' . h($r['service_name']) : '') . ($r['worker'] ? ' with ' . h($r['worker']) : '') . '</figcaption></figure>';
}

function reviews(int $limit, int $offset = 0): array
{
    return rows('SELECT r.rating, r.comment, r.review_date, c.full_name, s.service_name, w.full_name AS worker FROM reviews r JOIN clients c ON c.id = r.client_id
        LEFT JOIN services s ON s.id = r.service_id LEFT JOIN workers w ON w.id = r.worker_id ORDER BY r.review_date DESC, r.id DESC LIMIT ? OFFSET ?', 'ii', $limit, $offset);
}

/** A drawn portrait, or the photo the admin added. */
function portrait(array $worker): string
{
    $photo = (string) $worker['photo_url'];
    if (str_starts_with($photo, 'uploads/')) {
        return '<img src="' . h($photo) . '" alt="">';
    }
    $kind = $worker['id'] % 4;
    $back = ['#ffd60a', '#8fd3ff', '#2746ff', '#ff9d76'][$kind];
    $skin = ['#a86a42', '#c48a5e', '#8c5636', '#b57749'][$kind];
    $shirt = ['#2746ff', '#fff', '#ffd60a', '#fff'][$kind];
    $face = "<rect x=\"86\" y=\"118\" width=\"28\" height=\"34\" fill=\"$skin\"/><ellipse cx=\"100\" cy=\"92\" rx=\"35\" ry=\"41\" fill=\"$skin\"/>"
        . '<g fill="#0f1c38"><circle cx="87" cy="92" r="4"/><circle cx="113" cy="92" r="4"/></g><path d="M86 108q14 14 28 0" fill="none" stroke="#0f1c38" stroke-width="4" stroke-linecap="round"/>';
    $over = [
        '<path d="M60 84a40 42 0 0 1 80 0z" fill="#fff"/><rect x="56" y="78" width="98" height="11" rx="5.500" fill="#0f1c38"/>',
        '<path fill-rule="evenodd" d="M100 32c-38 0-56 28-56 62 0 30 4 52 14 66h84c10-14 14-36 14-66 0-34-18-62-56-62zm0 24c20 0 32 16 32 38s-13 38-32 38-32-16-32-38 12-38 32-38z" fill="#2746ff"/>',
        '<path d="M62 90c-8-50 84-56 76 0-6-14-14-22-38-22s-32 8-38 22z" fill="#0f1c38"/><path d="M74 92a13 13 0 1 0 26 0 13 13 0 1 0-26 0zm26 0a13 13 0 1 0 26 0 13 13 0 1 0-26 0z" fill="none" stroke="#fff" stroke-width="4"/>',
        '<circle cx="100" cy="36" r="17" fill="#0f1c38"/><path d="M61 104c-10-66 88-66 78 0-3-22-10-30-18-36-14 8-34 10-44 6-8 8-13 16-16 30z" fill="#0f1c38"/>',
    ][$kind];
    return "<svg viewBox=\"0 0 200 200\" aria-hidden=\"true\"><rect width=\"200\" height=\"200\" fill=\"$back\"/><path d=\"M22 200c4-42 36-58 78-58s74 16 78 58z\" fill=\"$shirt\"/>$face$over<path d=\"M66 200v-30h68v30z\" fill=\"#0f1c38\" opacity=\".16\"/></svg>";
}

/** A drawing for each kind of service. */
function drawing(string $look): string
{
    $art = [
        'home' => '<path d="M40 200V104l120-82 120 82v96z" fill="#fff"/><path d="M22 116 160 20l138 96" fill="none" stroke="#0f1c38" stroke-width="16" stroke-linejoin="round" stroke-linecap="round"/><rect x="72" y="118" width="56" height="48" rx="6" fill="#ffd60a"/><path d="M100 118v48M72 142h56" stroke="#fff" stroke-width="6"/><path d="M180 200v-72a8 8 0 0 1 8-8h44a8 8 0 0 1 8 8v72z" fill="#2746ff"/><circle cx="226" cy="162" r="5" fill="#ffd60a"/><path class="twinkle" d="M268 30c3 15 7 19 22 22-15 3-19 7-22 22-3-15-7-19-22-22 15-3 19-7 22-22z" fill="#fff"/>',
        'office' => '<rect x="30" y="150" width="260" height="14" rx="7" fill="#fff"/><path d="M58 164v36M262 164v36" stroke="#fff" stroke-width="12"/><rect x="104" y="62" width="112" height="72" rx="8" fill="#2746ff"/><rect x="116" y="74" width="88" height="48" rx="3" fill="#8fd3ff"/><path d="M160 134v16M136 150h48" stroke="#8fd3ff" stroke-width="10" stroke-linecap="round"/><path d="M246 150v-34h26v34z" fill="#ffd60a"/><path d="M259 116c-20-4-22-26-12-38 12 8 14 24 12 38zm0 0c14-6 24-18 18-34-14 6-20 18-18 34z" fill="#5ccf86"/><path d="M52 150v-52l22-18 14 14" fill="none" stroke="#ffd60a" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="m80 100 22-14-4 24z" fill="#ffd60a"/>',
        'sofa' => '<path d="M20 184h280" stroke="#0f1c38" stroke-width="14" stroke-linecap="round" stroke-dasharray="1 20"/><rect x="66" y="56" width="188" height="92" rx="30" fill="#2746ff"/><rect x="36" y="90" width="52" height="80" rx="24" fill="#0f1c38"/><rect x="232" y="90" width="52" height="80" rx="24" fill="#0f1c38"/><rect x="78" y="112" width="164" height="50" rx="16" fill="#8fd3ff"/><path d="M160 112v50" stroke="#2746ff" stroke-width="6"/><rect x="96" y="76" width="48" height="48" rx="12" fill="#fff" transform="rotate(-10 120 100)"/>',
        'move' => '<rect x="46" y="96" width="120" height="104" rx="6" fill="#ffd60a"/><path d="M46 126h120" stroke="#0f1c38" stroke-width="6" opacity=".25"/><rect x="92" y="96" width="28" height="44" fill="#fff"/><rect x="178" y="126" width="96" height="74" rx="6" fill="#8fd3ff"/><rect x="214" y="126" width="24" height="32" fill="#fff"/><rect x="72" y="36" width="78" height="60" rx="6" fill="#fff"/><rect x="100" y="36" width="22" height="26" fill="#ffd60a"/><circle cx="226" cy="74" r="20" fill="none" stroke="#fff" stroke-width="11"/><path d="M246 74h46v18M274 74v14" fill="none" stroke="#fff" stroke-width="11" stroke-linecap="round" stroke-linejoin="round"/>',
    ][$look] ?? '';
    return "<svg viewBox=\"0 0 320 200\" aria-hidden=\"true\">$art</svg>";
}
