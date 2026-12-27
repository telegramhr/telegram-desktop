<header>
    <div class="top">
        <?php include __DIR__ . '/logos.php'; ?>
        <h1>POVEŽI<br>BUDUĆNOST</h1>
        <p>Istraži mjesto gdje sunce i vjetar zajedno stvaraju električnu energiju</p>
    </div>
    <div class="land">
        <img src="<?php echo esc_url($hep_image); ?>" alt="Solarni paneli i vjetroturbine u Ravnim kotarima" width="1586" height="992" fetchpriority="high">
        <?php foreach ($hep['spots'] as $spot) : ?>
            <button class="spot spot-<?php echo esc_attr($spot['id']); ?>" type="button" data-spot="<?php echo esc_attr($spot['id']); ?>" aria-haspopup="dialog">
                <?php if ($spot['sublabel'] !== '') : ?>
                    <span><?php echo esc_html($spot['label']); ?><small><?php echo esc_html($spot['sublabel']); ?></small></span>
                <?php else : ?>
                    <?php echo esc_html($spot['label']); ?>
                <?php endif; ?>
            </button>
        <?php endforeach; ?>
        <div class="caption">
            <p>Odaberi označenu točku i otkrij kako nastaje energija.</p>
        </div>
    </div>
</header>
