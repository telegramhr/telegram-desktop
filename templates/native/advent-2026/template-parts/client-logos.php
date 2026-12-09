<?php
/**
 * ClientLogos: logotipi sponzora na dnu landinga (podaci: ACF tab "Sponzori", inc/client-logos.php).
 * Bez nijednog unesenog logotipa sekcija se ne prikazuje.
 */
require_once dirname(__DIR__) . '/inc/client-logos.php';

$client_logos = advent_client_logos((int) get_the_ID());

if (!$client_logos) {
    return;
}
?>
<section class="client-logos" id="clientLogos" aria-labelledby="clientLogosTitle">
    <h2 class="eyebrow" id="clientLogosTitle">Partneri projekta</h2>
    <!-- Kad logotipi ne stanu u jedan red, src/modules/client-logos.js dodaje kopiju liste i uključuje marquee. -->
    <div class="client-logos-track">
    <div class="client-logos-marquee">
    <ul class="client-logos-list">
        <?php foreach ($client_logos as $logo) : ?>
            <li class="client-logo">
                <img src="<?php echo esc_url($logo['src']); ?>" alt="<?php echo esc_attr($logo['name']); ?>"
                    <?php if ($logo['width'] && $logo['height']) : ?>width="<?php echo (int) $logo['width']; ?>" height="<?php echo (int) $logo['height']; ?>"<?php endif; ?>
                    loading="lazy" decoding="async">
            </li>
        <?php endforeach; ?>
    </ul>
    </div>
    </div>
</section>
