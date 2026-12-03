<?php
/**
 * Borko - indeks Story članaka iz javnih mjesečnih sitemapa (story.hr nema javni API za pretragu).
 *
 * Sitemap daje samo URL; pretražuju se riječi sluga te naslov, opis i ključne riječi iz story-meta.php.
 * Za najbolje pogotke tekst članka i slika povlače se sa stranice.
 * Indeksiraju se mjeseci od ADVENT_BORKO_SEARCH_SINCE (archive-search.php) do danas. Svaki mjesec je zasebna
 * opcija (bez autoloada). Cron svaki sat osvježava tekući i prošli mjesec (starije gradi jednom) i uzima
 * naslove iz news-sitemapa; naslove i opise dopunjuje zaseban cron svakih 5 minuta (story-meta.php).
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_STORY_SITEMAP = 'https://story.hr/sitemaps/articles_%04d_%02d.xml';
const ADVENT_BORKO_STORY_OPTION = 'advent_borko_story_idx_%04d_%02d';
const ADVENT_BORKO_STORY_EVENT = 'advent_borko_story_index_hourly';
const ADVENT_BORKO_STORY_OLD_EVENT = 'advent_borko_story_index_refresh'; // bivši dnevni event, gasi se
const ADVENT_BORKO_STORY_PREFIX = 'st-';
const ADVENT_BORKO_STORY_FETCH_LIMIT = 4;   // koliko najboljih pogodaka obogatiti naslovom i opisom
const ADVENT_BORKO_STORY_STEM = 4;          // najkraći prefiks riječi za hrvatske padeže (medenjaci/medenjake)
const ADVENT_BORKO_STOPWORDS = ['koji', 'koja', 'koje', 'kako', 'gdje', 'kada', 'zasto', 'imas', 'imate', 'neki', 'neko', 'nesto', 'mozes', 'treba', 'trebam', 'sto', 'ili', 'ali', 'clanak', 'clanke', 'story', 'telegram', 'super1'];

if (!function_exists('advent_borko_story_months')) {
    /** @return list<array{0:int,1:int}> [godina, mjesec] od tekućeg do mjeseca ADVENT_BORKO_SEARCH_SINCE, najnoviji prvi */
    function advent_borko_story_months(): array
    {
        $since = new DateTimeImmutable(ADVENT_BORKO_SEARCH_SINCE, wp_timezone());
        $first = $since->modify('first day of this month');
        $months = [];
        for ($date = new DateTimeImmutable('first day of this month', wp_timezone()); $date >= $first; $date = $date->modify('-1 month')) {
            $months[] = [(int) $date->format('Y'), (int) $date->format('n')];
        }
        return $months;
    }
}

if (!function_exists('advent_borko_story_build_month')) {
    /** Povlači jedan mjesečni sitemap i sprema [story id => url]. False kad dohvat ne uspije. */
    function advent_borko_story_build_month(int $year, int $month): bool
    {
        $response = wp_safe_remote_get(sprintf(ADVENT_BORKO_STORY_SITEMAP, $year, $month), [
            'timeout'    => 20,
            'user-agent' => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            $reason = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($response);
            error_log(sprintf('[advent-borko] Story sitemap %04d-%02d nije dohvaćen: %s', $year, $month, $reason));
            return false;
        }
        preg_match_all('#<loc>\s*(https://story\.hr/[^<\s]+/a(\d+)/[^<\s]+\.html)\s*</loc>#i', (string) wp_remote_retrieve_body($response), $matches, PREG_SET_ORDER);
        $entries = [];
        foreach ($matches as [, $url, $id]) {
            $entries[$id] = html_entity_decode($url, ENT_QUOTES | ENT_XML1, 'UTF-8');
        }
        update_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month), $entries, false);
        return true;
    }
}

if (!function_exists('advent_borko_story_index_refresh')) {
    function advent_borko_story_index_refresh(): void
    {
        foreach (advent_borko_story_months() as $i => [$year, $month]) {
            $is_recent = $i < 2; // tekući i prošli mjesec se mijenjaju
            if ($is_recent || get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month)) === false) {
                advent_borko_story_build_month($year, $month);
            }
        }
        advent_borko_story_apply_news();
    }
}
add_action(ADVENT_BORKO_STORY_EVENT, 'advent_borko_story_index_refresh');
add_action('init', static function (): void {
    if (wp_next_scheduled(ADVENT_BORKO_STORY_OLD_EVENT)) {
        wp_clear_scheduled_hook(ADVENT_BORKO_STORY_OLD_EVENT);
    }
    if (!wp_next_scheduled(ADVENT_BORKO_STORY_EVENT)) {
        wp_schedule_event(time(), 'hourly', ADVENT_BORKO_STORY_EVENT);
    }
});

