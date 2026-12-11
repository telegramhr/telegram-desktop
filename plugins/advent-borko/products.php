<?php
/**
 * Borko - preporuke proizvoda partnera (nenametljivi trgovac).
 *
 * Tri izvora: BIPA (katalog iz božićnog letka, products-bipa.php), JYSK (popis iz sitemapa, products-jysk.php)
 * i Answear (Anthropicova web pretraga ograničena na answear.hr, alat web_search). Model preporuči najviše
 * dva proizvoda (po mogućnosti iz dvije trgovine); server ih razrješava na kartice samo ako ih je u ovom razgovoru stvarno dobio od alata,
 * pa model ne može izmisliti proizvod ni poveznicu.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/products-bipa.php';
require_once __DIR__ . '/products-jysk.php';

const ADVENT_BORKO_PRODUCT_TOOL = 'pretrazi_proizvode';
const ADVENT_BORKO_PRODUCT_LIMIT = 5;             // proizvoda po pretrazi koje model vidi
const ADVENT_BORKO_WEB_SEARCH_TOOL = 'web_search';
const ADVENT_BORKO_ANSWEAR_HOST = 'answear.hr';
const ADVENT_BORKO_PRODUCT_UTM = [
    'utm_source'   => 'telegram.hr',
    'utm_medium'   => 'borko',
    'utm_campaign' => 'advent-2026',
];

if (!function_exists('advent_borko_product_url')) {
    /** Poveznica na proizvod s UTM parametrima kampanje (partner vidi promet iz Borka). */
    function advent_borko_product_url(string $url): string
    {
        return (string) add_query_arg(array_map('rawurlencode', ADVENT_BORKO_PRODUCT_UTM), $url);
    }
}

if (!function_exists('advent_borko_price_label')) {
    function advent_borko_price_label(?float $price): string
    {
        return $price !== null && $price > 0 ? number_format($price, 2, ',', '.') . ' €' : '';
    }
}

if (!function_exists('advent_borko_match_score')) {
    /** Koliko korijena upita (advent_borko_search_stems) se pojavljuje kao početak riječi u tekstu. */
    function advent_borko_match_score(array $stems, string $text): int
    {
        $normalized = advent_borko_story_normalize($text);
        $score = 0;
        foreach ($stems as $stem) {
            if (str_contains($normalized, ' ' . $stem)) {
                $score++;
            }
        }
        return $score;
    }
}

if (!function_exists('advent_borko_rank_products')) {
    /**
     * @param list<array> $products proizvodi s ključem 'search' (tekst za pretragu)
     * @return list<array> do $limit proizvoda s barem jednim pogotkom, najbolji prvi
     */
    function advent_borko_rank_products(array $products, string $query, int $limit): array
    {
        $stems = advent_borko_search_stems(mb_substr(trim(wp_strip_all_tags($query)), 0, 80));
        if (!$stems) {
            return [];
        }
        $scored = [];
        foreach ($products as $i => $product) {
            $score = advent_borko_match_score($stems, $product['search']);
            if ($score > 0) {
                $scored[] = ['score' => $score, 'i' => $i, 'product' => $product];
            }
        }
        // Stabilno: isti broj pogodaka zadržava redoslijed izvora.
        usort($scored, static fn(array $a, array $b): int => [$b['score'], $a['i']] <=> [$a['score'], $b['i']]);
        return array_column(array_slice($scored, 0, $limit), 'product');
    }
}

if (!function_exists('advent_borko_product_tool')) {
    function advent_borko_product_tool(): array
    {
        return [
            'name'        => ADVENT_BORKO_PRODUCT_TOOL,
            'description' => 'Pretražuje ponudu partnera: "bipa" (parfemi, kozmetika, njega, šminka, poklon setovi, '
                . 'sitni pokloni; cijene iz božićnog letka) ili "jysk" (dom: deke, jastuci, posteljina, ručnici, '
                . 'kućni ogrtači, papuče, svijeće, božićni ukrasi, lampice, umjetni bor, stolnjaci, kuhinja). Vraća '
                . 'proizvode s id-em, nazivom i cijenom kad je poznata. Upit piši kratko, ključnim riječima na hrvatskom '
                . '(npr. "parfem", "flis deka", "božićne lampice").',
            'inputSchema' => [
                'type'                 => 'object',
                'properties'           => [
                    'upit'      => ['type' => 'string', 'description' => '1-4 ključne riječi na hrvatskom'],
                    'trgovina'  => ['type' => 'string', 'enum' => ['bipa', 'jysk']],
                ],
                'required'             => ['upit', 'trgovina'],
                'additionalProperties' => false,
            ],
            'strict'      => true,
        ];
    }
}

