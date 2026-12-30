<?php /* Slovo "g" ima vlastiti razmak jer se uz negativni letter-spacing naslova sudara sa susjednim slovima. */ ?>
<h2 class="film-title">Po<span>g</span>ledaj priču</h2>
<?php /* Desktop: poster otvara video u prozoru. Mobitel: video (ili ogledna priča) ostaje na stranici u .inline. */ ?>
<button class="film" id="hepFilm" type="button" aria-label="<?php echo esc_attr('Pokreni video: ' . $hep['video']['title']); ?>" aria-haspopup="dialog">
    <?php if ($hep['video']['poster'] !== '') : ?>
        <img class="film-poster" src="<?php echo esc_url($hep['video']['poster']); ?>" alt="" width="1080" height="1920" loading="lazy">
    <?php else : ?>
        <img class="crop crop-wide" src="<?php echo esc_url($hep_image); ?>" alt="" width="1586" height="992" loading="lazy">
    <?php endif; ?>
    <span></span>
</button>
<div class="inline" id="hepInlinePlayer"></div>
