<?php
// Service, size and extras, with a price that follows. Used on the home, price and booking pages.
// The server works the price out again when the booking is sent, so a changed page cannot change it.
$pick = (int) ($pick ?? 0);
$pick = isset(services()[$pick]) ? $pick : (int) array_key_first(services());
$size = max(1, min(MAX_SIZE, (int) ($size ?? 1)));
$chosen ??= [];
?>
<fieldset class="f"><legend>What should we clean?</legend><div class="pills"><?php foreach (services() as $s): ?>
<label><input type="radio" name="service_id" value="<?= $s['id'] ?>" data-base="<?= (float) $s['base_fee'] ?>" data-unit="<?= (float) $s['unit_fee'] ?>" data-name="<?= h($s['unit_name']) ?>" data-hours="<?= (float) $s['hours'] ?>" data-more="<?= (float) $s['unit_hours'] ?>"<?= $s['id'] == $pick ? ' checked' : '' ?>><?= h($s['service_name']) ?></label>
<?php endforeach; ?></div></fieldset>
<div class="f"><label for="size">How many <span data-unit-name><?= h(services()[$pick]['unit_name']) ?>s</span>?</label>
<div class="step"><button type="button" data-step="-1" aria-label="One less"><?= icon('minus') ?></button><input type="number" id="size" name="size" min="1" max="<?= MAX_SIZE ?>" value="<?= $size ?>" required><button type="button" data-step="1" aria-label="One more"><?= icon('plus') ?></button></div></div>
<?php if (extras()): ?><fieldset class="f"><legend>Anything extra?</legend><div class="pills"><?php foreach (extras() as $x): ?>
<label><input type="checkbox" name="extras[]" value="<?= $x['id'] ?>" data-fee="<?= (float) $x['fee'] ?>"<?= in_array($x['id'], $chosen) ? ' checked' : '' ?>><?= h($x['name']) ?> <small>+<?= taka($x['fee']) ?></small></label>
<?php endforeach; ?></div></fieldset><?php endif; ?>
