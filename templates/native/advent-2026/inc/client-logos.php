<?php
/**
 * Logotipi za sekciju ClientLogos (template-parts/client-logos.php) iz ACF taba "Sponzori" (ADVENT_BORKO_SPONSORS).
 * Prazan niz (Borko nije uključen ili nema nijednog ispravnog reda) = sekcija se ne prikazuje.
 * Svaki logo: ['name' => alt tekst, 'src' => URL, 'width' => int, 'height' => int] (0 = nepoznato).
 */

require_once __DIR__ . '/acf-stories.php';

if (!function_exists('advent_client_logos')) {
    function advent_client_logos(int $post_id): array
    {
        if (!$post_id || !function_exists('get_field') || !get_field('advent_borko', $post_id)) {
            return [];
        }
        $rows = get_field(ADVENT_BORKO_SPONSORS, $post_id);
        if (!is_array($rows)) {
            return [];
        }

        $logos = [];
        foreach ($rows as $row) {
            $name     = trim((string) ($row['name'] ?? ''));
            $image_id = (int) ($row['logo'] ?? 0);
            // medium_large (768 px) je dovoljno oštar za okvir logotipa i na retina ekranima.
            $image = $image_id ? wp_get_attachment_image_src($image_id, 'medium_large') : false;
            if ($name === '' || !$image) {
                continue; // nepotpun red se preskače
            }
            $logos[] = ['name' => $name, 'src' => (string) $image[0], 'width' => (int) $image[1], 'height' => (int) $image[2]];
        }
        return $logos;
    }
}
