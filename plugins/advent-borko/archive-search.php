<?php
/**
 * Borko - pretraga portala (alat koji model poziva kad kurirani članci nisu dovoljni).
 * Telegram/Super1: WP_Query sa 's' (ElasticPress kad je aktivan, inače MySQL). Story: story-index.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_SEARCH_LIMIT = 5;
const ADVENT_BORKO_SEARCH_SINCE = '2026-11-01'; // najstariji članak koji Borko pretražuje (svi portali, i Story)
const ADVENT_BORKO_SEARCH_CACHE_TTL = HOUR_IN_SECONDS;
const ADVENT_BORKO_ARCHIVE_PREFIX = 'tg-';
const ADVENT_BORKO_SEARCH_TOOL = 'pretrazi_portale';
const ADVENT_BORKO_SEARCH_TEXT_CHARS = 800; // tekst po rezultatu pretrage, da Borko može odgovoriti iz članka

if (!function_exists('advent_borko_post_item')) {
    /** Članak iz arhive u istom obliku kao kurirani (za prikaz u chatu), ili null ako nije objavljen. */
    function advent_borko_post_item(int $post_id): ?array
    {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish' || post_password_required($post)) {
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

if (!function_exists('advent_borko_search_archive')) {
    /** @return list<array> do ADVENT_BORKO_SEARCH_LIMIT članaka, najrelevantniji prvi */
    function advent_borko_search_archive(string $query): array
    {
        $query = trim(wp_strip_all_tags($query));
        if (mb_strlen($query) < 2) {
            return [];
        }
        $query = mb_substr($query, 0, 80);

        $cache_key = 'advent_borko_search_' . md5(ADVENT_BORKO_SEARCH_SINCE . '|' . mb_strtolower($query));
        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        $ids = (new WP_Query([
            's'                   => $query,
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => ADVENT_BORKO_SEARCH_LIMIT,
            'fields'              => 'ids',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'has_password'        => false,
            'date_query'          => [['after' => ADVENT_BORKO_SEARCH_SINCE, 'inclusive' => true]],
            'ep_integrate'        => true,
        ]))->posts;

        $items = array_values(array_filter(array_map('advent_borko_post_item', array_map('intval', $ids))));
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
