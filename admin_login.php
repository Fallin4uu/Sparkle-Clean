<?php
require 'includes/layout.php';
if (is_admin()) {
    redirect('admin_dashboard.php');
}
page_start('Staff login');
?>
<div class="door"><div><h1>Staff login</h1><p class="lead" style="margin-top:18px">Customers log in <a href="login.php">here</a>.</p></div>
<div><form class="form" action="api/admin_login_handler.php" method="post"><?= csrf_field() ?>
<label class="f">Username <input name="username" autocomplete="username" value="<?= h(old('username')) ?>" required></label>
<label class="f">Password <input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn act wide">Log in</button></form></div></div>
<?php page_end();
