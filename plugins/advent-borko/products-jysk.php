<?php
/**
 * Borko - JYSK: popis proizvoda iz javnog sitemapa (jysk.hr/sitemap.xml), samo kategorije koje imaju smisla
 * za advent i blagdanske poklone. Naziv i kategorija čitaju se iz URL-a; naziv, cijena i slika sa stranice
 * proizvoda (JSON-LD Product) dohvaćaju se tek za najbolje pogotke pretrage, paralelno, i pamte se dan.
 *
 * Popis se osvježava jednom dnevno, u zahtjevu koji ga prvi zatraži (bez WP-Crona, kao i Story pretraga);
 * dok traje osvježavanje ili ako ne uspije, koristi se postojeći popis.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_JYSK_PREFIX = 'jysk-';
const ADVENT_BORKO_JYSK_SITEMAP = 'https://jysk.hr/sitemap.xml';
const ADVENT_BORKO_JYSK_HOST = 'jysk.hr';
const ADVENT_BORKO_JYSK_OPTION = 'advent_borko_jysk_index';
const ADVENT_BORKO_JYSK_LOCK = 'advent_borko_jysk_lock';
const ADVENT_BORKO_JYSK_INDEX_TTL = DAY_IN_SECONDS;
const ADVENT_BORKO_JYSK_TIMEOUT = 6;             // sitemap (3 datoteke, ~2,8 MB) i stranice proizvoda
const ADVENT_BORKO_JYSK_MAX_BYTES = 4194304;
const ADVENT_BORKO_JYSK_DETAILS = 3;             // za toliko najboljih pogodaka dohvaćamo cijenu i sliku
const ADVENT_BORKO_JYSK_DETAIL_TTL = DAY_IN_SECONDS;
// Kategorije (početak putanje) koje Borko smije nuditi: blagdani, tekstil i ugođaj doma. Bez namještaja i vrta.
const ADVENT_BORKO_JYSK_PATHS = [
    '/bozic/', '/kucanstvo/deke/', '/kucanstvo/dekoracija/', '/kucanstvo/tekstili-za-stol/', '/kucanstvo/kuhinja/',
    '/kucanstvo/kuhinjske-krpe/', '/kucanstvo/ukrasni-jastuci-i-ukrasne-jastucnice/', '/kucanstvo/rasvjeta/',
    '/spavaca-soba/prekrivaci/', '/spavaca-soba/posteljine/', '/spavaca-soba/popluni/', '/spavaca-soba/jastuci/',
    '/spavaca-soba/jastucnice/', '/kupaonica/kucni-ogrtaci/', '/kupaonica/papuce/', '/kupaonica/rucnici/',
];

if (!function_exists('advent_borko_jysk_get_many')) {
    /**
     * Paralelni GET (isti pristup kao Story pretraga). Neuspjeli zahtjevi se izostavljaju.
     *
     * @param array<string,string> $urls ključ => URL
     * @return array<string,string> ključ => tijelo odgovora (samo HTTP 200)
     */
    function advent_borko_jysk_get_many(array $urls): array
    {
        if (!$urls) {
            return [];
        }
        $requests = array_map(static fn(string $url): array => ['url' => $url, 'type' => \WpOrg\Requests\Requests::GET], $urls);
        try {
            $responses = \WpOrg\Requests\Requests::request_multiple($requests, [
                'timeout'   => ADVENT_BORKO_JYSK_TIMEOUT,
                'useragent' => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
                'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
                'redirects' => 3,
                'max_bytes' => ADVENT_BORKO_JYSK_MAX_BYTES,
            ]);
        } catch (\Throwable $e) {
            error_log('[advent-borko] JYSK dohvat nije uspio: ' . $e->getMessage());
            return [];
        }
        $bodies = [];
        foreach ($responses as $key => $response) {
            if ($response instanceof \WpOrg\Requests\Response && $response->status_code === 200) {
                $bodies[$key] = (string) $response->body;
            } else {
                $reason = $response instanceof \Exception ? $response->getMessage() : 'HTTP ' . ($response->status_code ?? '?');
                error_log('[advent-borko] JYSK ' . $urls[$key] . ': ' . $reason);
            }
        }
        return $bodies;
    }
}

if (!function_exists('advent_borko_jysk_locs')) {
    /** @return list<string> sadržaj svih <loc> elemenata */
    function advent_borko_jysk_locs(string $xml): array
    {
        preg_match_all('#<loc>\s*([^<\s]+)\s*</loc>#i', $xml, $matches);
        return array_map(static fn(string $loc): string => html_entity_decode($loc, ENT_QUOTES | ENT_XML1, 'UTF-8'), $matches[1]);
    }
}

