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
const ADVENT_BORKO_PRODUCT_LIMIT = 8;             // proizvoda po pretrazi koje model vidi
const ADVENT_BORKO_WEB_SEARCH_TOOL = 'web_search';
const ADVENT_BORKO_ANSWEAR_HOST = 'answear.hr';
// Vrste zimske odjeće za Answear: svako pitanje dobije jednu nasumično, da web pretraga ne vraća uvijek isti šal.
const ADVENT_BORKO_ANSWEAR_WINTER = ['topli šal', 'zimska kapa', 'rukavice', 'pleteni džemper', 'zimska jakna', 'zimske čizme', 'termo čarape', 'pleteni set kapa i šal'];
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
     * Jednako dobri pogoci dolaze svaki put drugim redom, da Borko ne nudi uvijek iste proizvode.
     *
     * @param list<array> $products proizvodi s ključem 'search' (tekst za pretragu) i po želji 'priority' (veći prvi)
     * @return list<array> do $limit proizvoda s barem jednim pogotkom, najbolji prvi
     */
    function advent_borko_rank_products(array $products, string $query, int $limit): array
    {
        $stems = advent_borko_search_stems(mb_substr(trim(wp_strip_all_tags($query)), 0, 80));
        if (!$stems) {
            return [];
        }
        $scored = [];
        foreach ($products as $product) {
            $score = advent_borko_match_score($stems, $product['search']);
            if ($score > 0) {
                $scored[] = ['score' => $score, 'priority' => (int) ($product['priority'] ?? 0), 'product' => $product];
            }
        }
        shuffle($scored); // usort je stabilan, pa izjednačeni ostaju u nasumičnom redu
        usort($scored, static fn(array $a, array $b): int => [$b['score'], $b['priority']] <=> [$a['score'], $a['priority']]);
        return array_column(array_slice($scored, 0, $limit), 'product');
    }
}

