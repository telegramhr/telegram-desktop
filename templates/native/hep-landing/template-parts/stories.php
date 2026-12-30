<h2 id="storiesTitle">Budućnost je već ovdje</h2>
<section class="stories" aria-labelledby="storiesTitle">
    <?php foreach ($hep['stories'] as $story) : ?>
        <a class="story" href="<?php echo esc_url($story['url']); ?>">
            <figure>
                <?php if (!empty($story['image'])) : ?>
                    <img src="<?php echo esc_url($story['image']); ?>" alt="<?php echo esc_attr($story['image_alt'] ?? ''); ?>" loading="lazy">
                <?php else : ?>
                    <img class="crop crop-<?php echo esc_attr($story['crop']); ?>" src="<?php echo esc_url($hep_image); ?>" alt="" width="1586" height="992" loading="lazy">
                <?php endif; ?>
            </figure>
            <h3><?php echo esc_html($story['title']); ?></h3>
            <p><?php echo esc_html($story['excerpt']); ?></p>
            <strong>Istraži priču ↗</strong>
        </a>
    <?php endforeach; ?>
</section>
