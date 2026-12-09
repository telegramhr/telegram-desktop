<?php
$telemach = require __DIR__ . '/inc/data.php';
$assets = $native_path . '/assets';
?>
<div class="tm-xmas" style="--img-paper:url('<?php echo esc_url($assets . '/paper.svg'); ?>')">
    <?php include __DIR__ . '/template-parts/header.php'; ?>
    <main>
        <?php include __DIR__ . '/template-parts/hero.php'; ?>
        <?php foreach ($telemach['stories'] as $index => $story) : ?>
            <?php include __DIR__ . '/template-parts/scenario.php'; ?>
        <?php endforeach; ?>
        <?php include __DIR__ . '/template-parts/offer.php'; ?>
    </main>
</div>
