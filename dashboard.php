<?php
require 'includes/layout.php';
require_client();
$me = row('SELECT * FROM clients WHERE id = ?', 'i', client_id());
$sql = "SELECT a.*, s.service_name, s.unit_name, s.look, w.full_name AS worker, w.photo_url, r.rating,
    (SELECT GROUP_CONCAT(x.name ORDER BY x.id SEPARATOR ', ') FROM appointment_extras x WHERE x.appointment_id = a.id) AS extras,
    (SELECT GROUP_CONCAT(x.extra_id) FROM appointment_extras x WHERE x.appointment_id = a.id) AS extra_ids
    FROM appointments a JOIN services s ON s.id = a.service_id LEFT JOIN workers w ON w.id = a.worker_id LEFT JOIN reviews r ON r.appointment_id = a.id WHERE a.client_id = ? AND ";
$coming = rows($sql . "a.status IN ('Pending', 'Confirmed') ORDER BY a.appointment_date", 'i', client_id());
$past = rows($sql . "a.status IN ('Completed', 'Cancelled') ORDER BY a.appointment_date DESC LIMIT 50", 'i', client_id());
$first = strtok($me['full_name'], ' ');
$facts = fn(array $a): string => h(size_text($a, (int) $a['size']) . ($a['extras'] ? ', ' . mb_strtolower($a['extras']) : '') . ($a['total'] !== null ? '. ' . taka($a['total']) : ''));
page_start('My cleanings');
page_head("Hello, $first", $coming ? 'Next: ' . $coming[0]['service_name'] . ' on ' . when($coming[0]['appointment_date']) . '.' : '', '<div class="row"><a class="btn" href="schedule.php">Book a cleaning</a></div>');
?>
<div class="band tight"><div class="in stack-l">
<?php if (!$me['nid_verified']): ?>
<section id="check" class="panel flat split"><?php if ($me['nid_front_url']): ?><div><h2>We are checking your NID</h2><p>You can book as soon as an admin has approved it. This page will say so.</p></div>
<?php else: ?><div><h2>One check before your first visit</h2><p>Our cleaners go into homes alone, so we look at the NID of everyone who books. The photos are deleted as soon as the check is done. This is a demo, so please use any picture instead of a real NID.</p></div>
<form class="form" action="api/verify_nid.php" method="post" enctype="multipart/form-data"><?= csrf_field() ?><label class="f">Front of the NID <input type="file" name="nid_front" accept="image/jpeg,image/png" required></label><label class="f">Back of the NID <input type="file" name="nid_back" accept="image/jpeg,image/png" required><small>JPG or PNG, up to 5 MB each</small></label><div><button class="btn act">Send photos</button></div></form><?php endif; ?></section>
<?php endif; ?>
<section><h2 class="gap">Coming up</h2>
<?php if ($coming): ?><ul class="items"><?php foreach ($coming as $a): $d = strtotime($a['appointment_date']); ?>
<li><div class="with"><div class="date"><b><?= date('j', $d) ?></b><?= date('M', $d) ?></div><div><h3><?= h($a['service_name']) ?></h3><p><?= date('l', $d) . ', ' . str_replace(':00', '', date('g:i a', $d)) ?>, about <?= hours_text($a['hours']) ?>. <?= $facts($a) ?></p><p class="mute"><?= h($a['address']) ?></p>
<div class="tags" style="margin-top:8px"><?= status_tag($a['status']) ?><?php if ($a['worker']): ?><span class="tag mini"><?= portrait(['id' => $a['worker_id'], 'photo_url' => $a['photo_url']]) . h($a['worker']) ?></span><?php endif; ?></div></div></div>
<?php if ($d > time()): ?><form class="row" action="api/cancel_appointment.php" method="post"><?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= $a['id'] ?>"><a class="btn line sm" href="schedule.php?change=<?= $a['id'] ?>">Move</a><button class="btn no sm" data-confirm="Your visit on <?= h(when($a['appointment_date'])) ?> will be cancelled. There is no fee.">Cancel visit</button></form><?php endif; ?></li>
<?php endforeach; ?></ul><?php else: ?><div class="empty"><h3>Nothing booked</h3><p>Pick a day and we will bring everything.</p><a class="btn act" href="schedule.php">Book a cleaning</a></div><?php endif; ?></section>
<?php if ($past): ?><section id="past"><h2 class="gap">Earlier visits</h2><ul class="items"><?php foreach ($past as $a): $d = strtotime($a['appointment_date']); ?>
<li><div class="with"><div class="date old"><b><?= date('j', $d) ?></b><?= date('M', $d) ?></div><div><h3><?= h($a['service_name']) ?></h3><p><?= $facts($a) ?><?= $a['worker'] ? ', with ' . h($a['worker']) : '' ?></p><div class="tags" style="margin-top:8px"><?= status_tag($a['status']) ?><?= $a['rating'] ? stars($a['rating']) : '' ?></div></div></div>
<div class="row"><?php if ($a['status'] === 'Completed' && !$a['rating']): ?><button type="button" class="btn act sm" data-open="rate<?= $a['id'] ?>">Rate visit</button><?php endif; ?><a class="btn line sm" href="schedule.php?<?= h(http_build_query(['service_id' => $a['service_id'], 'size' => $a['size'], 'worker_id' => (int) $a['worker_id'], 'extras' => array_filter(explode(',', (string) $a['extra_ids']))])) ?>">Book again</a></div>
<?php if ($a['status'] === 'Completed' && !$a['rating']): ?><dialog id="rate<?= $a['id'] ?>"><h2>How was the visit?</h2><form class="form" action="api/submit_review.php" method="post"><?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= $a['id'] ?>"><?= star_input('s' . $a['id'] . '-') ?><label class="f">What should others know? <textarea name="comment" rows="4" maxlength="1000" required></textarea></label><div class="row" style="margin:0"><button class="btn act">Send review</button><button type="button" class="btn line" data-close>Not now</button></div></form></dialog><?php endif; ?></li>
<?php endforeach; ?></ul></section><?php endif; ?>
</div></div>
<?php page_end();
