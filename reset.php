<?php
// Opens from the one-time link that an admin creates for a customer who forgot their password
require 'includes/layout.php';
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$user = row('SELECT id, full_name FROM clients WHERE reset_hash = ? AND reset_until > NOW()', 's', hash('sha256', $token));
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'reset.php?token=' . urlencode($token);
    require_form($back);
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        fail($back, 'Please use a password with at least 8 characters.');
    }
    query('UPDATE clients SET password = ?, reset_hash = NULL, reset_until = NULL WHERE id = ?', 'si', password_hash($password, PASSWORD_DEFAULT), $user['id']);
    flash('Your new password is saved. Please log in.');
    redirect('login.php');
}
page_start('New password');
?>
<div class="door"><div><h1><?= $user ? 'Choose a new password' : 'This link has expired' ?></h1></div>
<div><?php if ($user): ?><form class="form" method="post"><?= csrf_field() ?><label class="f">New password for <?= h($user['full_name']) ?> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label><button class="btn act wide">Save password</button></form>
<?php else: ?><div class="side-note"><p>Links work once and for 24 hours. Ask us for a new one.</p><p style="margin-top:18px"><a class="btn" href="contact.php">Contact us</a></p></div><?php endif; ?></div></div>
<?php page_end();