if (!function_exists('advent_borko_web_search_tool')) {
    /** Anthropicova web pretraga, samo answear.hr (Answear blokira zahtjeve s našeg servera). */
    function advent_borko_web_search_tool(): \Anthropic\Messages\WebSearchTool20250305
    {
        // SDK klasa, ne polje: za server alate SDK ne prevodi camelCase ključeve (allowedDomains) u snake_case.
        return \Anthropic\Messages\WebSearchTool20250305::with(allowedDomains: [ADVENT_BORKO_ANSWEAR_HOST], maxUses: 1);
    }
}

if (!function_exists('advent_borko_product_tool_result')) {
    /** Rezultat alata pretrazi_proizvode kao JSON za model. */
    function advent_borko_product_tool_result(array $input): string
    {
        $query = (string) ($input['upit'] ?? '');
        $shop = (string) ($input['trgovina'] ?? '');
        $products = match ($shop) {
            'bipa'  => advent_borko_bipa_search($query),
            'jysk'  => advent_borko_jysk_search($query),
            default => [],
        };
        return (string) wp_json_encode(['proizvodi' => $products], JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('advent_borko_answear_results')) {
    /**
     * Rezultati web pretrage iz odgovora modela: URL => naslov, samo stranice s answear.hr.
     * Model smije preporučiti samo URL koji je ovdje (claude.php ih skuplja kroz sve krugove razgovora).
     *
     * @return array<string,string>
     */
    function advent_borko_answear_results(array $content): array
    {
        $results = [];
        foreach ($content as $block) {
            if (($block->type ?? '') !== 'web_search_tool_result' || !is_array($block->content ?? null)) {
                continue; // greška pretrage (WebSearchToolResultError) nema rezultate
            }
            foreach ($block->content as $result) {
                $result = is_array($result) ? (object) $result : $result;
                $url = is_string($result->url ?? null) ? $result->url : '';
                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                if ($host === ADVENT_BORKO_ANSWEAR_HOST || str_ends_with($host, '.' . ADVENT_BORKO_ANSWEAR_HOST)) {
                    $title = trim((string) preg_replace('/\s*[|\-–]\s*Answear(\.hr)?\s*$/iu', '', (string) ($result->title ?? '')));
                    $results[$url] = $title;
                }
            }
        }
        return $results;
    }
}

if (!function_exists('advent_borko_resolve_product')) {
    /**
     * Id ili URL proizvoda iz odgovora modela => kartica za chat, ili null (prazno, nepoznato, istekla ponuda).
     *
     * @param array<string,string> $answear URL => naslov iz web pretrage ovog razgovora
     * @return array{id:string, shop:string, title:string, price:string, image:string, url:string}|null
     */
    function advent_borko_resolve_product(string $ref, array $answear): ?array
    {
        $ref = trim($ref);
        if ($ref === '') {
            return null;
        }
        if (str_starts_with($ref, ADVENT_BORKO_BIPA_PREFIX)) {
            return advent_borko_bipa_card($ref);
        }
        if (str_starts_with($ref, ADVENT_BORKO_JYSK_PREFIX)) {
            return advent_borko_jysk_card($ref);
        }
        if (isset($answear[$ref]) && $answear[$ref] !== '') {
            return [
                'id'    => 'answear-' . substr(md5($ref), 0, 10),
                'shop'  => 'Answear',
                'title' => $answear[$ref],
                'price' => '',
                'image' => '',
                'url'   => advent_borko_product_url($ref),
            ];
        }
        return null;
    }
}
