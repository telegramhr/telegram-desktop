<?php

/**
 * Pomoćne funkcije za Memmingen landing. Prefiks mm_ jer se predložak učitava unutar teme.
 */

if (!function_exists('mm_img')) {
    /**
     * Responzivni <img> iz assets/img/manifest.json (WebP u više širina).
     *
     * @param string $name  Ime slike bez širine (npr. 'rathaus').
     * @param string $sizes Vrijednost atributa sizes.
     * @param string $alt   Alt tekst ('' za dekorativne slike).
     * @param array  $attrs Dodatni atributi; 'loading' => 'eager' za LCP sliku.
     */
    /* $sizes = širina u kojoj se fotka stvarno iscrtava: kod object-fit: cover u uskom/visokom okviru to je visina × omjer fotke, ne širina okvira. */
    function mm_img(string $name, string $sizes, string $alt = '', array $attrs = []): string
    {
        static $manifest = null;
        if ($manifest === null) {
            $manifest = json_decode((string) file_get_contents(__DIR__ . '/../assets/img/manifest.json'), true) ?: [];
        }
        if (!isset($manifest[$name])) {
            return '';
        }

        $base   = get_stylesheet_directory_uri() . '/templates/native/memmingen/assets/img/';
        $meta   = $manifest[$name];
        $widths = $meta['widths'];
        $srcset = array_map(static fn(int $w): string => esc_url($base . $name . '-' . $w . '.webp') . ' ' . $w . 'w', $widths);

        $attrs = array_merge([
            'src'      => $base . $name . '-' . end($widths) . '.webp',
            'srcset'   => implode(', ', $srcset),
            'sizes'    => $sizes,
            'width'    => $meta['w'],
            'height'   => $meta['h'],
            'alt'      => $alt,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ], $attrs);

        $html = '<img';
        foreach ($attrs as $key => $value) {
            if ($value === null) {
                continue;
            }
            $html .= ' ' . $key . '="' . ($key === 'src' ? esc_url($value) : esc_attr((string) $value)) . '"';
        }
        return $html . '>';
    }
}

if (!function_exists('mm_svg')) {
    /** URL SVG ikone iz assets/svg. */
    function mm_svg(string $name): string
    {
        return esc_url(get_stylesheet_directory_uri() . '/templates/native/memmingen/assets/svg/' . $name . '.svg');
    }
}

if (!function_exists('mm_text')) {
    /** Escapea tekst, ali propušta <em> iz data.php. */
    function mm_text(string $text): string
    {
        return wp_kses($text, ['em' => []]);
    }
}
