<?php
require 'includes/layout.php';
$all = row('SELECT COUNT(*) AS n, AVG(rating) AS average FROM reviews');
$counts = array_column(rows('SELECT rating, COUNT(*) AS n FROM reviews GROUP BY rating'), 'n', 'rating');
$page = max(1, min((int) ceil(max(1, $all['n']) / 12), (int) (is_scalar($_GET['page'] ?? 1) ? $_GET['page'] ?? 1 : 1)));
page_start('Reviews');
page_head('Reviews', 'Only customers whose visit is done can write one.');
?>
<div class="band"><div class="in">
<?php if ($all['n']): ?>
<div class="score"><p><b><?= number_format($all['average'], 1) ?></b> of 5, from <?= $all['n'] . ($all['n'] == 1 ? ' visit' : ' visits') ?></p>
<ul><?php for ($n = 5; $n >= 1; $n--): $c = $counts[$n] ?? 0; ?><li><span><?= $n ?> star<?= $n > 1 ? 's' : '' ?></span><i style="--v:<?= $c / $all['n'] * 100 ?>%"></i><span><?= $c ?></span></li><?php endfor; ?></ul></div>
<div class="cols quotes"><?= implode('', array_map('review_card', reviews(12, ($page - 1) * 12))) ?></div>
<?php if ($all['n'] > 12): ?><nav class="pages" aria-label="Pages"><?php for ($i = 1; $i <= ceil($all['n'] / 12); $i++): ?><a href="reviews.php?page=<?= $i ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
<?php else: ?><div class="empty"><h3>No reviews yet</h3><p>Yours could be the first.</p><a class="btn" href="schedule.php">Book a cleaning</a></div><?php endif; ?>
<?php if (client_id()): ?><p style="margin-top:48px"><a class="link" href="dashboard.php#past">Review a visit you had</a></p><?php endif; ?>
</div></div>
<?php page_end();