if (!function_exists('advent_borko_search_stems')) {
    /** Upit => prefiksi riječi bez dijakritike (isti oblik kao slug). */
    function advent_borko_search_stems(string $query): array
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower(remove_accents($query)), -1, PREG_SPLIT_NO_EMPTY);
        $stems = [];
        foreach ($words as $word) {
            if (strlen($word) >= 3 && !in_array($word, ADVENT_BORKO_STOPWORDS, true)) {
                // Odbaci padežni nastavak (medenjaci → medenja, zagreb → zagre, djeca → djec), ali zadrži barem
                // ADVENT_BORKO_STORY_STEM slova. Kraće riječi gube samo jedno slovo, da "kolaci" ne postane "kola" (Kolar).
                $length = strlen($word);
                $cut = $length >= 7 ? 2 : ($length >= 5 ? 1 : 0);
                $stems[] = substr($word, 0, max(min(ADVENT_BORKO_STORY_STEM, $length), $length - $cut));
            }
        }
        return array_values(array_unique($stems));
    }
}

if (!function_exists('advent_borko_story_slug_words')) {
    function advent_borko_story_slug_words(string $url): string
    {
        return advent_borko_story_normalize(basename((string) parse_url($url, PHP_URL_PATH), '.html'));
    }
}

if (!function_exists('advent_borko_story_find')) {
    /** @return array<string,string> story id => url, najbolji pogodak prvi */
    function advent_borko_story_find(string $query, int $limit): array
    {
        $stems = advent_borko_search_stems($query);
        if (!$stems) {
            return [];
        }
        // Kratki upiti moraju pogoditi sve riječi ("medenjaci recept" ne smije vratiti bilo koji recept).
        $min_score = count($stems) <= 2 ? count($stems) : (int) ceil(count($stems) * 2 / 3);
        $scored = [];
        foreach (advent_borko_story_months() as [$year, $month]) {
            $entries = get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month));
            $meta = advent_borko_story_meta($year, $month);
            foreach (is_array($entries) ? $entries : [] as $id => $url) {
                $slug = advent_borko_story_slug_words($url);
                $words = $slug . ($meta[$id]['s'] ?? '');
                $score = 0;
                $in_slug = 0;
                foreach ($stems as $stem) {
                    $score += str_contains($words, ' ' . $stem) ? 1 : 0;
                    $in_slug += str_contains($slug, ' ' . $stem) ? 1 : 0;
                }
                if ($score >= $min_score) {
                    $scored[(string) $id] = ['score' => $score, 'in_slug' => $in_slug, 'url' => $url];
                }
            }
        }
        // Više pogođenih riječi, pa više njih u slugu (tema članka), pa noviji članak (veći id).
        uksort($scored, static fn($a, $b) => [$scored[$b]['score'], $scored[$b]['in_slug'], (int) $b] <=> [$scored[$a]['score'], $scored[$a]['in_slug'], (int) $a]);
        return array_map(static fn(array $hit): string => $hit['url'], array_slice($scored, 0, $limit, true));
    }
}

if (!function_exists('advent_borko_story_item')) {
    /** Story članak iz indeksa obogaćen og: podacima, ili null (nema u indeksu ili se ne može dohvatiti). */
    function advent_borko_story_item(string $story_id, ?string $url = null): ?array
    {
        if ($url === null) {
            foreach (advent_borko_story_months() as [$year, $month]) {
                $entries = get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month));
                if (is_array($entries) && isset($entries[$story_id])) {
                    $url = $entries[$story_id];
                    break;
                }
            }
        }
        $page = $url === null ? null : advent_borko_remote_page($url);
        if ($page === null || $page['title'] === '') {
            return null;
        }
        return [
            'id'       => ADVENT_BORKO_STORY_PREFIX . $story_id,
            'title'    => $page['title'],
            'portal'   => 'Story',
            'category' => '',
            'excerpt'  => advent_borko_clean_text($page['description'], 280),
            'text'     => $page['text'],
            'image'    => $page['image'],
            'url'      => $url,
            'date'     => '',
        ];
    }
}

if (!function_exists('advent_borko_search_story')) {
    /** @return list<array> */
    function advent_borko_search_story(string $query): array
    {
        $items = [];
        foreach (advent_borko_story_find($query, ADVENT_BORKO_STORY_FETCH_LIMIT) as $id => $url) {
            $item = advent_borko_story_item($id, $url);
            if ($item) {
                $items[] = $item;
            }
        }
        return $items;
    }
}
