<?php
require 'includes/layout.php';
page_start('Home and office cleaning in Dhaka');
?>
<section class="hero"><div class="in">
<div class="pitch"><h1>Wipe the window. We do the rest.</h1><p class="lead">Home, office, carpet and move-out cleaning in Dhaka. You see the price before you book.</p>
<div class="row"><a class="btn act" href="schedule.php">Book a cleaning</a><a class="btn line" href="#price">See your price</a></div></div>
<div class="view"><?php include 'includes/window.php'; ?></div>
</div></section>

<section class="band sun" id="price"><div class="in">
<form class="price-tool" action="schedule.php" data-price>
<div class="form"><h2>What will it cost?</h2><?php include 'includes/price_tool.php'; ?></div>
<div class="side"><?php include 'includes/price_out.php'; ?><button class="btn">Pick a day</button></div>
</form>
</div></section>

<section class="band"><div class="in">
<div class="between"><h2>Four kinds of clean</h2><a class="btn line" href="services.php">What each one includes</a></div>
<ul class="tiles"><?php foreach (services() as $s): ?>
<li class="<?= h($s['look']) ?>"><?= drawing($s['look']) ?><h3><a href="schedule.php?service_id=<?= $s['id'] ?>"><?= h($s['service_name']) ?></a></h3><p><?= h($s['description']) ?></p><p class="from">from <?= taka($s['base_fee']) ?></p></li>
<?php endforeach; ?></ul>
</div></section>

<section class="band soft"><div class="in split">
<h2>How a visit goes</h2>
<dl class="decide">
<div><dt>You pick a day and time</dt><dd>Only times with a free cleaner are shown. Choose who comes, or leave it to us.</dd></div>
<div><dt>We confirm your cleaner</dt><dd>You see the name and face on your page before the visit. You can still move or cancel it there.</dd></div>
<div><dt>You check the rooms</dt><dd>Walk through with your cleaner, then pay in cash or by mobile. Rate the visit when we have left.</dd></div>
</dl>
</div></section>

<section class="band"><div class="in">
<div class="between"><h2>Who comes to your door</h2><a class="btn line" href="workers.php">Meet the team</a></div>
<ul class="faces"><?php foreach (array_slice(team(), 0, 4) as $w): ?>
<li><a href="schedule.php?worker_id=<?= $w['id'] ?>"><?= portrait($w) ?><b><?= h($w['full_name']) ?></b><span><?= h($w['specialty']) ?></span></a></li>
<?php endforeach; ?></ul>
</div></section>

<?php if ($list = reviews(3)): ?>
<section class="band dark"><div class="in"><h2 style="margin-bottom:clamp(28px,3vw,44px)">After we left</h2><div class="cols"><?= implode('', array_map('review_card', $list)) ?></div></div></section>
<?php endif; ?>

<section class="band field"><div class="in between" style="margin-bottom:0"><h2>Your Saturday is worth more than mopping</h2><a class="btn act" href="schedule.php">Book a cleaning</a></div></section>
<?php page_end();
