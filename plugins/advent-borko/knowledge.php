<?php
/**
 * Borko - baza znanja: tekst kuriranih članaka (ACF tabovi "Borko - advent") za AI razgovor.
 *
 * Telegram i Super1 čitaju se iz lokalne baze (url_to_postid), a Story (i Telegram kad ga lokalna baza
 * nema, npr. na devu) sa stranice: JSON-LD articleBody, pa odlomci tijela članka, pa og:description. Gradi se u pozadini nakon spremanja native posta i sprema u post meta,
 * da razgovor nikad ne čeka na dohvat članaka.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once dirname(__DIR__, 2) . '/templates/native/advent-2026/inc/acf-stories.php';

const ADVENT_BORKO_KB_META = '_advent_borko_kb';
const ADVENT_BORKO_KB_EVENT = 'advent_borko_build_kb';
const ADVENT_BORKO_TEXT_CHARS = 1500;      // po članku; ~35 članaka stane u prompt s cacheom
const ADVENT_BORKO_TEXT_CACHE_TTL = DAY_IN_SECONDS;
const ADVENT_BORKO_FETCH_MAX_BYTES = 3145728; // Story stranice su SSR, tijelo članka je u HTML-u

if (!function_exists('advent_borko_clean_text')) {
    function advent_borko_clean_text(string $html, int $limit = ADVENT_BORKO_TEXT_CHARS): string
    {
        $text = wp_strip_all_tags(strip_shortcodes($html), true);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit)) . '…' : $text;
    }
}

if (!function_exists('advent_borko_local_post')) {
    /** Objavljeni Telegram/Super1 članak iz lokalne baze za zadani URL, ili null. */
    function advent_borko_local_post(string $url): ?WP_Post
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host !== 'telegram.hr' && !str_ends_with($host, '.telegram.hr')) {
            return null;
        }
        $post = get_post(url_to_postid($url));
        return ($post && $post->post_status === 'publish') ? $post : null;
    }
}

if (!function_exists('advent_borko_jsonld_body')) {
    function advent_borko_jsonld_body(string $html): string
    {
        if (!preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $matches)) {
            return '';
        }
        foreach ($matches[1] as $json) {
            $data = json_decode(trim($json), true);
            $nodes = isset($data['@graph']) && is_array($data['@graph']) ? $data['@graph'] : [$data];
            foreach ($nodes as $node) {
                if (is_array($node) && !empty($node['articleBody']) && is_string($node['articleBody'])) {
                    return $node['articleBody'];
                }
            }
        }
        return '';
    }
}

if (!function_exists('advent_borko_dom_body')) {
    /** Odlomci iz tijela članka: Telegram/Super1 (itemprop=articleBody) i Story (div.article-body). */
    function advent_borko_dom_body(string $html): string
    {
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);
        $containers = [
            "//*[@itemprop='articleBody']",
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' article-body ')]",
        ];
        foreach ($containers as $query) {
            $node = $xpath->query($query)->item(0);
            if (!$node) {
                continue;
            }
            $paragraphs = [];
            foreach ($xpath->query('.//p', $node) as $p) {
                $text = trim($p->textContent);
                if ($text !== '') {
                    $paragraphs[] = $text;
                }
            }
            if ($paragraphs) {
                return implode("\n", $paragraphs);
            }
        }
        return '';
    }
}

