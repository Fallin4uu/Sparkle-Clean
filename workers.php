<?php
require 'includes/layout.php';
page_start('Team');
page_head('Team', 'Ask for somebody by name when you book.');
?>
<div class="band"><div class="in crew">
<?php foreach (team() as $w): ?>
<article><?= portrait($w) ?><h2><?= h($w['full_name']) ?></h2>
<p class="tags"><?php if ($w['specialty']): ?><span class="tag"><?= h($w['specialty']) ?></span><?php endif; ?><?php if ($w['votes']): ?><span class="tag"><?= number_format($w['average'], 1) ?> of 5 from <?= $w['votes'] . ($w['votes'] == 1 ? ' visit' : ' visits') ?></span><?php endif; ?></p>
<p><?= h($w['bio']) ?></p><a class="btn line" href="schedule.php?worker_id=<?= $w['id'] ?>">Book <?= h(strtok($w['full_name'], ' ')) ?></a></article>
<?php endforeach; ?>
<?php if (!team()): ?><p>The team page is being updated.</p><?php endif; ?>
</div></div>
<?php page_end();
