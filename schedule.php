<?php
// Book a visit, or move one that is already booked (?change=id)
require 'includes/layout.php';
$get = fn(string $k): string => is_scalar($_GET[$k] ?? null) ? (string) $_GET[$k] : '';
$me = client_id() ? row('SELECT * FROM clients WHERE id = ?', 'i', client_id()) : null;
$change = null;
if ($get('change') !== '') {
    require_client();
    $change = row("SELECT a.*, s.service_name, s.unit_name FROM appointments a JOIN services s ON s.id = a.service_id WHERE a.id = ? AND a.client_id = ? AND a.status IN ('Pending', 'Confirmed') AND a.appointment_date > NOW()", 'ii', (int) $get('change'), client_id());
    if (!$change) {
        flash('That visit cannot be moved any more.', 'bad');
        redirect('dashboard.php');
    }
}
$pick = (int) old('service_id', $get('service_id') ?: $get('service'));
$size = (int) old('size', $get('size') ?: 1);
$chosen = chosen_extras($_GET['extras'] ?? []);
$worker = (int) old('worker_id', $change['worker_id'] ?? $get('worker_id'));
$day = old('day');
page_start($change ? 'Move your visit' : 'Book a cleaning');
page_head($change ? 'Move your visit' : 'Book a cleaning', $change ? $change['service_name'] . ', now on ' . when($change['appointment_date']) . '.' : '');
?>
<div class="band"><div class="in"><form class="book" action="api/schedule_appointment.php" method="post" data-price data-slots="api/slots.php">
<?= csrf_field() ?><?php if ($change): ?><input type="hidden" name="appointment_id" value="<?= $change['id'] ?>"><?php endif; ?>
<div class="form">
<?php if (!$change) { include 'includes/price_tool.php'; } ?>
<fieldset class="f"><legend>Which day?</legend><div class="days"><?php foreach (open_days() as $i => $d): $v = $d->format('Y-m-d'); ?>
<label><input type="radio" name="day" value="<?= $v ?>"<?= $v === $day || ($day === '' && !$i) ? ' checked' : '' ?> required><small><?= $d->format('D') ?></small><b><?= $d->format('j') ?></b><small><?= $d->format('M') ?></small></label>
<?php endforeach; ?></div></fieldset>
<fieldset class="f"><legend>What time should we start?</legend><div class="pills" data-times><?php foreach (TIMES as $t): ?><label><input type="radio" name="time" value="<?= $t ?>"<?= $t === old('time') ? ' checked' : '' ?> required><?= date('g a', strtotime($t)) ?></label><?php endforeach; ?></div><small data-full hidden>Every time that day is taken. Please pick another day.</small></fieldset>
<fieldset class="f"><legend>Who should come?</legend><div class="pills who-comes"><label><input type="radio" name="worker_id" value="0"<?= isset(team()[$worker]) ? '' : ' checked' ?>>Anyone who is free</label><?php foreach (team() as $w): ?><label><input type="radio" name="worker_id" value="<?= $w['id'] ?>"<?= $w['id'] == $worker ? ' checked' : '' ?>><?= portrait($w) . h($w['full_name']) ?></label><?php endforeach; ?></div></fieldset>
<?php if (!$change): ?>
<label class="f">Address <textarea name="address" rows="2" maxlength="500" autocomplete="street-address" placeholder="House, road, area" required><?= h(old('address', $me['address'] ?? '')) ?></textarea></label>
<label class="f">Anything we should know? <textarea name="notes" rows="3" maxlength="1000" placeholder="Pets, a broken lift, a room to leave alone"><?= h(old('notes')) ?></textarea></label>
<?php endif; ?>
</div>
<aside class="side"><div class="panel">
<?php if ($change): ?><output class="sum"><small><?= h($change['service_name']) ?>, <?= h(size_text($change, (int) $change['size'])) ?></small><b><?= taka($change['total']) ?></b><span>The price stays the same</span></output>
<?php else: include 'includes/price_out.php'; endif; ?>
<p class="mute" data-when></p>
<?php if (!$me): ?><p>Log in or open an account to finish. Your price is the same afterwards.</p><a class="btn act wide" href="login.php?next=schedule" data-carry>Log in and book</a><a class="btn line wide" href="registration.php">Open an account</a>
<?php elseif (!$me['nid_verified']): ?><p>We check your NID once, before the first visit.</p><a class="btn act wide" href="dashboard.php#check"><?= $me['nid_front_url'] ? 'See the check' : 'Send NID photos' ?></a>
<?php else: ?><button class="btn act wide"><?= $change ? 'Move the visit' : 'Book this visit' ?></button><p class="small mute">You pay after the visit.</p><?php endif; ?>
</div></aside>
</form></div></div>
<?php page_end();