if (!function_exists('advent_borko_product_tool')) {
    function advent_borko_product_tool(): array
    {
        return [
            'name'        => ADVENT_BORKO_PRODUCT_TOOL,
            'description' => 'Pretražuje ponudu partnera: "bipa" (božićni letak; kategorije: parfemi, poklon setovi '
                . '(uglavnom parfemski), njega lica, njega tijela, šminka, kosa, muška njega, dječje) ili "jysk" (dom: deke, jastuci, posteljina, ručnici, '
                . 'kućni ogrtači, papuče, svijeće, božićni ukrasi, lampice, umjetni bor, stolnjaci, kuhinja). Vraća '
                . 'proizvode s id-em, nazivom i cijenom kad je poznata. Upit piši kratko, ključnim riječima na hrvatskom, '
                . 'kao vrstu proizvoda (npr. "krema za tijelo", "njega lica", "flis deka", "božićne lampice"), ne kao "poklon". '
                . 'Za širi izbor pozovi alat više puta odjednom s različitim upitima.',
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

if (!function_exists('advent_borko_seen_products')) {
    /**
     * Proizvodi koje su alati u ovom zahtjevu vratili modelu: id ili URL => naziv. Služi kao mreža kad model
     * proizvod spomene u tekstu, a zaboravi ga upisati u polje proizvodi (advent_borko_products_for_reply).
     *
     * @param array<string,string> $add
     * @return array<string,string>
     */
    function advent_borko_seen_products(array $add = []): array
    {
        static $seen = [];
        $seen = array_merge($seen, $add);
        return $seen;
    }
}

if (!function_exists('advent_borko_product_mentioned')) {
    /**
     * Spominje li tekst proizvod: barem 60 % riječi naziva (od 4+ slova, bez brojeva/dimenzija) i obavezno
     * najdulja, koja je obično ime modela ili marke (KRATTFIOL, Lancome), da "flis deka" ne pogodi svaku deku.
     */
    function advent_borko_product_mentioned(string $title, string $text): bool
    {
        $words = array_filter(
            explode(' ', trim(advent_borko_story_normalize($title))),
            static fn(string $word): bool => strlen($word) >= 4 && !preg_match('/\d/', $word)
        );
        if (!$words) {
            return false;
        }
        $haystack = advent_borko_story_normalize($text) . ' ';
        $has = static fn(string $word): bool => str_contains($haystack, ' ' . $word);
        $longest = array_reduce($words, static fn(string $carry, string $word): string => strlen($word) > strlen($carry) ? $word : $carry, '');
        return $has($longest) && count(array_filter($words, $has)) >= (int) ceil(count($words) * 0.6);
    }
}

if (!function_exists('advent_borko_product_model')) {
    /** Najdulja riječ naziva (obično ime modela ili marke): "Flis deka KRATTFIOL 200x220 siva" => "krattfiol". */
    function advent_borko_product_model(string $title): string
    {
        $words = array_filter(explode(' ', trim(advent_borko_story_normalize($title))), static fn(string $w): bool => !preg_match('/\d/', $w));
        return (string) array_reduce($words, static fn(string $carry, string $w): string => strlen($w) > strlen($carry) ? $w : $carry, '');
    }
}

if (!function_exists('advent_borko_add_card')) {
    /** Dodaje karticu ako već nije tu isti proizvod ni isti model u drugoj boji ili veličini. */
    function advent_borko_add_card(array $cards, array $card): array
    {
        $model = advent_borko_product_model($card['title']);
        foreach ($cards as $existing) {
            if ($existing['id'] === $card['id'] || ($model !== '' && advent_borko_product_model($existing['title']) === $model)) {
                return $cards;
            }
        }
        $cards[$card['id']] = $card;
        return $cards;
    }
}

if (!function_exists('advent_borko_products_for_reply')) {
    /**
     * Kartice proizvoda za odgovor: prvo oni iz polja proizvodi, zatim proizvodi iz alata koje model spominje
     * u tekstu, a nije ih upisao (inače bi posjetitelj vidio proizvod bez poveznice).
     *
     * @param list<string> $refs
     * @param array<string,string> $answear
     * @return list<array>
     */
    function advent_borko_products_for_reply(array $refs, string $reply, array $answear, int $limit): array
    {
        $cards = [];
        foreach ($refs as $ref) {
            $card = advent_borko_resolve_product($ref, $answear);
            if ($card === null) {
                error_log('[advent-borko] Model je preporučio nepoznat proizvod: ' . mb_substr($ref, 0, 200));
                continue;
            }
            $cards = advent_borko_add_card($cards, $card); // po id-u: sve BIPA kartice dijele isti URL (stranica letka)
        }
        $seen = advent_borko_seen_products() + $answear;
        foreach ($seen as $ref => $title) {
            if (count($cards) >= $limit) {
                break;
            }
            if (!in_array($ref, $refs, true) && advent_borko_product_mentioned($title, $reply)) {
                $card = advent_borko_resolve_product((string) $ref, $answear);
                if ($card !== null && !isset($cards[$card['id']])) {
                    error_log('[advent-borko] Proizvod iz teksta dodan bez polja proizvodi: ' . $ref);
                    $cards = advent_borko_add_card($cards, $card);
                }
            }
        }
        return array_slice(array_values($cards), 0, $limit);
    }
}

if (!function_exists('advent_borko_variety_hint')) {
    /** Kratka uputa za ovaj zahtjev (izvan cacheiranog system prompta): koju vrstu odjeće tražiti na Answearu. */
    function advent_borko_variety_hint(): string
    {
        $pick = ADVENT_BORKO_ANSWEAR_WINTER[array_rand(ADVENT_BORKO_ANSWEAR_WINTER)];
        return 'Za ovaj odgovor: kad za hladno vrijeme predlažeš odjeću s Answeara, a posjetitelj nije tražio nešto određeno, '
            . 'u web_search potraži "' . $pick . '" i izaberi jedan od rezultata, ne nužno prvi.';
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
        advent_borko_seen_products(array_column($products, 'naziv', 'id'));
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