if (!function_exists('advent_borko_jysk_words')) {
    function advent_borko_jysk_words(string $slug): string
    {
        return trim(str_replace('-', ' ', $slug));
    }
}

if (!function_exists('advent_borko_jysk_build_index')) {
    /** @return list<array{path:string, name:string, category:string}>|null null kad sitemap nije dohvaćen */
    function advent_borko_jysk_build_index(): ?array
    {
        $index = advent_borko_jysk_get_many(['index' => ADVENT_BORKO_JYSK_SITEMAP]);
        $pages = array_values(array_filter(
            advent_borko_jysk_locs($index['index'] ?? ''),
            static fn(string $url): bool => strtolower((string) parse_url($url, PHP_URL_HOST)) === ADVENT_BORKO_JYSK_HOST
        ));
        if (!$pages) {
            return null;
        }
        $bodies = advent_borko_jysk_get_many(array_combine(array_map('strval', array_keys($pages)), $pages));
        if (count($bodies) !== count($pages)) {
            return null; // djelomičan popis ne sprema se, ostaje stari
        }

        $paths = [];
        foreach ($bodies as $xml) {
            foreach (advent_borko_jysk_locs($xml) as $url) {
                if (strtolower((string) parse_url($url, PHP_URL_HOST)) === ADVENT_BORKO_JYSK_HOST) {
                    $paths[rtrim((string) parse_url($url, PHP_URL_PATH), '/')] = true;
                }
            }
        }

        // Stranica kategorije je putanja ispod koje postoje druge stranice (/kucanstvo/deke/deke).
        $parents = [];
        foreach (array_keys($paths) as $path) {
            $parents[(string) substr($path, 0, (int) strrpos($path, '/'))] = true;
        }

        $products = [];
        foreach (array_keys($paths) as $path) {
            $allowed = array_filter(ADVENT_BORKO_JYSK_PATHS, static fn(string $prefix): bool => str_starts_with($path . '/', $prefix));
            $segments = explode('/', trim($path, '/'));
            if (!$allowed || count($segments) < 3 || isset($parents[$path])) {
                continue;
            }
            $slug = array_pop($segments);
            $products[] = [
                'path'     => $path,
                'name'     => ucfirst(advent_borko_jysk_words($slug)),
                'category' => advent_borko_jysk_words(implode(' ', array_slice($segments, 1))),
            ];
        }
        return $products;
    }
}

if (!function_exists('advent_borko_jysk_index')) {
    /** @return list<array{path:string, name:string, category:string}> */
    function advent_borko_jysk_index(): array
    {
        $stored = get_option(ADVENT_BORKO_JYSK_OPTION);
        $products = is_array($stored) && is_array($stored['products'] ?? null) ? $stored['products'] : [];
        $is_fresh = is_array($stored) && (int) ($stored['built'] ?? 0) > time() - ADVENT_BORKO_JYSK_INDEX_TTL;
        if ($is_fresh || get_transient(ADVENT_BORKO_JYSK_LOCK)) {
            return $products;
        }

        set_transient(ADVENT_BORKO_JYSK_LOCK, 1, 10 * MINUTE_IN_SECONDS); // i neuspjeh čeka 10 min do novog pokušaja
        $built = advent_borko_jysk_build_index();
        if ($built === null || $built === []) {
            error_log('[advent-borko] JYSK popis proizvoda nije osvježen; koristi se stari (' . count($products) . ' proizvoda).');
            return $products;
        }
        update_option(ADVENT_BORKO_JYSK_OPTION, ['built' => time(), 'products' => $built], false);
        delete_transient(ADVENT_BORKO_JYSK_LOCK);
        return $built;
    }
}

if (!function_exists('advent_borko_jysk_id')) {
    function advent_borko_jysk_id(string $path): string
    {
        return ADVENT_BORKO_JYSK_PREFIX . substr(md5($path), 0, 12);
    }
}

if (!function_exists('advent_borko_jysk_product_nodes')) {
    /** Product čvorovi iz JSON-LD-a; proizvodi s varijantama (boja, veličina) su ProductGroup s hasVariant. */
    function advent_borko_jysk_product_nodes(string $html): array
    {
        if (!preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $matches)) {
            return [];
        }
        $products = [];
        foreach ($matches[1] as $json) {
            $data = json_decode(trim($json), true);
            $nodes = is_array($data) && isset($data['@graph']) && is_array($data['@graph']) ? $data['@graph'] : [$data];
            foreach ($nodes as $node) {
                $type = is_array($node) ? ($node['@type'] ?? '') : '';
                if ($type === 'Product') {
                    $products[] = $node;
                } elseif ($type === 'ProductGroup' && is_array($node['hasVariant'] ?? null)) {
                    array_push($products, ...array_filter($node['hasVariant'], 'is_array'));
                }
            }
        }
        return $products;
    }
}

