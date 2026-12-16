<?php $trips = $m['trips']; ?>
<section class="mm-section mm-trips">
    <div class="mm-wrap">
        <img class="mm-trips__plane" src="<?php echo mm_svg('avion'); ?>" width="240" height="240" alt="">
        <header class="mm-trips__head">
            <h2 class="mm-h2"><?php echo esc_html($trips['title']); ?></h2>
            <p class="mm-body"><?php echo esc_html($trips['lead']); ?></p>
        </header>

        <div class="mm-map" data-map>
            <div class="mm-map__view">
                <div class="mm-map__base">
                    <?php echo mm_img('map-base', '(max-width: 899px) 645px, 1536px', 'Karta regije Allgäu i Bavarske s Memmingenom i izletištima'); ?>
                    <span class="mm-map__pin mm-map__pin--home" style="--x:<?php echo (float) $trips['home']['x']; ?>%;--y:<?php echo (float) $trips['home']['y']; ?>%">
                        <img src="<?php echo mm_svg('marker-home'); ?>" width="30" height="40" alt="">
                        <span class="mm-map__home-label"><?php echo esc_html($trips['home']['name']); ?></span>
                    </span>
                    <?php foreach ($trips['places'] as $place) : ?>
                        <button class="mm-map__pin" type="button" data-place="<?php echo esc_attr($place['id']); ?>"
                            style="--x:<?php echo (float) $place['x']; ?>%;--y:<?php echo (float) $place['y']; ?>%"
                            aria-controls="mm-popup-<?php echo esc_attr($place['id']); ?>" aria-expanded="false" aria-label="<?php echo esc_attr($place['name']); ?>">
                            <img class="mm-map__marker" src="<?php echo mm_svg('marker'); ?>" width="30" height="40" alt="">
                            <img class="mm-map__marker mm-map__marker--active" src="<?php echo mm_svg('marker-active'); ?>" width="30" height="40" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
                <p class="mm-map__credit">© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors</p>
            </div>

            <?php foreach ($trips['places'] as $place) : ?>
                <div class="mm-map__popup" id="mm-popup-<?php echo esc_attr($place['id']); ?>" data-popup="<?php echo esc_attr($place['id']); ?>" role="dialog" aria-label="<?php echo esc_attr($place['name']); ?>" hidden>
                    <?php echo mm_img($place['img'], '300px', $place['name']); ?>
                    <div class="mm-map__popup-text">
                        <p class="mm-label mm-rust"><?php echo esc_html($place['kicker']); ?></p>
                        <h3 class="mm-map__popup-title"><?php echo esc_html($place['name']); ?></h3>
                        <p class="mm-map__popup-desc"><?php echo esc_html($place['text']); ?></p>
                        <?php if ($place['credit']) : ?><p class="mm-map__popup-credit"><?php echo esc_html($place['credit']); ?></p><?php endif; ?>
                    </div>
                    <button class="mm-map__close" type="button" aria-label="Zatvori">×</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
