<?php
/** @var array $memmingen iz index.php */
$m = $memmingen;
?>
<div class="mm" id="mm-top" data-track-category="<?php echo esc_attr($m['tracking_category']); ?>">
    <main>
        <?php include __DIR__ . '/template-parts/hero.php'; ?>
        <?php include __DIR__ . '/template-parts/intro.php'; ?>

        <section class="mm-video-section mm-video-section--first" aria-label="<?php echo esc_attr($m['videos']['video-1']['label']); ?>">
            <div class="mm-wrap">
                <?php $video_id = 'video-1'; include __DIR__ . '/template-parts/video.php'; ?>
            </div>
        </section>

        <?php include __DIR__ . '/template-parts/location.php'; ?>
        <?php include __DIR__ . '/template-parts/marquee.php'; ?>

        <section class="mm-section mm-fischertag">
            <div class="mm-wrap mm-zigzag">
                <?php foreach ($m['fischertag'] as $row) : include __DIR__ . '/template-parts/row.php'; endforeach; ?>
            </div>
        </section>

        <figure class="mm-bleed">
            <?php echo mm_img($m['traditions_photo']['img'], '100vw', $m['traditions_photo']['alt']); ?>
        </figure>

        <?php include __DIR__ . '/template-parts/stories.php'; ?>
        <?php include __DIR__ . '/template-parts/popculture.php'; ?>

        <section class="mm-video-section mm-video-section--second" aria-label="<?php echo esc_attr($m['videos']['video-2']['label']); ?>">
            <div class="mm-wrap">
                <?php if (!empty($m['videos']['video-2']['title'])) : ?>
                    <header class="mm-video-head">
                        <h2 class="mm-h2"><?php echo esc_html($m['videos']['video-2']['title']); ?></h2>
                        <?php if (!empty($m['videos']['video-2']['subtitle'])) : ?>
                            <p class="mm-body"><?php echo esc_html($m['videos']['video-2']['subtitle']); ?></p>
                        <?php endif; ?>
                    </header>
                <?php endif; ?>
                <?php $video_id = 'video-2'; include __DIR__ . '/template-parts/video.php'; ?>
            </div>
        </section>

        <?php include __DIR__ . '/template-parts/events.php'; ?>
        <?php include __DIR__ . '/template-parts/seasons.php'; ?>
        <?php include __DIR__ . '/template-parts/trips.php'; ?>

        <section class="mm-closing">
            <div class="mm-wrap">
                <p class="mm-closing__text"><?php echo esc_html($m['closing']['text']); ?> <span><?php echo esc_html($m['closing']['highlight']); ?></span></p>
            </div>
        </section>

        <figure class="mm-bleed">
            <?php echo mm_img($m['closing']['photo']['img'], '100vw', $m['closing']['photo']['alt']); ?>
        </figure>
    </main>

    <footer class="mm-footer">
        <div class="mm-wrap">
            <img class="mm-footer__logo" src="<?php echo mm_svg('presshaus-logo'); ?>" width="233" height="32" alt="Presshaus">
            <hr class="mm-footer__rule">
            <p class="mm-footer__copy"><?php echo esc_html($m['footer']['copyright']); ?></p>
            <a class="mm-footer__top" href="#mm-top" data-track="footer:natrag-na-vrh"><?php echo esc_html($m['footer']['top']); ?></a>
        </div>
    </footer>
</div>
