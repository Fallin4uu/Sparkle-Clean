<?php $v = visit($pick, $size, array_map('intval', $chosen)); ?>
<output class="sum"><small>Your price</small><b data-total><?= taka($v['total']) ?></b><span data-length>About <?= hours_text($v['hours']) ?>, everything included</span></output>
