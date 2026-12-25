<?php
require 'includes/layout.php';
page_start('Questions');
page_head('Questions');
$list = [
    'Do I have to be at home?' => 'Yes, at the start and at the end. You show the cleaner what matters to you, and check the rooms before you pay.',
    'What do I need to provide?' => 'Water and electricity. We bring the machines, cloths and cleaning products.',
    'How do I pay?' => 'After the visit, in cash or by mobile payment. Nothing is charged when you book.',
    'Can the price change?' => 'No. The price you see when you book is saved with your visit. It changes only if you ask for more work.',
    'Can I move or cancel a visit?' => 'Yes, on My cleanings, at any time before it starts. There is no fee.',
    'Why do you ask for my NID?' => 'Our cleaners go into homes alone, so we check who booked before the first visit. An admin looks at the two photos, and they are deleted as soon as the check is done.',
    'Can I have the same cleaner again?' => 'Choose them by name when you book. Only times when they are free will be shown.',
    'I forgot my password. What now?' => 'Write to us from the contact page with the email of your account. We send you a link that works once.',
];
?>
<div class="band"><div class="in narrow ask"><?php foreach ($list as $q => $a): ?><details><summary><?= h($q) ?></summary><p><?= h($a) ?></p></details><?php endforeach; ?></div></div>
<?php page_end();
