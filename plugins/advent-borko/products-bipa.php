<?php
/**
 * Borko - BIPA: proizvodi iz božićnog letka (data/bipa-katalog.json, prepisano iz PDF-a).
 *
 * U katalogu su samo trenutne cijene: stare (sidrene) cijene i postotci popusta namjerno nisu prepisani.
 * Nakon valid_to katalog se ne nudi. Letak nema poveznice na proizvode, pa kartica vodi na stranicu letka.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_BIPA_FILE = __DIR__ . '/data/bipa-katalog.json';
const ADVENT_BORKO_BIPA_PREFIX = 'bipa-';

if (!function_exists('advent_borko_bipa_catalog')) {
    /** @return array{url:string, valid_to:string, products:array<string,array>} prazni proizvodi kad je letak istekao */
    function advent_borko_bipa_catalog(): array
    {
        static $catalog = null;
        if ($catalog !== null) {
            return $catalog;
        }
        $empty = ['url' => '', 'valid_to' => '', 'products' => []];
        $data = is_readable(ADVENT_BORKO_BIPA_FILE) ? json_decode((string) file_get_contents(ADVENT_BORKO_BIPA_FILE), true) : null;
        if (!is_array($data) || !is_array($data['products'] ?? null) || !is_string($data['url'] ?? null)) {
            error_log('[advent-borko] BIPA katalog nije čitljiv: ' . ADVENT_BORKO_BIPA_FILE);
            return $catalog = $empty;
        }
        $valid_to = (string) ($data['valid_to'] ?? '');
        if ($valid_to !== '' && current_time('Y-m-d') > $valid_to) {
            return $catalog = $empty;
        }

        $products = [];
        foreach ($data['products'] as $row) {
            if (!is_array($row) || !is_string($row['id'] ?? null) || !is_string($row['name'] ?? null)) {
                continue;
            }
            $brand = trim((string) ($row['brand'] ?? ''));
            $name = trim($row['name']);
            // Akcije ("Do -30% na odabrane ... mirise") već sadrže marku u nazivu.
            $title = $brand !== '' && stripos($name, $brand) === false ? $brand . ' ' . $name : $name;
            $price = is_numeric($row['price'] ?? null) ? (float) $row['price'] : null;
            $products[$row['id']] = [
                'id'         => $row['id'],
                'title'      => $title,
                'type'       => trim((string) ($row['type'] ?? '')),
                'category'   => (string) ($row['category'] ?? ''),
                'price'      => $price,
                'offer'      => trim((string) ($row['offer'] ?? '')),
                'card_offer' => trim((string) ($row['card_offer'] ?? '')),
                'note'       => trim((string) ($row['note'] ?? '')),
            ];
        }
        return $catalog = ['url' => $data['url'], 'valid_to' => $valid_to, 'products' => $products];
    }
}

if (!function_exists('advent_borko_bipa_search')) {
    /** @return list<array> proizvodi za model (id, naziv, vrsta, kategorija, cijena/ponuda, napomena) */
    function advent_borko_bipa_search(string $query): array
    {
        $catalog = advent_borko_bipa_catalog();
        $products = array_map(static fn(array $p): array => $p + [
            'search' => implode(' ', [$p['title'], $p['type'], $p['category'], $p['note']]),
        ], array_values($catalog['products']));
        // Uz jednak broj pogodaka konkretan proizvod s cijenom ide ispred opće akcije ("do -30% na ...").
        usort($products, static fn(array $a, array $b): int => ($a['price'] === null) <=> ($b['price'] === null));

        return array_map(static fn(array $p): array => array_filter([
            'id'         => $p['id'],
            'trgovina'   => 'BIPA',
            'naziv'      => $p['title'],
            'vrsta'      => $p['type'],
            'kategorija' => $p['category'],
            'cijena'     => advent_borko_price_label($p['price']),
            'ponuda'     => $p['offer'],
            'uz_bipacard' => $p['card_offer'],
            'napomena'   => $p['note'],
            'vrijedi_do' => $catalog['valid_to'],
        ], static fn($value): bool => $value !== ''), advent_borko_rank_products($products, $query, ADVENT_BORKO_PRODUCT_LIMIT));
    }
}

if (!function_exists('advent_borko_bipa_card')) {
    function advent_borko_bipa_card(string $id): ?array
    {
        $catalog = advent_borko_bipa_catalog();
        $product = $catalog['products'][$id] ?? null;
        if ($product === null) {
            return null;
        }
        return [
            'id'    => $id,
            'shop'  => 'BIPA',
            'title' => $product['title'],
            'price' => advent_borko_price_label($product['price']) ?: $product['offer'],
            'image' => '',
            'url'   => advent_borko_product_url($catalog['url']),
        ];
    }
}
