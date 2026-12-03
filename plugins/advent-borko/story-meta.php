<?php
/**
 * Borko - naslovi, opisi i ključne riječi Story članaka za pretragu (dopuna indeksa URL-ova iz story-index.php).
 *
 * Slug često ne sadrži bitne riječi ("advent-na-najglamuroznijoj-gradskoj-lokaciji-je-poceo" je o zagrebačkom
 * adventu), pa se uz svaki članak sprema normalizirani tekst za pretragu:
 *  - odmah iz news-sitemapa (naslov i ključne riječi zadnjih dana, bez dohvaćanja stranica),
 *  - zatim iz og:title i og:description stranice članka (dohvaća se samo <head>, ADVENT_BORKO_STORY_ENRICH_BATCH
 *    članaka svakih 5 minuta, najnoviji prvi; cijeli indeks od ~1000 članaka napuni se za ~2 sata).
 * Podaci su u zasebnoj opciji po mjesecu (bez autoloada): [story id => ['s' => tekst, 'full' => bool, 'fail' => int]].
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_STORY_META_OPTION = 'advent_borko_story_meta_%04d_%02d';
const ADVENT_BORKO_STORY_NEWS_SITEMAP = 'https://story.hr/sitemaps/news-sitemap.xml';
const ADVENT_BORKO_STORY_ENRICH_BATCH = 40;      // stranica po pokretanju crona (~1 s po stranici)
const ADVENT_BORKO_STORY_ENRICH_SECONDS = 30;    // vremenski limit jednog pokretanja
const ADVENT_BORKO_STORY_HEAD_BYTES = 65536;     // og: tagovi su u <head> (~20 KB), ne treba cijela stranica
const ADVENT_BORKO_STORY_ENRICH_EVENT = 'advent_borko_story_enrich';
const ADVENT_BORKO_STORY_ENRICH_SCHEDULE = 'advent_borko_five_minutes';
const ADVENT_BORKO_STORY_MAX_FAILS = 3;          // nakon toliko neuspjelih dohvata članak ostaje samo sa slugom

if (!function_exists('advent_borko_story_normalize')) {
    /** Tekst u oblik sluga (mala slova, bez dijakritike, riječi odvojene razmakom), s vodećim razmakom za traženje prefiksa. */
    function advent_borko_story_normalize(string $text): string
    {
        $text = strtolower(remove_accents(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }
}

if (!function_exists('advent_borko_story_meta')) {
    /** @return array<string,array{s:string,full:bool,fail:int}> */
    function advent_borko_story_meta(int $year, int $month): array
    {
        $meta = get_option(sprintf(ADVENT_BORKO_STORY_META_OPTION, $year, $month));
        return is_array($meta) ? $meta : [];
    }
}

if (!function_exists('advent_borko_story_save_meta')) {
    function advent_borko_story_save_meta(int $year, int $month, array $meta): void
    {
        update_option(sprintf(ADVENT_BORKO_STORY_META_OPTION, $year, $month), $meta, false);
    }
}

if (!function_exists('advent_borko_story_news_entries')) {
    /** @return array<string,string> story id => naslov i ključne riječi iz news-sitemapa (prazno kad dohvat ne uspije) */
    function advent_borko_story_news_entries(): array
    {
        $response = wp_safe_remote_get(ADVENT_BORKO_STORY_NEWS_SITEMAP, [
            'timeout'    => 20,
            'user-agent' => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            $reason = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($response);
            error_log('[advent-borko] Story news-sitemap nije dohvaćen: ' . $reason);
            return [];
        }
        preg_match_all('#<url>(.*?)</url>#s', (string) wp_remote_retrieve_body($response), $blocks);
        $entries = [];
        foreach ($blocks[1] as $block) {
            if (!preg_match('#<loc>\s*https://story\.hr/[^<\s]+/a(\d+)/#', $block, $id)) {
                continue;
            }
            preg_match('#<news:title>(.*?)</news:title>#s', $block, $title);
            preg_match('#<news:keywords>(.*?)</news:keywords>#s', $block, $keywords);
            $entries[$id[1]] = trim(($title[1] ?? '') . ' ' . ($keywords[1] ?? ''));
        }
        return $entries;
    }
}

if (!function_exists('advent_borko_story_head_text')) {
    /** og:title + og:description članka, ili null kad dohvat ne uspije. */
    function advent_borko_story_head_text(string $url): ?string
    {
        if (!tg_advent_borko_host_allowed($url)) {
            return null;
        }
        $response = wp_safe_remote_get($url, [
            'timeout'             => TG_ADVENT_BORKO_TIMEOUT,
            'redirection'         => 3,
            'limit_response_size' => ADVENT_BORKO_STORY_HEAD_BYTES,
            'user-agent'          => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            $reason = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($response);
            error_log('[advent-borko] Story članak za indeks nije dohvaćen (' . $url . '): ' . $reason);
            return null;
        }
        $meta = tg_advent_borko_parse_meta((string) wp_remote_retrieve_body($response));
        $text = trim($meta['title'] . ' ' . $meta['description']);
        return $text !== '' ? $text : null;
    }
}

if (!function_exists('advent_borko_story_apply_news')) {
    /** Naslovi iz news-sitemapa za članke koji još nemaju tekst za pretragu. */
    function advent_borko_story_apply_news(): void
    {
        $news = advent_borko_story_news_entries();
        if (!$news) {
            return;
        }
        foreach (array_slice(advent_borko_story_months(), 0, 2) as [$year, $month]) {
            $index = get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month));
            if (!is_array($index)) {
                continue;
            }
            $meta = advent_borko_story_meta($year, $month);
            $changed = false;
            foreach (array_intersect_key($news, $index) as $id => $text) {
                if (!isset($meta[$id]) && $text !== '') {
                    $meta[$id] = ['s' => advent_borko_story_normalize($text), 'full' => false, 'fail' => 0];
                    $changed = true;
                }
            }
            if ($changed) {
                advent_borko_story_save_meta($year, $month, $meta);
            }
        }
    }
}

if (!function_exists('advent_borko_story_enrich')) {
    /**
     * Dohvaća og: naslov i opis za članke bez punog teksta za pretragu, najnoviji mjesec i članak prvi.
     * Može se pokrenuti i ručno za cijeli indeks: wp eval 'while (advent_borko_story_enrich(200) > 0);'
     *
     * @return int broj obrađenih članaka (0 = indeks je kompletan)
     */
    function advent_borko_story_enrich(int $limit = ADVENT_BORKO_STORY_ENRICH_BATCH): int
    {
        $deadline = microtime(true) + ADVENT_BORKO_STORY_ENRICH_SECONDS;
        $done = 0;
        foreach (advent_borko_story_months() as [$year, $month]) {
            $index = get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month));
            if (!is_array($index)) {
                continue;
            }
            krsort($index, SORT_NUMERIC);
            $meta = advent_borko_story_meta($year, $month);
            $changed = false;
            $is_out_of_budget = false;
            foreach ($index as $id => $url) {
                $entry = $meta[$id] ?? ['s' => '', 'full' => false, 'fail' => 0];
                if ($entry['full'] || $entry['fail'] >= ADVENT_BORKO_STORY_MAX_FAILS) {
                    continue;
                }
                if ($done >= $limit || microtime(true) > $deadline) {
                    $is_out_of_budget = true;
                    break;
                }
                $text = advent_borko_story_head_text($url);
                $meta[$id] = $text === null
                    ? ['s' => $entry['s'], 'full' => false, 'fail' => $entry['fail'] + 1]
                    : ['s' => advent_borko_story_normalize($text), 'full' => true, 'fail' => 0];
                $changed = true;
                $done++;
            }
            if ($changed) {
                advent_borko_story_save_meta($year, $month, $meta);
            }
            if ($is_out_of_budget) {
                break;
            }
        }
        return $done;
    }
}

add_filter('cron_schedules', static function (array $schedules): array {
    $schedules[ADVENT_BORKO_STORY_ENRICH_SCHEDULE] = ['interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Borko: svakih 5 minuta'];
    return $schedules;
});
// Bez argumenata (cron bi inače predao svoje): dopuna s ADVENT_BORKO_STORY_ENRICH_BATCH; kad je indeks pun, samo prođe kroz opcije.
add_action(ADVENT_BORKO_STORY_ENRICH_EVENT, static function (): void {
    advent_borko_story_enrich();
});
add_action('init', static function (): void {
    if (!wp_next_scheduled(ADVENT_BORKO_STORY_ENRICH_EVENT)) {
        wp_schedule_event(time(), ADVENT_BORKO_STORY_ENRICH_SCHEDULE, ADVENT_BORKO_STORY_ENRICH_EVENT);
    }
});
