<?php
/**
 * Jedna scena: kartica s tekstom + before/after slider.
 * Očekuje $story, $index i $assets iz content.php.
 */
$is_reverse = $index % 2 === 1;
$is_first   = $index === 0;
// Versioned by mtime so a replaced image is not served from cache; must match the preload URL in index.php.
$scene_img  = static function (string $name) use ($assets): string {
    $path = dirname(__DIR__) . '/assets/scenes/' . $name . '.webp';
    return esc_url($assets . '/scenes/' . $name . '.webp?v=' . (file_exists($path) ? filemtime($path) : '1'));
};
?>
<section class="tm-scenario tm-theme-<?php echo esc_attr($story['theme']); ?><?php echo $is_reverse ? ' is-reverse' : ''; ?>">
    <div class="tm-copy">
        <h2><?php echo esc_html($story['title']); ?> <span><?php echo esc_html($story['twist']); ?></span></h2>
        <a class="tm-cta" href="<?php echo esc_url($story['link']); ?>" target="_blank" rel="noopener">Otkrij više</a>
    </div>
    <div class="tm-reveal" role="group" aria-label="<?php echo esc_attr($story['group_label']); ?>">
        <img class="tm-art" src="<?php echo $scene_img($story['before']['img']); ?>" alt="<?php echo esc_attr($story['before']['alt']); ?>" width="1536" height="1024" <?php echo $is_first ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
        <img class="tm-art tm-art-after" src="<?php echo $scene_img($story['after']['img']); ?>" alt="<?php echo esc_attr($story['after']['alt']); ?>" width="1536" height="1024" loading="lazy" decoding="async">
        <div class="tm-handle" aria-hidden="true"><span class="tm-knob"><i></i><i></i></span></div>
        <input class="tm-slider" type="range" min="0" max="100" value="50" aria-label="<?php echo esc_attr($story['slider_label']); ?>">
    </div>
</section>
