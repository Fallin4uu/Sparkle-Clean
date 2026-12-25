<?php
require 'includes/layout.php';
if (client_id()) {
    redirect('dashboard.php');
}
page_start('Open an account');
?>
<div class="door"><div><h1>Open your account</h1><p class="lead" style="margin-top:18px">You need it once, to book. This is a demo, so please do not use a real NID number.</p></div>
<div><form class="form" action="api/register.php" method="post"><?= csrf_field() ?>
<label class="f">Full name <input name="full_name" maxlength="150" autocomplete="name" value="<?= h(old('full_name')) ?>" required></label>
<div class="pair"><label class="f">Email <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= h(old('email')) ?>" required></label><label class="f">Phone <input type="tel" name="phone_number" maxlength="20" autocomplete="tel" value="<?= h(old('phone_number')) ?>" required></label></div>
<label class="f">NID number <input name="nid_number" inputmode="numeric" pattern="\d{10}|\d{13}|\d{17}" title="10, 13 or 17 digits" value="<?= h(old('nid_number')) ?>" required><small>10, 13 or 17 digits</small></label>
<label class="f">Password <input type="password" name="password" minlength="8" autocomplete="new-password" required><small>At least 8 characters</small></label>
<button class="btn act wide">Open my account</button></form>
<p class="side-note">By opening an account you accept the <a href="terms.php">terms</a>. Already have one? <a class="link" href="login.php">Log in</a>.</p></div></div>
<?php page_end();
