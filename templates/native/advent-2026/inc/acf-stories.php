<?php
/**
 * Članci za bor iz ACF polja "Native oprema → Borko - advent" (plugins/acf.php, tg_advent_borko_fields).
 */

if (!defined('ADVENT_BORKO_CATEGORIES')) {
    // slug ACF repeatera => naziv kategorije na stranici (mora odgovarati $advent_categories)
    define('ADVENT_BORKO_CATEGORIES', [
        'recepti' => 'Recepti',
        'pokloni' => 'Pokloni',
        'dom'     => 'Dom',
        'stil'    => 'Stil',
        'ljepota' => 'Ljepota',
    ]);
}

if (!defined('ADVENT_BORKO_CITIES')) {
    // slug grada => naziv; slug = 'id' grada u $advent_cities (inc/data.php) i stanica na karti.
    // Zimske aktivnosti vežu se uz grad i prikazuju samo uz Adventski vodič (ne na boru).
    define('ADVENT_BORKO_CITIES', [
        'zagreb'    => 'Zagreb',
        'zagrebacka_zupanija' => 'Zagrebačka županija',
        'osijek'    => 'Osijek',
        'pula'      => 'Pula',
        'rijeka'    => 'Rijeka',
        'split'     => 'Split',
        'makarska'  => 'Makarska',
        'dubrovnik' => 'Dubrovnik',
    ]);
}

if (!defined('ADVENT_BORKO_WINTER')) {
    define('ADVENT_BORKO_WINTER', 'Zimske aktivnosti'); // kategorija aktivnosti po gradovima
    // ACF grupe (plugins/acf.php): tab "Kategorije" => advent_borko_kategorije[<slug kategorije>],
    // tab "Zimske aktivnosti" => advent_borko_vodic[<slug grada>]. Unutar grupe je repeater po stavci.
    define('ADVENT_BORKO_GROUP_CATEGORIES', 'advent_borko_kategorije');
    define('ADVENT_BORKO_GROUP_CITIES', 'advent_borko_vodic');
    // Tab "Sponzori": repeater logotipa (logo + naziv) za sekciju na dnu stranice (inc/client-logos.php).
    define('ADVENT_BORKO_SPONSORS', 'advent_borko_sponzori');
}

if (!function_exists('advent_borko_portal')) {
    function advent_borko_portal(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (str_contains($host, 'story.hr')) {
            return 'Story';
        }
        if (str_starts_with($path, '/super1/')) {
            return 'Super1';
        }
        return 'Telegram';
    }
}

if (!function_exists('advent_borko_story')) {
    function advent_borko_story(array $row, string $slug, string $category, string $city = ''): ?array
    {
        $url   = esc_url_raw(trim((string) ($row['url'] ?? '')), ['http', 'https']);
        $title = trim((string) ($row['title'] ?? ''));
        if ($url === '' || $title === '') {
            return null; // nepotpun red se preskače
        }

        // Ručno postavljena slika ima prednost pred slikom povučenom s portala (og:image).
        $image_id = (int) ($row['image'] ?? 0);
        $image    = $image_id ? (string) wp_get_attachment_image_url($image_id, 'large') : '';
        $alt      = $image_id ? (string) get_post_meta($image_id, '_wp_attachment_image_alt', true) : '';
        if ($image === '') {
            $image = esc_url_raw(trim((string) ($row['og_image'] ?? '')), ['http', 'https']);
        }

        return [
            // Stabilan ID iz URL-a: ne ovisi o redoslijedu redova u repeateru.
            'id'        => $slug . '-' . substr(md5($url), 0, 10),
            'title'     => $title,
            'category'  => $category,
            'city'      => $city,
            'portal'    => advent_borko_portal($url),
            'icon'      => '',
            'excerpt'   => trim((string) ($row['description'] ?? '')),
            'body'      => '',
            'image'     => $image,
            'image_alt' => $alt !== '' ? $alt : $title,
            'url'       => $url,
            'position'  => null,
            'published' => true,
        ];
    }
}

if (!function_exists('advent_borko_stories')) {
    /** @return array|null null kad Borko - advent nije uključen na postu */
    function advent_borko_stories(int $post_id): ?array
    {
        if (!$post_id || !function_exists('get_field') || !get_field('advent_borko', $post_id)) {
            return null;
        }

        $categories = get_field(ADVENT_BORKO_GROUP_CATEGORIES, $post_id);
        $cities     = get_field(ADVENT_BORKO_GROUP_CITIES, $post_id);
        $stories = [];
        foreach (ADVENT_BORKO_CATEGORIES as $slug => $category) {
            $stories = array_merge($stories, advent_borko_repeater_stories($categories[$slug] ?? null, $slug, $category));
        }
        foreach (array_keys(ADVENT_BORKO_CITIES) as $city) {
            // Prefiks 'grad_' drži id-eve aktivnosti stabilnima (baza znanja, preporuke u chatu).
            $stories = array_merge($stories, advent_borko_repeater_stories($cities[$city] ?? null, 'grad_' . $city, ADVENT_BORKO_WINTER, $city));
        }
        return $stories;
    }
}

if (!function_exists('advent_borko_repeater_stories')) {
    /** Članci iz redova jednog ACF repeatera; $slug je prefiks id-a članka. */
    function advent_borko_repeater_stories($rows, string $slug, string $category, string $city = ''): array
    {
        if (!is_array($rows)) {
            return [];
        }
        $stories = [];
        foreach ($rows as $row) {
            $story = is_array($row) ? advent_borko_story($row, $slug, $category, $city) : null;
            if ($story) {
                $stories[] = $story;
            }
        }
        return $stories;
    }
}
