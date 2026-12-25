<?php
require 'includes/layout.php';
$me = client_id() ? row('SELECT full_name, email FROM clients WHERE id = ?', 'i', client_id()) : [];
page_start('Contact');
page_head('Contact', 'A question, a bigger job, or something we missed.');
?>
<div class="band"><div class="in split">
<form class="panel form" action="api/contact_handler.php" method="post"><?= csrf_field() ?>
<div class="pair"><label class="f">Your name <input name="name" maxlength="150" autocomplete="name" value="<?= h(old('name', $me['full_name'] ?? '')) ?>" required></label><label class="f">Email <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= h(old('email', $me['email'] ?? '')) ?>" required></label></div>
<label class="f">Message <textarea name="message" rows="6" maxlength="3000" required><?= h(old('message')) ?></textarea></label>
<div><button class="btn act">Send message</button></div></form>
<div class="stack-y"><h2 style="font-size:clamp(26px,2.6vw,38px)">When we work</h2><p class="lead">Saturday to Thursday. Visits start between 8 am and 4 pm. We are closed on Friday.</p><p>To move or cancel a visit, use <a class="link" href="dashboard.php">My cleanings</a>. It is faster than writing to us.</p><p>Many answers are on the <a class="link" href="faq.php">questions page</a>.</p></div>
</div></div>
<?php page_end();