if (!function_exists('advent_borko_remote_page')) {
    /**
     * Jedan dohvat stranice članka (Story, ili Telegram kad ga lokalna baza nema): og: podaci i tekst.
     * Cache jedan dan; neuspjeh se pamti sat vremena da neispravan link ne usporava svaki upit.
     * @return array{title:string, description:string, image:string, text:string}|null
     */
    function advent_borko_remote_page(string $url): ?array
    {
        if (!function_exists('tg_advent_borko_host_allowed') || !tg_advent_borko_host_allowed($url)) {
            return null;
        }
        $cache_key = 'advent_borko_page_' . md5($url);
        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached ?: null;
        }

        $response = wp_safe_remote_get($url, [
            'timeout'             => TG_ADVENT_BORKO_TIMEOUT,
            'redirection'         => 3,
            'limit_response_size' => ADVENT_BORKO_FETCH_MAX_BYTES,
            'user-agent'          => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            $reason = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($response);
            error_log('[advent-borko] Članak nije dohvaćen (' . $url . '): ' . $reason);
            set_transient($cache_key, [], HOUR_IN_SECONDS);
            return null;
        }

        $html = (string) wp_remote_retrieve_body($response);
        $meta = tg_advent_borko_parse_meta($html);
        $text = advent_borko_jsonld_body($html) ?: advent_borko_dom_body($html) ?: $meta['description'];
        $page = [
            'title'       => $meta['title'],
            'description' => $meta['description'],
            'image'       => $meta['image'],
            'text'        => advent_borko_clean_text($text),
        ];
        set_transient($cache_key, $page, ADVENT_BORKO_TEXT_CACHE_TTL);
        return $page;
    }
}

if (!function_exists('advent_borko_remote_text')) {
    /** Tekst članka s udaljenog portala. Prazan string kad dohvat ne uspije. */
    function advent_borko_remote_text(string $url): string
    {
        return advent_borko_remote_page($url)['text'] ?? '';
    }
}

if (!function_exists('advent_borko_article_text')) {
    function advent_borko_article_text(string $url): string
    {
        $cache_key = 'advent_borko_text_' . md5($url);
        $cached = get_transient($cache_key);
        if (is_string($cached)) {
            return $cached;
        }
        $post = advent_borko_local_post($url);
        $text = advent_borko_clean_text($post ? $post->post_content : advent_borko_remote_text($url));
        // I prazan rezultat ide u cache (kraće), da neispravan link ne usporava svaku izgradnju.
        set_transient($cache_key, $text, $text === '' ? HOUR_IN_SECONDS : ADVENT_BORKO_TEXT_CACHE_TTL);
        return $text;
    }
}

if (!function_exists('advent_borko_build_kb')) {
    /** @return array<string,string> id kuriranog članka => tekst */
    function advent_borko_build_kb(int $post_id): array
    {
        $kb = [];
        foreach (advent_borko_stories($post_id) ?? [] as $story) {
            $kb[$story['id']] = advent_borko_article_text($story['url']);
        }
        update_post_meta($post_id, ADVENT_BORKO_KB_META, $kb);
        return $kb;
    }
}
add_action(ADVENT_BORKO_KB_EVENT, 'advent_borko_build_kb');

if (!function_exists('advent_borko_schedule_kb')) {
    function advent_borko_schedule_kb($post_id): void
    {
        $post_id = (int) $post_id;
        if (get_post_type($post_id) !== 'native' || !function_exists('get_field') || !get_field('advent_borko', $post_id)) {
            return;
        }
        if (!wp_next_scheduled(ADVENT_BORKO_KB_EVENT, [$post_id])) {
            wp_schedule_single_event(time(), ADVENT_BORKO_KB_EVENT, [$post_id]);
        }
    }
}
// Nakon što ACF spremi repeatere (prioritet 20 > ACF-ovih 10).
add_action('acf/save_post', 'advent_borko_schedule_kb', 20);

if (!function_exists('advent_borko_catalog')) {
    /**
     * Kurirani članci s tekstom, za prompt i za razrješavanje preporuka.
     * @return array<string,array> id => story (+ 'text')
     */
    function advent_borko_catalog(int $post_id): array
    {
        $kb = get_post_meta($post_id, ADVENT_BORKO_KB_META, true);
        if (!is_array($kb)) {
            $kb = [];
            advent_borko_schedule_kb($post_id); // do izgradnje Borko radi s naslovima i opisima
        }
        $catalog = [];
        foreach (advent_borko_stories($post_id) ?? [] as $story) {
            $catalog[$story['id']] = $story + ['text' => (string) ($kb[$story['id']] ?? '')];
        }
        return $catalog;
    }
}