if (!function_exists('advent_borko_jysk_parse_product')) {
    /** Naziv, cijena i slika proizvoda sa stranice (varijanta čiji je URL ta stranica, inače prva). */
    function advent_borko_jysk_parse_product(string $html, string $url): array
    {
        $nodes = advent_borko_jysk_product_nodes($html);
        $node = null;
        foreach ($nodes as $candidate) {
            $offer_url = is_array($candidate['offers'] ?? null) ? (string) ($candidate['offers']['url'] ?? '') : '';
            if (rtrim($offer_url, '/') === rtrim($url, '/')) {
                $node = $candidate;
                break;
            }
        }
        $node ??= $nodes[0] ?? null;
        if ($node === null) {
            return ['title' => '', 'price' => null, 'image' => ''];
        }
        $image = is_array($node['image'] ?? null) ? ($node['image'][0] ?? '') : ($node['image'] ?? '');
        $price = is_array($node['offers'] ?? null) ? ($node['offers']['price'] ?? null) : null;
        return [
            'title' => is_string($node['name'] ?? null) ? trim($node['name']) : '',
            'price' => is_numeric($price) ? (float) $price : null,
            'image' => is_string($image) && preg_match('#^https://#i', $image) ? $image : '',
        ];
    }
}

if (!function_exists('advent_borko_jysk_details')) {
    /**
     * Naziv, cijena i slika za zadane proizvode, paralelno sa stranica proizvoda (cache dan, neuspjeh sat).
     *
     * @param list<array{path:string, name:string, category:string}> $products
     * @return array<string,array{title:string, price:?float, image:string}> id => detalji
     */
    function advent_borko_jysk_details(array $products): array
    {
        $details = [];
        $missing = [];
        foreach ($products as $product) {
            $id = advent_borko_jysk_id($product['path']);
            $cached = get_transient('advent_borko_jysk_' . $id);
            if (is_array($cached)) {
                $details[$id] = $cached;
            } else {
                $missing[$id] = 'https://' . ADVENT_BORKO_JYSK_HOST . $product['path'];
            }
        }
        $bodies = advent_borko_jysk_get_many($missing);
        foreach (array_keys($missing) as $id) {
            $parsed = advent_borko_jysk_parse_product($bodies[$id] ?? '', $missing[$id]);
            $details[$id] = $parsed;
            set_transient('advent_borko_jysk_' . $id, $parsed, $parsed['title'] === '' ? HOUR_IN_SECONDS : ADVENT_BORKO_JYSK_DETAIL_TTL);
        }
        return $details;
    }
}

if (!function_exists('advent_borko_jysk_search')) {
    /** @return list<array> proizvodi za model; prvih ADVENT_BORKO_JYSK_DETAILS s cijenom (kad je dohvaćena) */
    function advent_borko_jysk_search(string $query): array
    {
        $products = array_map(static fn(array $p): array => $p + ['search' => $p['name'] . ' ' . $p['category']], advent_borko_jysk_index());
        $ranked = advent_borko_rank_products($products, $query, ADVENT_BORKO_PRODUCT_LIMIT);
        $details = advent_borko_jysk_details(array_slice($ranked, 0, ADVENT_BORKO_JYSK_DETAILS));

        return array_map(static function (array $product) use ($details): array {
            $id = advent_borko_jysk_id($product['path']);
            $detail = $details[$id] ?? null;
            return array_filter([
                'id'         => $id,
                'trgovina'   => 'JYSK',
                'naziv'      => ($detail['title'] ?? '') !== '' ? $detail['title'] : $product['name'],
                'kategorija' => $product['category'],
                'cijena'     => advent_borko_price_label($detail['price'] ?? null),
            ], static fn($value): bool => $value !== '');
        }, $ranked);
    }
}

if (!function_exists('advent_borko_jysk_card')) {
    function advent_borko_jysk_card(string $id): ?array
    {
        foreach (advent_borko_jysk_index() as $product) {
            if (advent_borko_jysk_id($product['path']) !== $id) {
                continue;
            }
            $detail = advent_borko_jysk_details([$product])[$id] ?? ['title' => '', 'price' => null, 'image' => ''];
            return [
                'id'    => $id,
                'shop'  => 'JYSK',
                'title' => $detail['title'] !== '' ? $detail['title'] : $product['name'],
                'price' => advent_borko_price_label($detail['price']),
                'image' => $detail['image'],
                'url'   => advent_borko_product_url('https://' . ADVENT_BORKO_JYSK_HOST . $product['path']),
            ];
        }
        return null;
    }
}
