<?php
/**
 * Polaroid s trakama.
 * @var array  $polaroid ['img', 'alt', 'caption', 'pos' (object-position, neobavezno)]
 * @var string $polaroid_class dodatna klasa (npr. za dodatni nagib)
 */
?>
<figure class="mm-polaroid <?php echo esc_attr($polaroid_class ?? ''); ?>">
    <div class="mm-polaroid__card">
        <div class="mm-polaroid__photo">
            <?php echo mm_img($polaroid['img'], '(max-width: 899px) 470px, 820px', $polaroid['alt'], isset($polaroid['pos']) ? ['style' => 'object-position:' . $polaroid['pos']] : []); ?>
        </div>
        <figcaption class="mm-polaroid__caption"><?php echo esc_html($polaroid['caption']); ?></figcaption>
    </div>
    <span class="mm-polaroid__tape mm-polaroid__tape--top" aria-hidden="true"></span>
    <span class="mm-polaroid__tape mm-polaroid__tape--bottom" aria-hidden="true"></span>
</figure>
