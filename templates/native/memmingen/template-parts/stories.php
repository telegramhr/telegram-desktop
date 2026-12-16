<?php $stories = $m['stories']; ?>
<section class="mm-section mm-stories">
    <div class="mm-wrap">
        <div class="mm-split">
            <div class="mm-split__head">
                <h2 class="mm-h2"><?php echo esc_html($stories['title']); ?></h2>
                <p class="mm-body"><?php echo esc_html($stories['lead']); ?></p>
            </div>
            <?php $polaroid = $stories['polaroid']; $polaroid_class = 'mm-polaroid--tilt'; include __DIR__ . '/polaroid.php'; ?>
        </div>
        <div class="mm-zigzag">
            <?php foreach ($stories['rows'] as $row) : include __DIR__ . '/row.php'; endforeach; ?>
        </div>
    </div>
</section>
