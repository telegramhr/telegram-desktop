<?php
$hep = require __DIR__ . '/inc/data.php';
$assets = $native_path . '/assets';

// Cache-busted asset URL: the file's mtime changes whenever the image is replaced.
$hep_asset = static function (string $file) use ($assets): string {
    $path = __DIR__ . '/assets/' . $file;
    return $assets . '/' . $file . '?v=' . (file_exists($path) ? filemtime($path) : '1');
};

// The Korlat illustration stays unversioned so it keeps matching the preload URL in index.php.
// Every photo on the page (cards, dialog, video poster) is a crop of this one image.
$hep_image = $assets . '/korlat.webp';
?>
<div class="hep-landing">
    <?php include __DIR__ . '/template-parts/header.php'; ?>
    <main>
        <?php include __DIR__ . '/template-parts/stories.php'; ?>
        <?php include __DIR__ . '/template-parts/film.php'; ?>
    </main>
    <?php include __DIR__ . '/template-parts/footer.php'; ?>
    <dialog id="hepDialog" aria-labelledby="hepDialogTitle">
        <div id="hepDialogBody"></div>
        <button class="close" id="hepDialogClose" type="button" aria-label="Zatvori">×</button>
    </dialog>
</div>
<script type="application/json" id="hep-data"><?php echo wp_json_encode(['image' => $hep_image, 'spots' => $hep['spots'], 'video' => $hep['video']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?></script>
