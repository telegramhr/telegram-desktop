<?php
/**
 * Borko - pretraga Storyja preko njihove pretrage (isti JSON koji koristi story.hr/search/1/1?q=...).
 *
 * Pokriva sve Story članke, i Promo koji nisu u sitemapovima. Story traži cijelu frazu, a kad je fraza ne
 * pogodi vraća HTTP 500 umjesto praznog rezultata; zato se paralelno traži cijeli upit i svaka riječ zasebno, a
 * pogoci se rangiraju po tome koliko korijena riječi upita imaju u naslovu i opisu. Bez indeksa i bez crona.
 * Pronađeni članci pamte se po id-u (ADVENT_BORKO_STORY_DOC_TTL), da chat može prikazati kartice za id-eve
 * koje model vrati (claude.php, advent_borko_resolve).
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_STORY_SEARCH_URL = 'https://story.hr/headless/search/1/1?element=SiteSearch&q=%s';
const ADVENT_BORKO_STORY_PREFIX = 'st-';
const ADVENT_BORKO_STORY_FETCH_LIMIT = 4;      // koliko najboljih pogodaka ide modelu (s tekstom članka)
const ADVENT_BORKO_STORY_MAX_WORDS = 4;        // riječi upita koje se traže zasebno (paralelno)
const ADVENT_BORKO_STORY_TIMEOUT = 6;
const ADVENT_BORKO_STORY_TEXT_TIMEOUT = 4;     // dohvat teksta članaka (paralelno, headless JSON)
const ADVENT_BORKO_STORY_TEXT_MAX_BYTES = 2097152; // headless JSON članka je ~150-300 KB
const ADVENT_BORKO_STORY_SEARCH_TTL = HOUR_IN_SECONDS;
const ADVENT_BORKO_STORY_DOC_TTL = DAY_IN_SECONDS;
const ADVENT_BORKO_STORY_STEM = 4;             // najkraći prefiks riječi za hrvatske padeže (medenjaci/medenjake)
const ADVENT_BORKO_STOPWORDS = ['koji', 'koja', 'koje', 'kako', 'gdje', 'kada', 'zasto', 'imas', 'imate', 'neki', 'neko', 'nesto', 'mozes', 'treba', 'trebam', 'sto', 'ili', 'ali', 'clanak', 'clanke', 'story', 'telegram', 'super1'];

if (!function_exists('advent_borko_search_words')) {
    /** @return list<string> riječi upita bez kratkih riječi i stop-riječi, u izvornom obliku (s dijakritikom) */
    function advent_borko_search_words(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique(array_filter($words, static function (string $word): bool {
            $plain = strtolower(remove_accents($word));
            return strlen($plain) >= 3 && !in_array($plain, ADVENT_BORKO_STOPWORDS, true);
        })));
    }
}

if (!function_exists('advent_borko_search_stems')) {
    /** Upit => prefiksi riječi bez dijakritike (zajedničko za Telegram i Story pretragu). */
    function advent_borko_search_stems(string $query): array
    {
        $stems = [];
        foreach (advent_borko_search_words($query) as $word) {
            // Odbaci padežni nastavak (medenjaci → medenja, zagreb → zagre, djeca → djec), ali zadrži barem
            // ADVENT_BORKO_STORY_STEM slova. Kraće riječi gube samo jedno slovo, da "kolaci" ne postane "kola" (Kolar).
            $word = strtolower(remove_accents($word));
            $length = strlen($word);
            $cut = $length >= 7 ? 2 : ($length >= 5 ? 1 : 0);
            $stems[] = substr($word, 0, max(min(ADVENT_BORKO_STORY_STEM, $length), $length - $cut));
        }
        return array_values(array_unique($stems));
    }
}

