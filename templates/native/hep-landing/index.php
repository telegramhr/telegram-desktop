<!DOCTYPE html>
<html lang="hr">

<?php

/* Native project base URL — portable across local/staging/production (no trailing slash) */
$native_path = get_stylesheet_directory_uri() . '/templates/native/hep-landing';
$distPath = __DIR__ . '/dist';
$cssPath  = $distPath . '/style.css';
$jsPath   = $distPath . '/main.js';

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>

    <!-- Hero ilustracija (LCP) i font naslova -->
    <link rel="preload" as="image" href="<?php echo $native_path; ?>/assets/korlat.webp" fetchpriority="high">
    <link rel="preload" as="font" type="font/woff2" href="<?php echo $native_path; ?>/dist/Lora-Bold.woff2" crossorigin>

    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo $native_path; ?>/dist/style.css?v=<?php echo file_exists($cssPath) ? filemtime($cssPath) : '1'; ?>">

    <!-- JavaScript -->
    <script src="<?php echo $native_path; ?>/dist/main.js?v=<?php echo file_exists($jsPath) ? filemtime($jsPath) : '1'; ?>" defer></script>
</head>

<body>
    <?php do_action('telegram_body_start'); ?>
    <?php require_once __DIR__ . '/content.php'; ?>
    <?php wp_footer(); ?>
</body>

</html>
