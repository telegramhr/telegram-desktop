<?php $loc = $m['location']; ?>
<section class="mm-section mm-location">
    <div class="mm-wrap">
        <div class="mm-split">
            <div class="mm-split__head">
                <h2 class="mm-h2">
                    <?php foreach ($loc['title'] as $i => $line) : ?>
                        <span class="mm-line<?php echo $i === 1 ? ' mm-pine' : ''; ?>"><?php echo esc_html($line); ?></span>
                    <?php endforeach; ?>
                </h2>
                <p class="mm-body"><?php echo esc_html($loc['lead']); ?></p>
            </div>
            <?php $polaroid = $loc['polaroid']; $polaroid_class = ''; include __DIR__ . '/polaroid.php'; ?>
        </div>

        <ol class="mm-route" aria-label="Od zračne luke do povijesne jezgre">
            <?php foreach ($loc['stops'] as $i => $stop) : ?>
                <li class="mm-route__stop mm-route__stop--<?php echo (int) $i; ?>">
                    <img class="mm-route__dot" src="<?php echo mm_svg($i === 2 ? 'route-stop-end' : 'route-stop'); ?>" width="18" height="18" alt="">
                    <span class="mm-route__name"><?php echo esc_html($stop['name']); ?></span>
                    <span class="mm-route__note"><?php echo esc_html($stop['note']); ?></span>
                </li>
                <?php if (isset($loc['legs'][$i])) : ?>
                    <li class="mm-route__leg mm-route__leg--<?php echo $i === 0 ? 'shuttle' : 'walk'; ?>" aria-label="<?php echo esc_attr($loc['legs'][$i]); ?>">
                        <span class="mm-route__line" aria-hidden="true"></span>
                        <span class="mm-route__label" aria-hidden="true"><?php echo esc_html($loc['legs'][$i]); ?></span>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>

        <div class="mm-routes">
            <p class="mm-body mm-routes__intro"><?php echo esc_html($loc['routes_intro']); ?></p>
            <div class="mm-routes__grid">
                <?php foreach ($loc['routes'] as $route) : ?>
                    <article class="mm-routes__item mm-routes__item--<?php echo esc_attr($route['color']); ?>">
                        <h3 class="mm-h3">
                            <img src="<?php echo mm_svg('route-dot-' . $route['color']); ?>" width="16" height="16" alt="">
                            <?php echo esc_html($route['title']); ?>
                        </h3>
                        <p class="mm-body"><?php echo esc_html($route['text']); ?></p>
                        <dl class="mm-routes__info">
                            <div><dt>POČETAK I ZAVRŠETAK</dt> <dd><?php echo esc_html($route['start']); ?></dd></div>
                            <div><dt>TRAJANJE</dt> <dd><?php echo esc_html($route['duration']); ?></dd></div>
                        </dl>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
