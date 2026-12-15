<?php $events = $m['events']; ?>
<section class="mm-section mm-events">
    <div class="mm-wrap">
        <header class="mm-events__head">
            <h2 class="mm-h2"><?php echo esc_html($events['title']); ?></h2>
            <p class="mm-body"><?php echo esc_html($events['lead']); ?></p>
        </header>

        <div class="mm-carousel" data-carousel data-autoplay="<?php echo (int) $events['autoplay_ms']; ?>" role="region" aria-roledescription="carousel" aria-label="Događanja u Memmingenu">
            <?php foreach ($events['slides'] as $i => $slide) : ?>
                <article class="mm-carousel__slide<?php echo $i === 0 ? ' is-active' : ''; ?>" data-slide="<?php echo esc_attr($slide['id']); ?>"
                    role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr(($i + 1) . ' / ' . count($events['slides'])); ?>"<?php echo $i === 0 ? '' : ' aria-hidden="true"'; ?>>
                    <?php echo mm_img($slide['img'], '(max-width: 1440px) 100vw, 1312px', $slide['alt']); ?>
                    <div class="mm-carousel__text">
                        <h3 class="mm-carousel__title"><?php echo esc_html($slide['title']); ?></h3>
                        <p class="mm-body"><?php echo esc_html($slide['text']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
            <button class="mm-carousel__arrow mm-carousel__arrow--prev" type="button" data-dir="-1" aria-label="Prethodno događanje">
                <img src="<?php echo mm_svg('chevron'); ?>" width="32" height="32" alt="">
            </button>
            <button class="mm-carousel__arrow mm-carousel__arrow--next" type="button" data-dir="1" aria-label="Sljedeće događanje">
                <img src="<?php echo mm_svg('chevron'); ?>" width="32" height="32" alt="">
            </button>
        </div>
    </div>
</section>
