<?php
/**
 * Video s posterom; <video> se ubacuje tek na klik (src/modules/video.js), pa stranica ne skida ništa dok korisnik ne pokrene.
 * @var string $video_id
 */
$video = $m['videos'][$video_id];
$base  = trailingslashit($m['video_base']);
?>
<div class="mm-video" data-video="<?php echo esc_attr($video_id); ?>"
    <?php if ($video['ready']) : ?>
        data-src="<?php echo esc_url($base . $video_id . '-1080.mp4'); ?>"
        data-src-mobile="<?php echo esc_url($base . $video_id . '-720.mp4'); ?>"
    <?php endif; ?>>
    <?php echo mm_img($video['poster'], '(max-width: 1440px) 100vw, 1312px', ''); ?>
    <button class="mm-video__play" type="button" aria-label="<?php echo esc_attr('Pokreni: ' . $video['label']); ?>" <?php disabled(!$video['ready']); ?>>
        <img src="<?php echo mm_svg('play'); ?>" width="104" height="104" alt="">
        <img class="mm-video__triangle" src="<?php echo mm_svg('play-triangle'); ?>" width="29" height="23" alt="">
    </button>
</div>
