<?php $pop = $m['popculture']; ?>
<section class="mm-section mm-pop">
    <div class="mm-wrap">
        <h2 class="mm-h2 mm-center"><?php echo esc_html($pop['title']); ?></h2>
        <div class="mm-zigzag">
            <?php $row = $pop['marvel'] + ['flip' => false]; include __DIR__ . '/row.php'; ?>

            <article class="mm-row mm-row--flip mm-pop__gandalf">
                <div class="mm-row__text">
                    <h3 class="mm-h3"><?php echo esc_html($pop['gandalf']['title']); ?></h3>
                    <?php foreach ($pop['gandalf']['paragraphs'] as $paragraph) : ?>
                        <p class="mm-body"><?php echo mm_text($paragraph); ?></p>
                    <?php endforeach; ?>
                </div>
                <div class="mm-row__photo mm-row__photo--polaroid">
                    <?php $polaroid = $pop['gandalf']['polaroid']; $polaroid_class = 'mm-polaroid--tilt mm-polaroid--portrait'; include __DIR__ . '/polaroid.php'; ?>
                </div>
            </article>
        </div>
    </div>
</section>
