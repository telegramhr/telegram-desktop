<?php
$telemach = require __DIR__ . '/inc/data.php';
$assets = $native_path . '/assets';

/* Za modal šaljemo samo tekstove; slike i opisi ostaju u HTML-u. */
$telemach_dialog_data = array_map(static function (array $story): array {
    return [
        'id'    => $story['id'],
        'title' => $story['title'] . ' ' . $story['twist'],
        'text'  => $story['text'],
        'link'  => $story['link'],
    ];
}, $telemach['stories']);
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
    <?php include __DIR__ . '/template-parts/dialog.php'; ?>
</div>
<script type="application/json" id="telemach-data"><?php echo wp_json_encode($telemach_dialog_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?></script>
