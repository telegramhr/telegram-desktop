<?php
$glint_path = '<path d="M31 4C29 27 23 32 5 36c20 2 24 8 27 31 3-24 8-29 26-32C39 32 35 26 31 4Z" fill="currentColor"/><path d="m9 12 5 7m38 36 4 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>';
?>
<section class="tm-hero" aria-labelledby="tm-hero-title">
    <h1 id="tm-hero-title"><?php echo esc_html($telemach['hero']['title']); ?></h1>
    <div class="tm-handline">
        <svg class="tm-glint tm-glint-left" viewBox="0 0 64 72" aria-hidden="true"><?php echo $glint_path; ?></svg>
        <svg class="tm-glint tm-glint-right" viewBox="0 0 64 72" aria-hidden="true"><?php echo $glint_path; ?></svg>
        <p><?php echo esc_html($telemach['hero']['handline']); ?></p>
        <svg class="tm-underline" viewBox="0 0 560 26" preserveAspectRatio="none" aria-hidden="true"><path d="M8 14C130 3 356 4 551 11M61 22c142-9 322-10 421-7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
    </div>
</section>
