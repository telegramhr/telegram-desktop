<?php $hero = $m['hero']; ?>
<header class="mm-hero">
    <div class="mm-hero__strips">
        <?php foreach ($hero['strips'] as $i => $strip) : ?>
            <div class="mm-hero__strip" style="--i:<?php echo (int) $i; ?>">
                <?php echo mm_img($strip['img'], '(max-width: 899px) 50vw, 25vw', $strip['alt'], $i === 0 ? ['loading' => 'eager', 'fetchpriority' => 'high'] : ['loading' => 'eager']); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="mm-hero__scrim" aria-hidden="true"></div>
    <div class="mm-hero__text">
        <img class="mm-hero__logo" src="<?php echo mm_svg('telegram-logo'); ?>" width="235" height="25" alt="Telegram">
        <h1 class="mm-hero__title"><?php echo esc_html($hero['title']); ?></h1>
        <p class="mm-hero__subtitle"><?php echo esc_html($hero['subtitle']); ?></p>
    </div>
</header>
