<?php
/**
 * Cik-cak red: tekst + fotografija. Na mobitelu je fotografija uvijek prva.
 * @var array $row ['title', 'paragraphs', 'img', 'alt', 'flip']
 */
?>
<article class="mm-row<?php echo !empty($row['flip']) ? ' mm-row--flip' : ''; ?>">
    <div class="mm-row__text">
        <h3 class="mm-h3"><?php echo esc_html($row['title']); ?></h3>
        <?php foreach ($row['paragraphs'] as $paragraph) : ?>
            <p class="mm-body"><?php echo mm_text($paragraph); ?></p>
        <?php endforeach; ?>
    </div>
    <figure class="mm-row__photo">
        <?php echo mm_img($row['img'], '(max-width: 899px) 90vw, 622px', $row['alt']); ?>
    </figure>
</article>
