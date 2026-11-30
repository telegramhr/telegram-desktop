<?php
/**
 * Borko - jednokratna migracija ACF podataka na tabove u dvije razine (plugins/acf.php, tg_advent_borko_fields).
 *
 * Repeateri su prije bili na vrhu (advent_borko_<kategorija>, advent_borko_grad_<grad>), a sada su u grupama
 * advent_borko_kategorije[<kategorija>] i advent_borko_vodic[<grad>]. ACF sprema podgrupe kao
 * <grupa>_<polje>, pa se postmeta ključevi samo preimenuju (i reference "_<ključ>" na field key, koji se ne mijenja).
 * Pokreće se jednom, na prvom zahtjevu nakon deploya (i na frontendu, da stranica ne ostane bez članaka do
 * prvog ulaska u admin); stanje je u autoload opciji ADVENT_BORKO_MIGRATION_OPTION.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_MIGRATION_OPTION = 'advent_borko_acf_groups_migrated';

if (!function_exists('advent_borko_migration_prefixes')) {
    /** @return array<string,string> stari prefiks => novi prefiks (bez vodeće "_") */
    function advent_borko_migration_prefixes(): array
    {
        $map = [];
        foreach (array_keys(ADVENT_BORKO_CATEGORIES) as $slug) {
            $map['advent_borko_' . $slug] = ADVENT_BORKO_GROUP_CATEGORIES . '_' . $slug;
        }
        foreach (array_keys(ADVENT_BORKO_CITIES) as $city) {
            $map['advent_borko_grad_' . $city] = ADVENT_BORKO_GROUP_CITIES . '_' . $city;
        }
        return $map;
    }
}

if (!function_exists('advent_borko_migrate_acf_groups')) {
    /** @return int broj preimenovanih postmeta redova */
    function advent_borko_migrate_acf_groups(): int
    {
        global $wpdb;

        $renamed = 0;
        $post_ids = [];
        foreach (advent_borko_migration_prefixes() as $old => $new) {
            foreach (['', '_'] as $ref) { // vrijednosti i ACF reference na field key
                $from = $ref . $old;
                $to   = $ref . $new;
                $where = $wpdb->prepare('(meta_key = %s OR meta_key LIKE %s)', $from, $wpdb->esc_like($from . '_') . '%');
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where je pripremljen iznad
                $post_ids = array_merge($post_ids, $wpdb->get_col("SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE {$where}"));
                $renamed += (int) $wpdb->query($wpdb->prepare(
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "UPDATE {$wpdb->postmeta} SET meta_key = CONCAT(%s, SUBSTRING(meta_key, %d)) WHERE {$where}",
                    $to,
                    strlen($from) + 1
                ));
            }
        }

        // Reference na same grupe, da get_field() pronađe polje i bez ponovnog spremanja posta.
        $post_ids = array_values(array_unique(array_map('intval', $post_ids)));
        foreach ($post_ids as $post_id) {
            wp_cache_delete($post_id, 'post_meta'); // SQL izmjene zaobilaze object cache (Redis)
            foreach ([ADVENT_BORKO_GROUP_CATEGORIES, ADVENT_BORKO_GROUP_CITIES] as $group) {
                if (get_post_meta($post_id, '_' . $group, true) === '') {
                    update_post_meta($post_id, $group, '');
                    update_post_meta($post_id, '_' . $group, 'field_' . $group);
                }
            }
        }

        if ($renamed > 0) {
            error_log(sprintf('[advent-borko] ACF migracija: preimenovano %d postmeta redova na %d postova.', $renamed, count($post_ids)));
        }
        return $renamed;
    }
}

add_action('init', static function (): void {
    if (get_option(ADVENT_BORKO_MIGRATION_OPTION)) {
        return;
    }
    // Opcija se postavlja prije migracije, da je istovremeni zahtjevi ne pokrenu više puta.
    update_option(ADVENT_BORKO_MIGRATION_OPTION, time(), true);
    advent_borko_migrate_acf_groups();
});
