<?php $intro = $m['intro']; ?>
<section class="mm-section mm-intro">
    <div class="mm-wrap">
        <p class="mm-body mm-intro__text"><?php echo mm_text($intro['text']); ?></p>
        <div class="mm-intro__gallery">
            <?php foreach ($intro['gallery'] as $i => $photo) : ?>
                <figure class="mm-intro__photo">
                    <?php echo mm_img($photo['img'], $i === 0 ? '(max-width: 899px) 630px, 810px' : '(max-width: 899px) 330px, 810px', $photo['alt']); ?>
                </figure>
            <?php endforeach; ?>
        </div>
        <div class="mm-intro__head">
            <h2 class="mm-h2 mm-rust"><?php echo esc_html($intro['title']); ?></h2>
            <p class="mm-body"><?php echo esc_html($intro['lead']); ?></p>
        </div>
    </div>
</section>
