<?php
/**
 * Članci i video iz ACF polja "Native oprema" (plugins/acf.php, tg_hep_landing_fields).
 * Tabovi "Članci" i "Video" prikazuju se u adminu samo kad je Template = HEP_LANDING_TEMPLATE.
 */

if (!defined('HEP_LANDING_TEMPLATE')) {
    define('HEP_LANDING_TEMPLATE', 'hep-landing/index');
    define('HEP_LANDING_STORIES', 'hep_landing_clanci'); // repeater: url, title, description, og_image, image
    define('HEP_LANDING_VIDEO', 'hep_landing_video');    // URL vertikalnog videa: MP4 ili YouTube
}

if (!function_exists('hep_landing_stories')) {
    /** @return array|null null kad u adminu nije unesen nijedan potpun članak (koristi se ogledni sadržaj) */
    function hep_landing_stories(int $post_id): ?array
    {
        $rows = $post_id && function_exists('get_field') ? get_field(HEP_LANDING_STORIES, $post_id) : null;
        if (!is_array($rows)) {
            return null;
        }

        $stories = [];
        foreach ($rows as $row) {
            $url   = esc_url_raw(trim((string) ($row['url'] ?? '')), ['http', 'https']);
            $title = trim((string) ($row['title'] ?? ''));
            if ($url === '' || $title === '') {
                continue; // nepotpun red se preskače
            }

            // Ručno postavljena slika ima prednost pred slikom povučenom s portala (og:image).
            $image_id = (int) ($row['image'] ?? 0);
            $image    = $image_id ? (string) wp_get_attachment_image_url($image_id, 'large') : '';
            $alt      = $image_id ? (string) get_post_meta($image_id, '_wp_attachment_image_alt', true) : '';
            if ($image === '') {
                $image = esc_url_raw(trim((string) ($row['og_image'] ?? '')), ['http', 'https']);
            }

            $stories[] = [
                'title'     => $title,
                'excerpt'   => trim((string) ($row['description'] ?? '')),
                'url'       => $url,
                'image'     => $image,
                'image_alt' => $alt,
                'crop'      => 'wide', // bez slike članka kartica prikazuje cijelu ilustraciju
            ];
        }
        return $stories ?: null;
    }
}

if (!function_exists('hep_landing_video_url')) {
    /** URL videa iz admina; prazan string kad nije unesen ili nije http(s). */
    function hep_landing_video_url(int $post_id): string
    {
        $url = $post_id && function_exists('get_field') ? get_field(HEP_LANDING_VIDEO, $post_id) : '';
        return esc_url_raw(trim((string) $url), ['http', 'https']);
    }
}
