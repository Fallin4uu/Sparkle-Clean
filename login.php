<?php
require 'includes/layout.php';
if (client_id()) {
    redirect('dashboard.php');
}
if (($_GET['next'] ?? '') === 'schedule') { // after logging in, continue with the choices made on the booking page
    unset($_GET['next']);
    $_SESSION['next'] = 'schedule.php?' . http_build_query(array_intersect_key($_GET, array_flip(['service_id', 'size', 'extras', 'worker_id'])));
}
page_start('Log in');
?>
<div class="door"><div><h1>Good to see you</h1><p class="lead" style="margin-top:18px">Your visits, prices and cleaners are on one page.</p></div>
<div><form class="form" action="api/login.php" method="post"><?= csrf_field() ?>
<label class="f">Email <input type="email" name="email" autocomplete="email" value="<?= h(old('email')) ?>" required></label>
<label class="f">Password <input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn act wide">Log in</button></form>
<p class="side-note">New here? <a class="link" href="registration.php">Open an account</a>. Forgot your password? <a class="link" href="contact.php">Write to us</a>.</p></div></div>
<?php page_end();
