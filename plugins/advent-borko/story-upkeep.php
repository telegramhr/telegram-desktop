<?php
/**
 * Borko - održavanje Story indeksa bez crona (na serveru WP-Cron ne radi).
 *
 * Svaki Borkov zahtjev (rest.php) nakon poslanog odgovora osvježi popis URL-ova ako je stariji od
 * ADVENT_BORKO_STORY_REFRESH_TTL i dopuni naslove i opise za ADVENT_BORKO_STORY_ENRICH_BATCH članaka
 * (story-meta.php). Odgovor se šalje prije toga (fastcgi_finish_request na PHP-FPM), pa korisnik ne čeka.
 * Bez PHP-FPM-a dopuna je mala (ADVENT_BORKO_STORY_INLINE_BATCH) jer ide prije slanja odgovora.
 * Kad indeks još uopće ne postoji, prva pretraga ga gradi odmah (advent_borko_story_ensure_index).
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_STORY_REFRESHED_OPTION = 'advent_borko_story_refreshed'; // unix vrijeme zadnjeg osvježavanja
const ADVENT_BORKO_STORY_REFRESH_TTL = HOUR_IN_SECONDS;
const ADVENT_BORKO_STORY_LOCK_OPTION = 'advent_borko_story_lock';           // jedan posao održavanja u isto vrijeme
const ADVENT_BORKO_STORY_LOCK_TTL = 2 * MINUTE_IN_SECONDS;                   // zaključavanje palog procesa istječe
const ADVENT_BORKO_STORY_INLINE_BATCH = 5;
// Bivši cron eventi (prije rada bez crona); brišu se iz rasporeda da WordPress ne drži mrtve zadatke.
const ADVENT_BORKO_STORY_OLD_EVENTS = ['advent_borko_story_index_refresh', 'advent_borko_story_index_hourly', 'advent_borko_story_enrich'];

if (!function_exists('advent_borko_story_lock')) {
    /** True ako je dobiven lock (add_option je atomičan: uspije samo ako opcija ne postoji). */
    function advent_borko_story_lock(): bool
    {
        if (add_option(ADVENT_BORKO_STORY_LOCK_OPTION, time(), '', false)) {
            return true;
        }
        if (time() - (int) get_option(ADVENT_BORKO_STORY_LOCK_OPTION) > ADVENT_BORKO_STORY_LOCK_TTL) {
            delete_option(ADVENT_BORKO_STORY_LOCK_OPTION);
            return add_option(ADVENT_BORKO_STORY_LOCK_OPTION, time(), '', false);
        }
        return false;
    }
}

if (!function_exists('advent_borko_story_refresh_if_stale')) {
    function advent_borko_story_refresh_if_stale(): void
    {
        if (time() - (int) get_option(ADVENT_BORKO_STORY_REFRESHED_OPTION, 0) < ADVENT_BORKO_STORY_REFRESH_TTL) {
            return;
        }
        // Vrijeme se upisuje i kad dohvat ne uspije, da se pali story.hr ne pokušava na svakom zahtjevu.
        update_option(ADVENT_BORKO_STORY_REFRESHED_OPTION, time(), false);
        advent_borko_story_index_refresh();
    }
}

if (!function_exists('advent_borko_story_upkeep')) {
    /** Osvježavanje popisa (ako je zastario) i dopuna naslova i opisa. Preskače se dok traje drugi takav posao. */
    function advent_borko_story_upkeep(int $enrich_limit): void
    {
        if (!advent_borko_story_lock()) {
            return;
        }
        try {
            advent_borko_story_refresh_if_stale();
            advent_borko_story_enrich($enrich_limit);
        } finally {
            delete_option(ADVENT_BORKO_STORY_LOCK_OPTION);
        }
    }
}

if (!function_exists('advent_borko_story_ensure_index')) {
    /** Prvi put (nema popisa za tekući mjesec) popis se gradi odmah, inače pretraga Storyja ne bi imala što tražiti. */
    function advent_borko_story_ensure_index(): void
    {
        [$year, $month] = advent_borko_story_months()[0];
        if (get_option(sprintf(ADVENT_BORKO_STORY_OPTION, $year, $month)) === false && advent_borko_story_lock()) {
            try {
                update_option(ADVENT_BORKO_STORY_REFRESHED_OPTION, time(), false);
                advent_borko_story_index_refresh();
            } finally {
                delete_option(ADVENT_BORKO_STORY_LOCK_OPTION);
            }
        }
    }
}

if (!function_exists('advent_borko_story_upkeep_after_response')) {
    /** Zakazuje održavanje za kraj zahtjeva (jednom po zahtjevu). */
    function advent_borko_story_upkeep_after_response(): void
    {
        static $is_scheduled = false;
        if ($is_scheduled) {
            return;
        }
        $is_scheduled = true;
        add_action('shutdown', static function (): void {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request(); // odgovor je kod korisnika, ostatak ide u pozadini
                ignore_user_abort(true);
                if (function_exists('set_time_limit')) {
                    @set_time_limit(ADVENT_BORKO_STORY_ENRICH_SECONDS + 30);
                }
                advent_borko_story_upkeep(ADVENT_BORKO_STORY_ENRICH_BATCH);
                return;
            }
            advent_borko_story_upkeep(ADVENT_BORKO_STORY_INLINE_BATCH);
        });
    }
}

add_action('init', static function (): void {
    foreach (ADVENT_BORKO_STORY_OLD_EVENTS as $hook) {
        if (wp_next_scheduled($hook)) {
            wp_clear_scheduled_hook($hook);
        }
    }
});