if (!function_exists('advent_borko_story_normalize')) {
    /** Tekst u oblik sluga (mala slova, bez dijakritike), s vodećim razmakom za traženje prefiksa riječi. */
    function advent_borko_story_normalize(string $text): string
    {
        $text = strtolower(remove_accents(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }
}

if (!function_exists('advent_borko_story_doc_item')) {
    /** Dokument iz Story pretrage u obliku članka za chat, ili null (nije članak, stariji od granice, bez URL-a). */
    function advent_borko_story_doc_item(array $doc): ?array
    {
        // Vanjski JSON: svako polje može nedostajati ili biti krivog tipa, pa se ništa ne čita bez provjere.
        $str = static fn($value): string => is_scalar($value) ? (string) $value : '';
        $doc_id = (int) $str($doc['DocumentId'] ?? '');
        $url = $str($doc['WebUrl'] ?? '');
        $title = html_entity_decode($str($doc['Title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $date = substr($str($doc['PublishedDate'] ?? ''), 0, 10);
        if ($doc_id <= 0 || $url === '' || $title === '' || !tg_advent_borko_host_allowed($url)
            || $str($doc['DocumentTypeAlias'] ?? '') === 'BrandTicker' || $date === '' || $date < ADVENT_BORKO_SEARCH_SINCE) {
            return null;
        }
        $image = is_array($doc['PosterPhoto'] ?? null) ? $str($doc['PosterPhoto']['ImageUrl'] ?? '') : '';
        return [
            'id'       => ADVENT_BORKO_STORY_PREFIX . $doc_id,
            'title'    => $title,
            'portal'   => 'Story',
            'category' => '',
            'excerpt'  => advent_borko_clean_text($str($doc['ShortDescription'] ?? ''), 280),
            'image'    => preg_match('#^https://#i', $image) ? $image : '',
            'url'      => $url,
            'date'     => $date,
        ];
    }
}

if (!function_exists('advent_borko_story_headless_url')) {
    /** Story članak => njegov headless JSON (isti put s prefiksom /headless), ili null ako URL nije Story članak. */
    function advent_borko_story_headless_url(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (!in_array($host, ['story.hr', 'www.story.hr'], true) || !preg_match('#^/[A-Za-z0-9/_-]*/a\d+/[A-Za-z0-9_-]+\.html$#', $path)) {
            return null;
        }
        return 'https://story.hr/headless' . $path;
    }
}

if (!function_exists('advent_borko_story_body')) {
    /**
     * Tekst članka iz headless JSON-a: odlomci (TextEditor) dokumenta s traženim id-em. Stranica sadrži i
     * povezane članke, pa se dokument traži po id-u, a ne uzima prvi.
     */
    function advent_borko_story_body($node, int $doc_id): ?string
    {
        if (!is_array($node)) {
            return null;
        }
        if (is_array($node['DocumentElements'] ?? null) && (int) ($node['DocumentId'] ?? 0) === $doc_id) {
            $parts = is_string($node['Lead'] ?? null) ? [$node['Lead']] : [];
            foreach ($node['DocumentElements'] as $element) {
                if (is_array($element) && ($element['Type'] ?? '') === 'TextEditor' && is_string($element['Text'] ?? null)) {
                    $parts[] = $element['Text'];
                }
            }
            return implode("\n", $parts);
        }
        foreach ($node as $child) {
            if (is_array($child) && ($found = advent_borko_story_body($child, $doc_id)) !== null) {
                return $found;
            }
        }
        return null;
    }
}

if (!function_exists('advent_borko_story_texts')) {
    /**
     * Tekst Story članaka, svi dohvaćeni paralelno iz headless JSON-a (bez parsiranja HTML-a).
     * Cache jedan dan; neuspjeh se pamti sat vremena da neispravan članak ne usporava svako pitanje.
     *
     * @param list<string> $urls
     * @return array<string,string> URL => tekst ('' kad se ne može dohvatiti)
     */
    function advent_borko_story_texts(array $urls): array
    {
        $texts = [];
        $requests = [];
        foreach (array_unique($urls) as $url) {
            $cached = get_transient('advent_borko_story_text_' . md5($url));
            $texts[$url] = is_string($cached) ? $cached : '';
            $headless = is_string($cached) ? null : advent_borko_story_headless_url($url);
            if ($headless !== null) {
                $requests[$url] = ['url' => $headless, 'type' => \WpOrg\Requests\Requests::GET];
            }
        }
        if (!$requests) {
            return $texts;
        }

        try {
            $responses = \WpOrg\Requests\Requests::request_multiple($requests, [
                'timeout'   => ADVENT_BORKO_STORY_TEXT_TIMEOUT,
                'useragent' => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
                'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
                'redirects' => 3,
                'max_bytes' => ADVENT_BORKO_STORY_TEXT_MAX_BYTES,
            ]);
        } catch (\Throwable $e) {
            error_log('[advent-borko] Story tekstovi nisu dohvaćeni: ' . $e->getMessage());
            return $texts; // bez cachea: idući pokušaj može uspjeti
        }

        foreach ($responses as $url => $response) {
            $text = '';
            if ($response instanceof \WpOrg\Requests\Response && $response->status_code === 200) {
                preg_match('#/a(\d+)/#', (string) parse_url($url, PHP_URL_PATH), $m);
                $body = advent_borko_story_body(json_decode((string) $response->body, true), (int) ($m[1] ?? 0));
                // Prijelom reda i kraj odlomka postaju razmak, da se riječi ne slijepe nakon micanja tagova.
                $text = advent_borko_clean_text((string) preg_replace('#<br\s*/?>|</(?:p|h\d|li)>#i', ' ', (string) $body));
            } else {
                $reason = $response instanceof \Exception ? $response->getMessage() : 'HTTP ' . ($response->status_code ?? '?');
                error_log('[advent-borko] Story članak nije dohvaćen (' . $url . '): ' . $reason);
            }
            $texts[$url] = $text;
            set_transient('advent_borko_story_text_' . md5($url), $text, $text === '' ? HOUR_IN_SECONDS : ADVENT_BORKO_STORY_DOC_TTL);
        }
        return $texts;
    }
}

if (!function_exists('advent_borko_story_fetch')) {
    /**
     * Paralelni upiti Story pretrazi.
     *
     * @param list<string> $queries
     * @return array<int,list<array>> indeks upita => pronađeni članci
     */
    function advent_borko_story_fetch(array $queries): array
    {
        $requests = [];
        foreach ($queries as $i => $query) {
            $requests[$i] = ['url' => sprintf(ADVENT_BORKO_STORY_SEARCH_URL, rawurlencode($query)), 'type' => \WpOrg\Requests\Requests::GET];
        }
        $items = array_fill_keys(array_keys($queries), []);
        try {
            $responses = \WpOrg\Requests\Requests::request_multiple($requests, [
                'timeout'   => ADVENT_BORKO_STORY_TIMEOUT,
                'useragent' => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
                'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt', // kao wp_remote_get
                'redirects' => 3,
            ]);
        } catch (\Throwable $e) {
            error_log('[advent-borko] Story pretraga nije uspjela: ' . $e->getMessage());
            return $items;
        }
        foreach ($responses as $i => $response) {
            // HTTP 500 je Storyjev odgovor kad fraza nema pogodaka; to nije greška za log.
            if (!$response instanceof \WpOrg\Requests\Response || !in_array($response->status_code, [200, 500], true)) {
                $reason = $response instanceof \Exception ? $response->getMessage() : 'HTTP ' . ($response->status_code ?? '?');
                error_log('[advent-borko] Story pretraga nije uspjela ("' . $queries[$i] . '"): ' . $reason);
                continue;
            }
            $data = json_decode((string) $response->body, true);
            $documents = is_array($data) ? ($data['Elements'][0]['Documents'] ?? null) : null;
            foreach (is_array($documents) ? $documents : [] as $doc) {
                $item = is_array($doc) ? advent_borko_story_doc_item($doc) : null;
                if ($item) {
                    $items[$i][] = $item;
                }
            }
        }
        return $items;
    }
}

if (!function_exists('advent_borko_search_story')) {
    /** @return list<array> do ADVENT_BORKO_STORY_FETCH_LIMIT članaka s tekstom, najrelevantniji prvi */
    function advent_borko_search_story(string $query): array
    {
        $query = mb_substr(trim(wp_strip_all_tags($query)), 0, 80);
        $words = array_slice(advent_borko_search_words($query), 0, ADVENT_BORKO_STORY_MAX_WORDS);
        $stems = advent_borko_search_stems(implode(' ', $words));
        if (!$words) {
            return [];
        }

        $cache_key = 'advent_borko_story_search_' . md5(ADVENT_BORKO_SEARCH_SINCE . '|' . implode(' ', $words));
        $items = get_transient($cache_key);
        if (!is_array($items)) {
            $queries = count($words) > 1 ? array_merge([implode(' ', $words)], $words) : $words;
            $results = advent_borko_story_fetch($queries);
            $found = [];
            foreach ($results as $list) {
                foreach ($list as $item) {
                    $found[$item['id']] = $item;
                }
            }
            // Pogoci cijele fraze (prvi upit kad ima više riječi) su Storyjev najbolji odgovor i uvijek prolaze.
            $phrase_ids = count($words) > 1 ? array_column($results[0], 'id') : [];
            // Najviše pogođenih korijena u naslovu i opisu, pa noviji članak.
            $scored = [];
            foreach ($found as $id => $item) {
                $text = advent_borko_story_normalize($item['title'] . ' ' . $item['excerpt'] . ' ' . basename((string) parse_url($item['url'], PHP_URL_PATH), '.html'));
                $score = count(array_filter($stems, static fn(string $stem): bool => str_contains($text, ' ' . $stem)));
                $score += in_array($id, $phrase_ids, true) ? count($stems) : 0;
                $scored[$id] = [$score, $item['date'], $item];
            }
            uasort($scored, static fn(array $a, array $b): int => [$b[0], $b[1]] <=> [$a[0], $a[1]]);
            // Kad ima više riječi, članak mora pogoditi barem dvije (inače "advent djeca" vraća bilo što o djeci).
            $min_score = min(2, count($stems));
            $items = array_values(array_map(static fn(array $hit): array => $hit[2], array_filter($scored, static fn(array $hit): bool => $hit[0] >= $min_score)));
            $items = array_slice($items, 0, ADVENT_BORKO_STORY_FETCH_LIMIT);
            foreach ($items as $item) {
                set_transient('advent_borko_story_doc_' . substr($item['id'], strlen(ADVENT_BORKO_STORY_PREFIX)), $item, ADVENT_BORKO_STORY_DOC_TTL);
            }
            set_transient($cache_key, $items, ADVENT_BORKO_STORY_SEARCH_TTL);
        }

        $texts = advent_borko_story_texts(array_column($items, 'url'));
        return array_map(static fn(array $item): array => $item + ['text' => $texts[$item['url']] ?? ''], $items);
    }
}

if (!function_exists('advent_borko_story_item')) {
    /** Story članak koji je Borko pronašao u zadnjih ADVENT_BORKO_STORY_DOC_TTL, ili null (id koji model nije dobio). */
    function advent_borko_story_item(string $story_id): ?array
    {
        $item = get_transient('advent_borko_story_doc_' . (int) $story_id);
        return is_array($item) ? $item : null;
    }
}

// Jednokratno čišćenje bivšeg indeksa iz sitemapa (opcije advent_borko_story_idx_*/meta_*, cron eventi).
add_action('init', static function (): void {
    if (get_option('advent_borko_story_index_removed')) {
        return;
    }
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name IN ('advent_borko_story_refreshed', 'advent_borko_story_lock')",
        $wpdb->esc_like('advent_borko_story_idx_') . '%',
        $wpdb->esc_like('advent_borko_story_meta_') . '%'
    ));
    foreach (['advent_borko_story_index_refresh', 'advent_borko_story_index_hourly', 'advent_borko_story_enrich'] as $hook) {
        wp_clear_scheduled_hook($hook);
    }
    update_option('advent_borko_story_index_removed', 1, false);
});
