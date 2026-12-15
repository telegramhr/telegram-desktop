<!DOCTYPE html>
<html lang="hr">

<?php

/* Native project base URL — portable across local/staging/production (no trailing slash) */
$native_path = get_stylesheet_directory_uri() . '/templates/native/memmingen';
$distPath = __DIR__ . '/dist';
$cssPath  = $distPath . '/style.css';
$jsPath   = $distPath . '/main.js';

require_once __DIR__ . '/inc/helpers.php';
$memmingen = require __DIR__ . '/inc/data.php';

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require __DIR__ . '/inc/analytics.php'; ?>
    <?php wp_head(); ?>

    <!-- Fontovi: Fraunces (s osima SOFT/WONK iz dizajna) i Instrument Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght,SOFT,WONK@0,9..144,300..600,0..100,0..1;1,9..144,300..600,0..100,0..1&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap">

    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo $native_path; ?>/dist/style.css?v=<?php echo file_exists($cssPath) ? filemtime($cssPath) : '1'; ?>">

    <!-- JavaScript -->
    <script src="<?php echo $native_path; ?>/dist/main.js?v=<?php echo file_exists($jsPath) ? filemtime($jsPath) : '1'; ?>" defer></script>
</head>

<body>
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TF4XJXD" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <?php do_action('telegram_body_start'); ?>
    <?php require_once __DIR__ . '/content.php'; ?>
    <?php wp_footer(); ?>
</body>

</html>
