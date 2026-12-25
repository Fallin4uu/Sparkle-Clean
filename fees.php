<?php
require 'includes/layout.php';
page_start('Prices');
page_head('Prices', 'One price for the visit. Products, machines and travel inside Dhaka are included.');
?>
<div class="band sun"><div class="in"><form class="price-tool" action="schedule.php" data-price>
<div class="form"><?php include 'includes/price_tool.php'; ?></div>
<div class="side"><?php include 'includes/price_out.php'; ?><button class="btn">Pick a day</button></div>
</form></div></div>
<div class="band"><div class="in split">
<div><h2>All prices</h2></div>
<div class="table"><table><thead><tr><th>Service</th><th>First one</th><th>Each one more</th></tr></thead><tbody>
<?php foreach (services() as $s): ?><tr><td><b><?= h($s['service_name']) ?></b></td><td><?= taka($s['base_fee']) ?> for 1 <?= h($s['unit_name']) ?></td><td><?= taka($s['unit_fee']) ?></td></tr><?php endforeach; ?>
<?php foreach (extras() as $x): ?><tr><td><?= h($x['name']) ?></td><td><?= taka($x['fee']) ?></td><td>Extra</td></tr><?php endforeach; ?>
</tbody></table></div>
</div></div>
<?php page_end();
