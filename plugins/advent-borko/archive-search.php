<?php
/**
 * Borko - pretraga portala (alat koji model poziva kad kurirani članci nisu dovoljni).
 * Telegram/Super1: WP_Query po korijenima riječi preko MySQL-a (advent_borko_search_archive). Story: story-search.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_SEARCH_LIMIT = 5;
const ADVENT_BORKO_SEARCH_MAX_STEMS = 5; // više riječi = više upita u bazu (svi bez po jedne)
const ADVENT_BORKO_SEARCH_SINCE = '2026-11-01'; // najstariji članak koji Borko pretražuje (svi portali, i Story)
const ADVENT_BORKO_SEARCH_CACHE_TTL = HOUR_IN_SECONDS;
const ADVENT_BORKO_ARCHIVE_PREFIX = 'tg-';
const ADVENT_BORKO_SEARCH_TOOL = 'pretrazi_portale';
const ADVENT_BORKO_SEARCH_TEXT_CHARS = 800; // tekst po rezultatu pretrage, da Borko može odgovoriti iz članka
// Svi javni tipovi članaka portala (PortalPlugin/PostTypes.php); advent landinzi (native s "Borko - advent") se isključuju.
const ADVENT_BORKO_SEARCH_POST_TYPES = ['post', 'partneri', 'native', 'shop-guide', 'price', 'specijal', 'fotogalerije', 'video', 'opportunities'];

if (!function_exists('advent_borko_landing_ids')) {
    /** @return list<int> native postovi s uključenim "Borko - advent" (sam landing nije članak za preporuku) */
    function advent_borko_landing_ids(): array
    {
        static $ids = null; // jedan upit po requestu (zove se za svaki rezultat pretrage)
        return $ids ??= array_map('intval', get_posts([
            'post_type'        => 'native',
            'post_status'      => 'any',
            'posts_per_page'   => 50,
            'fields'           => 'ids',
            'no_found_rows'    => true,
            'suppress_filters' => true,
            'meta_query'       => [['key' => 'advent_borko', 'value' => '1']],
        ]));
    }
}

if (!function_exists('advent_borko_post_item')) {
    /** Članak iz arhive u istom obliku kao kurirani (za prikaz u chatu), ili null ako nije objavljen. */
    function advent_borko_post_item(int $post_id): ?array
    {
        $post = get_post($post_id);
        if (!$post || !in_array($post->post_type, ADVENT_BORKO_SEARCH_POST_TYPES, true) || $post->post_status !== 'publish' || post_password_required($post)) {
            return null;
        }
        if ($post->post_type === 'native' && in_array($post->ID, advent_borko_landing_ids(), true)) {
            return null;
        }
        $url = (string) get_permalink($post);
        return [
            'id'       => ADVENT_BORKO_ARCHIVE_PREFIX . $post->ID,
            'title'    => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'portal'   => advent_borko_portal($url),
            'category' => '',
            'excerpt'  => advent_borko_clean_text($post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content, 280),
            'text'     => advent_borko_clean_text($post->post_content, ADVENT_BORKO_SEARCH_TEXT_CHARS),
            'image'    => (string) get_the_post_thumbnail_url($post, 'medium'),
            'url'      => $url,
            'date'     => get_the_date('Y-m-d', $post),
        ];
    }
}

if (!function_exists('advent_borko_search_variants')) {
    /**
     * Skupovi korijena za pretragu: prvo svi, a ako ih je 3 ili više, i svi bez po jednog
     * ("advent zagreb djeca" → i "advent zagreb", "advent djeca", "zagreb djeca").
     *
     * @param list<string> $stems
     * @return list<list<string>>
     */
    function advent_borko_search_variants(array $stems): array
    {
        $variants = [$stems];
        if (count($stems) >= 3) {
            foreach (array_keys($stems) as $skip) {
                $variants[] = array_values(array_diff_key($stems, [$skip => true]));
            }
        }
        return $variants;
    }
}

