<?php $offer = $telemach['offer']; ?>
<section class="tm-offer" aria-labelledby="tm-offer-title">
    <h2 id="tm-offer-title"><?php echo nl2br(esc_html($offer['title']), false); ?></h2>
    <p><a href="<?php echo esc_url($offer['lead_link']['url']); ?>" target="_blank" rel="noopener sponsored"><?php echo esc_html($offer['lead_link']['label']); ?></a>.</p>
    <p><?php echo esc_html($offer['text']); ?></p>
    <a class="tm-offer-button" href="<?php echo esc_url($offer['cta']['url']); ?>" target="_blank" rel="noopener sponsored"><?php echo esc_html($offer['cta']['label']); ?></a>
</section>
