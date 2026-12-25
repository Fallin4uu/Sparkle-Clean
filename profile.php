<?php
require 'includes/layout.php';
require_client();
$user = row('SELECT * FROM clients WHERE id = ?', 'i', client_id());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_form('profile.php');
    if (post('action') === 'password') {
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['old_password'] ?? ''), $user['password'])) {
            fail('profile.php', 'Your current password is not right.');
        }
        if (strlen($new) < 8) {
            fail('profile.php', 'Please use a password with at least 8 characters.');
        }
        query('UPDATE clients SET password = ? WHERE id = ?', 'si', password_hash($new, PASSWORD_DEFAULT), $user['id']);
        session_regenerate_id(true);
        flash('Your password was changed.');
    } else {
        if (post('full_name') === '' || mb_strlen(post('full_name')) > 150 || !preg_match('/^\+?[\d\s-]{7,20}$/', post('phone_number')) || mb_strlen(post('address')) > 500) {
            fail('profile.php', 'Please enter your name and a valid phone number.');
        }
        query('UPDATE clients SET full_name = ?, phone_number = ?, address = ? WHERE id = ?', 'sssi', post('full_name'), post('phone_number'), post('address'), $user['id']);
        flash('Your details were saved.');
    }
    redirect('profile.php');
}
page_start('Profile');
page_head('Your profile', 'Customer since ' . date('F Y', strtotime($user['registered_at'])));
?>
<div class="band tight"><div class="in split">
<form class="panel form" method="post"><h2>Your details</h2><?= csrf_field() ?>
<label class="f">Full name <input name="full_name" maxlength="150" autocomplete="name" value="<?= h(old('full_name', $user['full_name'])) ?>" required></label>
<label class="f">Phone <input type="tel" name="phone_number" maxlength="20" autocomplete="tel" value="<?= h(old('phone_number', $user['phone_number'])) ?>" required></label>
<label class="f">Address <textarea name="address" rows="2" maxlength="500" autocomplete="street-address"><?= h(old('address', $user['address'])) ?></textarea><small>Filled in for you when you book</small></label>
<label class="f">Email <input value="<?= h($user['email']) ?>" disabled><small>Write to us if you need to change it.</small></label>
<div><button class="btn act">Save details</button></div></form>
<form class="panel form" method="post"><h2>Password</h2><?= csrf_field() ?><input type="hidden" name="action" value="password">
<label class="f">Current password <input type="password" name="old_password" autocomplete="current-password" required></label>
<label class="f">New password <input type="password" name="new_password" minlength="8" autocomplete="new-password" required><small>At least 8 characters</small></label>
<div><button class="btn">Change password</button></div></form>
</div></div>
<?php page_end();
