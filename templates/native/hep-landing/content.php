<?php
$hep = require __DIR__ . '/inc/data.php';
$assets = $native_path . '/assets';

// Cache-busted asset URL: the file's mtime changes whenever the image is replaced.
$hep_asset = static function (string $file) use ($assets): string {
    $path = __DIR__ . '/assets/' . $file;
    return $assets . '/' . $file . '?v=' . (file_exists($path) ? filemtime($path) : '1');
};

// The Korlat illustration stays unversioned so it keeps matching the preload URL in index.php.
// Card and dialog photos (and the poster of a video set in the admin) are crops of this one image.
$hep_image = $assets . '/korlat.webp';

// The bundled video plays until a video URL is set in the admin; without either, the sample story is shown.
if ($hep['video']['url'] === '' && file_exists(__DIR__ . '/assets/hep.mp4')) {
    $hep['video']['url']    = $hep_asset('hep.mp4');
    $hep['video']['poster'] = $hep_asset('hep-poster.webp');
    $hep['video']['title']  = 'Voda i sunce: HE Dubrava';
}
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
