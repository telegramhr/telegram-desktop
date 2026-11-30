<header class="ud-header">
    <div class="brand">PRESSHAUS</div>
    <nav class="portals" aria-label="Portali">
        <?php foreach ($advent_portals as $name => $url) : ?>
            <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo esc_html(mb_strtoupper($name)); ?></a>
        <?php endforeach; ?>
    </nav>
    <nav class="page-nav" aria-label="Navigacija stranice">
        <a class="pill" href="#tree">Borkov bor</a>
        <a class="pill" href="#adventski-vodic">Adventski vodič</a>
        <button class="pill" id="about" type="button">O projektu</button>
    </nav>
</header>
