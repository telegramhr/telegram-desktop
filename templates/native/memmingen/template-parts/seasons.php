<?php
$seasons = $m['seasons'];
$items   = $seasons['items'];
?>
<section class="mm-section mm-seasons">
    <div class="mm-wrap">
        <header class="mm-seasons__head">
            <h2 class="mm-h2">
                <span class="mm-line"><?php echo esc_html($seasons['title'][0]); ?></span>
                <span class="mm-line mm-rust"><?php echo esc_html($seasons['title'][1]); ?></span>
            </h2>
            <p class="mm-body"><?php echo esc_html($seasons['lead']); ?></p>
        </header>

        <div class="mm-season" data-seasons>
            <div class="mm-season__panels">
                <?php foreach ($items as $i => $item) : ?>
                    <div class="mm-season__panel<?php echo $i === 0 ? ' is-active' : ''; ?>" id="mm-season-<?php echo esc_attr($item['id']); ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
                        <div class="mm-season__photos">
                            <div class="mm-season__main">
                                <?php echo mm_img($item['img'], '(max-width: 899px) 610px, 910px', $item['alt']); ?>
                                <p class="mm-season__overlay" aria-hidden="true"><?php echo esc_html($item['name']); ?></p>
                            </div>
                            <figure class="mm-season__small">
                                <?php echo mm_img($item['small'], '(max-width: 899px) 230px, 400px', $item['small_alt']); ?>
                                <figcaption><?php echo esc_html($item['caption']); ?></figcaption>
                            </figure>
                        </div>
                        <div class="mm-season__text">
                            <p class="mm-label"><?php echo esc_html($item['range']); ?></p>
                            <h3 class="mm-season__title"><?php echo esc_html($item['name']); ?></h3>
                            <p class="mm-body"><?php echo esc_html($item['text']); ?></p>
                            <ul class="mm-tags">
                                <?php foreach ($item['tags'] as $tag) : ?>
                                    <li><?php echo esc_html($tag); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mm-timeline">
                <p class="mm-label mm-timeline__hint" aria-hidden="true"><?php echo esc_html($seasons['hint']); ?></p>
                <div class="mm-timeline__track" data-timeline>
                    <?php foreach ($items as $i => $item) : ?>
                        <button class="mm-timeline__segment<?php echo $i === 0 ? ' is-active' : ''; ?>" type="button" data-index="<?php echo (int) $i; ?>"
                            aria-controls="mm-season-<?php echo esc_attr($item['id']); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>">
                            <span class="mm-timeline__months" aria-hidden="true">
                                <?php foreach ($item['months'] as $month) : ?><span><?php echo esc_html($month); ?></span><?php endforeach; ?>
                            </span>
                            <span class="mm-timeline__bar" aria-hidden="true"></span>
                            <span class="mm-timeline__name"><?php echo esc_html($item['name']); ?></span>
                        </button>
                    <?php endforeach; ?>
                    <span class="mm-timeline__handle" data-handle role="slider" tabindex="0" aria-label="Godišnje doba"
                        aria-valuemin="1" aria-valuemax="<?php echo count($items); ?>" aria-valuenow="1" aria-valuetext="<?php echo esc_attr($items[0]['name']); ?>">
                        <img src="<?php echo mm_svg('handle'); ?>" width="54" height="54" alt="" draggable="false">
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>
