<div class="mm-marquee" aria-hidden="true">
    <div class="mm-marquee__track">
        <?php for ($copy = 0; $copy < 2; $copy++) : ?>
            <?php foreach ($m['marquee'] as $tile) : ?>
                <div class="mm-marquee__tile"><?php echo mm_img($tile['img'], '(max-width: 899px) 200px, 400px', ''); ?></div>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>