if (!function_exists('advent_borko_search_archive')) {
    /**
     * Pretraga Telegrama i Super1 po korijenima riječi (advent_borko_search_stems, story-search.php):
     * "zagr" pogađa Zagreb/Zagrebu/zagrebačke, "djec" djeca/djecu/djecom. Ide preko MySQL-a (LIKE), ne
     * ElasticPressa, jer ElasticPress traži točan oblik riječi. Kolacija baze ne razlikuje dijakritiku,
     * pa "bozi" pogađa i "Božić". Pretražuju se samo članci od ADVENT_BORKO_SEARCH_SINCE.
     *
     * @return list<array> do ADVENT_BORKO_SEARCH_LIMIT članaka, najrelevantniji prvi
     */
    function advent_borko_search_archive(string $query): array
    {
        $stems = array_slice(advent_borko_search_stems(mb_substr(trim(wp_strip_all_tags($query)), 0, 80)), 0, ADVENT_BORKO_SEARCH_MAX_STEMS);
        if (!$stems) {
            return [];
        }

        $cache_key = 'advent_borko_search_' . md5(ADVENT_BORKO_SEARCH_SINCE . '|' . implode(',', ADVENT_BORKO_SEARCH_POST_TYPES) . '|stems|' . implode(' ', $stems));
        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        $ids = [];
        foreach (advent_borko_search_variants($stems) as $variant) {
            if (count($ids) >= ADVENT_BORKO_SEARCH_LIMIT) {
                break;
            }
            $found = (new WP_Query([
                's'                   => implode(' ', $variant),
                'post_type'           => ADVENT_BORKO_SEARCH_POST_TYPES,
                'post_status'         => 'publish',
                'posts_per_page'      => ADVENT_BORKO_SEARCH_LIMIT - count($ids),
                'fields'              => 'ids',
                'no_found_rows'       => true,
                'ignore_sticky_posts' => true,
                'has_password'        => false,
                'post__not_in'        => array_merge(advent_borko_landing_ids(), $ids),
                'date_query'          => [['after' => ADVENT_BORKO_SEARCH_SINCE, 'inclusive' => true]],
                'ep_integrate'        => false,
            ]))->posts;
            $ids = array_merge($ids, array_map('intval', $found));
        }

        $items = array_values(array_filter(array_map('advent_borko_post_item', $ids)));
        set_transient($cache_key, $items, ADVENT_BORKO_SEARCH_CACHE_TTL);
        return $items;
    }
}

if (!function_exists('advent_borko_search_tool')) {
    /** Definicija alata za Claude (camelCase ključevi PHP SDK-a). */
    function advent_borko_search_tool(): array
    {
        return [
            'name'        => ADVENT_BORKO_SEARCH_TOOL,
            'description' => 'Pretražuje članke portala Telegram, Super1 i Story objavljene od 1. 11. 2026. '
                . 'i vraća najrelevantnije s id-em, naslovom, portalom i kratkim opisom. Koristi ga kad među '
                . 'kuriranim člancima nema dobrog odgovora na pitanje. Upit piši kratko, ključnim riječima na '
                . 'hrvatskom (npr. "medenjaci recept", "advent Zagreb", "kaput špica").',
            'inputSchema' => [
                'type'                 => 'object',
                'properties'           => [
                    'upit' => ['type' => 'string', 'description' => '2-6 ključnih riječi na hrvatskom'],
                ],
                'required'             => ['upit'],
                'additionalProperties' => false,
            ],
            'strict'      => true,
        ];
    }
}

if (!function_exists('advent_borko_search_tool_result')) {
    /** Rezultat alata kao JSON za model (bez slika i punih URL-ova koje model ne treba). */
    function advent_borko_search_tool_result(array $input): string
    {
        $query = (string) ($input['upit'] ?? '');
        $items = array_merge(advent_borko_search_archive($query), advent_borko_search_story($query));
        $for_model = array_map(static fn(array $item): array => [
            'id'     => $item['id'],
            'naslov' => $item['title'],
            'portal' => $item['portal'],
            'datum'  => $item['date'],
            'opis'   => $item['excerpt'],
            'tekst'  => mb_substr((string) ($item['text'] ?? ''), 0, ADVENT_BORKO_SEARCH_TEXT_CHARS),
        ], $items);
        return (string) wp_json_encode(['clanci' => $for_model], JSON_UNESCAPED_UNICODE);
    }
}
