<?php
require 'includes/layout.php';
if (!is_admin()) {
    redirect('admin_login.php');
}
$waiting = (int) value("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'");
$ids = rows('SELECT id, full_name, email, nid_number FROM clients WHERE nid_front_url IS NOT NULL AND nid_verified = 0 ORDER BY id');
$unread = (int) value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$tabs = ['bookings' => ['Bookings', $waiting], 'customers' => ['Customers', count($ids)], 'team' => ['Team', 0], 'services' => ['Services', 0], 'reviews' => ['Reviews', 0], 'messages' => ['Messages', $unread], 'password' => ['Password', 0]];
$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'bookings';
$start = fn(string $action, $id = 0): string => '<form class="form" action="api/admin_update.php" method="post" enctype="multipart/form-data">' . csrf_field() . "<input type=\"hidden\" name=\"action\" value=\"$action\"><input type=\"hidden\" name=\"id\" value=\"" . (int) $id . '">';
$button = fn(string $action, $id, string $label, string $class = 'line', string $ask = ''): string => str_replace('class="form"', 'class="row"', $start($action, $id)) . "<button class=\"btn $class sm\"" . ($ask ? ' data-confirm="' . h($ask) . '"' : '') . ">$label</button></form>";
page_start($tabs[$tab][0]);
page_head($tab === 'bookings' ? 'Bookings' : $tabs[$tab][0]);
?>
<div class="band tight"><div class="in">
<nav class="tabs" aria-label="Admin"><?php foreach ($tabs as $key => [$label, $n]): ?><a href="admin_dashboard.php?tab=<?= $key ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= $label ?><?= $n ? " <span class=\"count\">$n</span>" : '' ?></a><?php endforeach; ?></nav>
<?php if ($tab === 'bookings'):
    $lists = ['waiting' => ['To confirm', "a.status = 'Pending'", 'a.appointment_date'], 'coming' => ['Coming up', "a.status = 'Confirmed' AND a.appointment_date >= CURDATE()", 'a.appointment_date'],
        'close' => ['To close', "a.status = 'Confirmed' AND a.appointment_date < NOW()", 'a.appointment_date'], 'past' => ['Finished', "a.status IN ('Completed', 'Cancelled')", 'a.appointment_date DESC']];
    $show = is_string($_GET['show'] ?? null) && isset($lists[$_GET['show']]) ? $_GET['show'] : ($waiting ? 'waiting' : 'coming');
    $money = row("SELECT COALESCE(SUM(IF(status = 'Completed', total, 0)), 0) AS earned, COALESCE(SUM(IF(status = 'Confirmed', total, 0)), 0) AS planned FROM appointments WHERE appointment_date >= DATE_FORMAT(NOW(), '%Y-%m-01') AND appointment_date < DATE_FORMAT(NOW(), '%Y-%m-01') + INTERVAL 1 MONTH");
    $list = rows("SELECT a.*, c.full_name, c.phone_number, c.email, s.service_name, s.unit_name, w.full_name AS worker, (SELECT GROUP_CONCAT(x.name ORDER BY x.id SEPARATOR ', ') FROM appointment_extras x WHERE x.appointment_id = a.id) AS extras
        FROM appointments a JOIN clients c ON c.id = a.client_id JOIN services s ON s.id = a.service_id LEFT JOIN workers w ON w.id = a.worker_id WHERE {$lists[$show][1]} ORDER BY {$lists[$show][2]} LIMIT 100"); ?>
<ul class="nums"><li><b><?= $waiting ?></b><span>to confirm</span></li><li><b><?= value("SELECT COUNT(*) FROM appointments WHERE status = 'Confirmed' AND DATE(appointment_date) = CURDATE()") ?></b><span>visits today</span></li><li><b><?= taka($money['earned']) ?></b><span>earned this month</span></li><li><b><?= taka($money['planned']) ?></b><span>still planned this month</span></li></ul>
<nav class="row show" aria-label="Which bookings"><?php foreach ($lists as $key => [$label]): ?><a class="btn sm<?= $key === $show ? '' : ' line' ?>" href="admin_dashboard.php?show=<?= $key ?>"<?= $key === $show ? ' aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach; ?></nav>
<?php if ($list): ?><ul class="items jobs"><?php foreach ($list as $a): $d = strtotime($a['appointment_date']); ?>
<li><div class="with"><div class="date"><b><?= date('j', $d) ?></b><?= date('M', $d) ?></div><div><h3><?= h($a['full_name']) ?></h3><p><?= h($a['service_name']) ?>, <?= h(size_text($a, (int) $a['size']) . ($a['extras'] ? ', ' . mb_strtolower($a['extras']) : '')) ?><?= $a['total'] !== null ? '. ' . taka($a['total']) : '' ?></p>
<p><?= h(when($a['appointment_date'])) ?>, about <?= hours_text($a['hours']) ?></p><p class="mute"><?= h($a['address']) ?>. <a href="tel:<?= h($a['phone_number']) ?>"><?= h($a['phone_number']) ?></a></p><?php if ($a['notes']): ?><p class="quote"><?= h($a['notes']) ?></p><?php endif; ?></div></div>
<?php if (in_array($a['status'], ['Pending', 'Confirmed'])): ?><form class="row" action="api/admin_update.php" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="appointment"><input type="hidden" name="id" value="<?= $a['id'] ?>">
<select name="worker_id" aria-label="Cleaner"><?= options(['0' => 'Whoever is free'] + array_column(team(), 'full_name', 'id'), $a['worker_id'] ?? 0) ?></select>
<button class="btn act sm" name="appointment_status" value="Confirmed"><?= $a['status'] === 'Pending' ? 'Confirm' : 'Save cleaner' ?></button><?php if ($d < time()): ?><button class="btn sm" name="appointment_status" value="Completed">Done and paid</button><?php endif; ?><button class="btn no sm" name="appointment_status" value="Cancelled" data-confirm="The customer will see that this visit is cancelled.">Cancel visit</button></form>
<?php else: ?><div class="tags"><?= status_tag($a['status']) ?><?php if ($a['worker']): ?><span class="tag"><?= h($a['worker']) ?></span><?php endif; ?></div><?php endif; ?></li>
<?php endforeach; ?></ul><?php else: ?><div class="empty"><h3>Nothing here</h3><p>New bookings appear under To confirm.</p></div><?php endif; ?>

<?php elseif ($tab === 'customers'):
    $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $people = rows("SELECT c.*, (SELECT COUNT(*) FROM appointments a WHERE a.client_id = c.id AND a.status = 'Completed') AS visits FROM clients c WHERE CONCAT_WS(' ', full_name, email, phone_number) LIKE ? ORDER BY id DESC LIMIT 200", 's', "%$q%");
    $link = $_SESSION['reset_link'] ?? null;
    unset($_SESSION['reset_link']); ?>
<?php if ($link): ?><div class="panel flat" style="margin-bottom:32px"><h3>Password link for <?= h($link[0]) ?></h3><p style="margin:8px 0 14px">Send it to them. It works once, for 24 hours, and is shown only now.</p><input readonly value="<?= h($link[1]) ?>" aria-label="Password link"></div><?php endif; ?>
<?php if ($ids): ?><h2 class="gap">NID checks</h2><ul class="items" style="margin-bottom:56px"><?php foreach ($ids as $c): ?>
<li><div class="with"><div class="row nid"><?php foreach (['front', 'back'] as $side): ?><a href="api/nid_image.php?client=<?= $c['id'] ?>&amp;side=<?= $side ?>" target="_blank"><img src="api/nid_image.php?client=<?= $c['id'] ?>&amp;side=<?= $side ?>" alt="NID <?= $side ?>"></a><?php endforeach; ?></div><div><h3><?= h($c['full_name']) ?></h3><p>NID <?= h($c['nid_number']) ?></p><p class="mute"><?= h($c['email']) ?></p></div></div>
<form class="row" action="api/admin_verify_handler.php" method="post"><?= csrf_field() ?><input type="hidden" name="client_id" value="<?= $c['id'] ?>"><button class="btn act sm" name="action" value="approve">Approve</button><button class="btn no sm" name="action" value="reject" data-confirm="The photos are deleted and the customer can send new ones.">Reject</button></form></li>
<?php endforeach; ?></ul><?php endif; ?>
<form class="row look"><input type="hidden" name="tab" value="customers"><input type="search" name="q" value="<?= h($q) ?>" placeholder="Name, email or phone" aria-label="Search"><button class="btn">Search</button></form>
<?php if ($people): ?><div class="table"><table><thead><tr><th>Name</th><th>Contact</th><th>Visits</th><th>Since</th><th>Actions</th></tr></thead><tbody><?php foreach ($people as $c): ?>
<tr><td><b><?= h($c['full_name']) ?></b> <?php if (!$c['is_active']): ?><span class="tag off">Suspended</span><?php elseif (!$c['nid_verified']): ?><span class="tag wait">NID not checked</span><?php endif; ?></td><td><?= h($c['email']) ?><br><?= h($c['phone_number']) ?></td><td><?= $c['visits'] ?></td><td><?= date('j M Y', strtotime($c['registered_at'])) ?></td>
<td><div class="row"><?= $button('password_link', $c['id'], 'Password link') ?><?= $c['is_active'] ? $button('suspend', $c['id'], 'Suspend', 'no', $c['full_name'] . ' will be signed out and cannot book.') : $button('restore', $c['id'], 'Restore', '') ?></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php else: ?><p class="mute">Nobody matches.</p><?php endif; ?>

<?php elseif ($tab === 'team'):
    $form = function (array $w = []) use ($start) { ?>
<?= $start('worker', $w['id'] ?? 0) ?><label class="f">Name <input name="full_name" maxlength="150" value="<?= h($w['full_name'] ?? '') ?>" required></label><label class="f">Works best on <input name="specialty" maxlength="100" value="<?= h($w['specialty'] ?? '') ?>" placeholder="Homes"></label><label class="f">About <textarea name="bio" rows="3" maxlength="600"><?= h($w['bio'] ?? '') ?></textarea></label><label class="f">Photo <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>Without a photo, a drawing is shown</small></label><label class="tick"><input type="checkbox" name="is_active" value="1"<?= ($w['is_active'] ?? 1) ? ' checked' : '' ?>>Takes bookings</label><div class="row" style="margin:0"><button class="btn act">Save</button><button type="button" class="btn line" data-close>Close</button></div></form>
<?php }; ?>
<div class="between"><h2>Cleaners</h2><button type="button" class="btn act" data-open="new-worker"><?= icon('plus') ?>Add a cleaner</button></div><dialog id="new-worker"><h2>New cleaner</h2><?php $form(); ?></dialog>
<ul class="items"><?php foreach (rows("SELECT w.*, (SELECT COUNT(*) FROM appointments a WHERE a.worker_id = w.id AND a.status = 'Confirmed') AS jobs, (SELECT AVG(rating) FROM reviews r WHERE r.worker_id = w.id) AS average FROM workers w ORDER BY is_active DESC, id") as $w): ?>
<li><div class="with"><div class="round"><?= portrait($w) ?></div><div><h3><?= h($w['full_name']) ?></h3><p><?= h($w['specialty']) ?></p><p class="mute"><?= $w['jobs'] ?> confirmed<?= $w['average'] ? ', rated ' . number_format($w['average'], 1) . ' of 5' : '' ?></p></div></div><div class="row"><?php if (!$w['is_active']): ?><span class="tag off">Not working</span><?php endif; ?><button type="button" class="btn line sm" data-open="worker<?= $w['id'] ?>">Edit</button></div><dialog id="worker<?= $w['id'] ?>"><h2>Edit cleaner</h2><?php $form($w); ?></dialog></li>
<?php endforeach; ?></ul>

<?php elseif ($tab === 'services'):
    $form = function (array $s = []) use ($start) { ?>
<?= $start('service', $s['id'] ?? 0) ?><label class="f">Name <input name="service_name" maxlength="100" value="<?= h($s['service_name'] ?? '') ?>" required></label><label class="f">In one line <input name="description" maxlength="300" value="<?= h($s['description'] ?? '') ?>"></label><label class="f">What is included <textarea name="includes" rows="5" maxlength="1000"><?= h($s['includes'] ?? '') ?></textarea><small>One per line</small></label>
<div class="pair"><label class="f">Priced by <input name="unit_name" maxlength="30" value="<?= h($s['unit_name'] ?? 'room') ?>" required><small>bedroom, room, item</small></label><label class="f">Drawing <select name="look"><?= options(LOOKS, $s['look'] ?? 'home') ?></select></label></div>
<div class="pair"><label class="f">Price for the first <input type="number" name="base_fee" min="0" max="999999" value="<?= (float) ($s['base_fee'] ?? 0) ?>" required></label><label class="f">Each one more <input type="number" name="unit_fee" min="0" max="999999" value="<?= (float) ($s['unit_fee'] ?? 0) ?>" required></label></div>
<div class="pair"><label class="f">Hours for the first <input type="number" name="hours" min="0.5" max="12" step="0.5" value="<?= (float) ($s['hours'] ?? 2) ?>" required></label><label class="f">Each one more <input type="number" name="unit_hours" min="0" max="6" step="0.5" value="<?= (float) ($s['unit_hours'] ?? 0.5) ?>" required></label></div>
<label class="tick"><input type="checkbox" name="is_active" value="1"<?= ($s['is_active'] ?? 1) ? ' checked' : '' ?>>Can be booked</label><div class="row" style="margin:0"><button class="btn act">Save</button><button type="button" class="btn line" data-close>Close</button></div></form>
<?php }; ?>
<div class="between"><h2>Services</h2><button type="button" class="btn act" data-open="new-service"><?= icon('plus') ?>Add a service</button></div><dialog id="new-service"><h2>New service</h2><?php $form(); ?></dialog>
<ul class="items"><?php foreach (rows('SELECT * FROM services ORDER BY is_active DESC, id') as $s): ?><li><div><h3><?= h($s['service_name']) ?></h3><p><?= taka($s['base_fee']) ?> for 1 <?= h($s['unit_name']) ?>, then <?= taka($s['unit_fee']) ?></p></div><div class="row"><?php if (!$s['is_active']): ?><span class="tag off">Not offered</span><?php endif; ?><button type="button" class="btn line sm" data-open="service<?= $s['id'] ?>">Edit</button></div><dialog id="service<?= $s['id'] ?>"><h2>Edit service</h2><?php $form($s); ?></dialog></li><?php endforeach; ?></ul>
<h2 class="gap" style="margin-top:64px">Extras</h2><p class="mute" style="margin-bottom:20px">New prices count for new bookings only.</p>
<ul class="items"><?php foreach ([...rows('SELECT * FROM extras ORDER BY is_active DESC, id'), []] as $x): ?><li class="one-line"><?= str_replace('class="form"', 'class="row"', $start('extra', $x['id'] ?? 0)) ?><input name="name" maxlength="100" value="<?= h($x['name'] ?? '') ?>" aria-label="Name" placeholder="A new extra" required><input type="number" name="fee" min="0" max="99999" value="<?= $x ? (float) $x['fee'] : '' ?>" aria-label="Price" placeholder="Price" required><label class="tick"><input type="checkbox" name="is_active" value="1"<?= ($x['is_active'] ?? 1) ? ' checked' : '' ?>>Offered</label><button class="btn line sm"><?= $x ? 'Save' : 'Add' ?></button></form></li><?php endforeach; ?></ul>

<?php elseif ($tab === 'reviews'): $list = rows('SELECT r.*, c.full_name, s.service_name, w.full_name AS worker FROM reviews r JOIN clients c ON c.id = r.client_id LEFT JOIN services s ON s.id = r.service_id LEFT JOIN workers w ON w.id = r.worker_id ORDER BY r.id DESC LIMIT 200'); ?>
<?php if ($list): ?><ul class="items"><?php foreach ($list as $r): ?><li><div><?= review_card($r) ?></div><?= $button('delete_review', $r['id'], 'Delete', 'no', 'The review disappears from the site for good.') ?></li><?php endforeach; ?></ul><?php else: ?><p class="mute">No reviews yet.</p><?php endif; ?>

<?php elseif ($tab === 'messages'): $list = rows('SELECT * FROM contact_messages ORDER BY is_read, id DESC LIMIT 200'); ?>
<?php if ($list): ?><ul class="items"><?php foreach ($list as $m): ?><li><div><h3><?= h($m['full_name']) ?></h3><p class="mute"><a href="mailto:<?= h($m['email']) ?>"><?= h($m['email']) ?></a>, <?= h(when($m['submitted_at'])) ?></p><p class="quote"><?= nl2br(h($m['message'])) ?></p></div><?= $m['is_read'] ? '<span class="tag">Read</span>' : $button('message_read', $m['id'], 'Mark as read') ?></li><?php endforeach; ?></ul><?php else: ?><div class="empty"><h3>No messages</h3><p>Messages from the contact page appear here.</p></div><?php endif; ?>

<?php else: ?>
<div class="panel narrow" style="margin:0"><?= $start('password') ?><label class="f">Current password <input type="password" name="current_password" autocomplete="current-password" required></label><label class="f">New password <input type="password" name="new_password" minlength="8" autocomplete="new-password" required><small>At least 8 characters</small></label><div><button class="btn act">Change password</button></div></form></div>
<?php endif; ?>
</div></div>
<?php page_end();
