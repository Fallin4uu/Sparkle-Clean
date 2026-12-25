<?php
require 'includes/layout.php';
page_start('Services');
page_head('Services', 'Every visit comes with a trained cleaner, the machines and the cleaning products.');
?>
<div class="band"><div class="in kinds">
<?php foreach (services() as $s): ?>
<section class="kind" id="<?= h($s['look']) ?>"><div class="art <?= h($s['look']) ?>"><?= drawing($s['look']) ?></div>
<div><h2><?= h($s['service_name']) ?></h2><p class="lead"><?= h($s['description']) ?></p>
<ul class="has"><?php foreach (array_filter(array_map('trim', explode("\n", (string) $s['includes']))) as $line): ?><li><?= icon('check') . h($line) ?></li><?php endforeach; ?></ul>
<p class="cost"><b><?= taka($s['base_fee']) ?></b> for 1 <?= h($s['unit_name']) ?><?php if ($s['unit_fee'] > 0): ?>, then <?= taka($s['unit_fee']) ?> for each one more<?php endif; ?>. About <?= hours_text($s['hours']) ?>.</p>
<a class="btn act" href="schedule.php?service_id=<?= $s['id'] ?>">Book this</a></div></section>
<?php endforeach; ?>
</div></div>
<?php page_end();
