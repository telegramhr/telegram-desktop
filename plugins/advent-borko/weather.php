<?php
/**
 * Borko - vremenska prognoza DHMZ-a (meteo.hr/7d_graf_i_simboli.xml): 7 dana, po satu, za ~320 mjesta.
 *
 * Podaci su pod Otvorenom dozvolom RH uz obavezno navođenje DHMZ-a kao izvora, pa chat uz odgovor koji koristi
 * prognozu prikazuje liniju s izvorom. XML (~7 MB, ~5 s) sažima se po mjestu i danu (i dijelu dana) i sprema u
 * opciju. Osvježava se svaka 3 sata nakon što je odgovor već poslan posjetitelju (stara prognoza se koristi dok
 * nova ne stigne); samo kad prognoze još nema, prvo pitanje čeka dohvat.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_WEATHER_URL = 'https://meteo.hr/7d_graf_i_simboli.xml';
const ADVENT_BORKO_WEATHER_SOURCE_URL = 'https://meteo.hr/prognoze.php?section=prognoze_model&param=7d';
const ADVENT_BORKO_WEATHER_TOOL = 'prognoza_vremena';
const ADVENT_BORKO_WEATHER_OPTION = 'advent_borko_weather';
const ADVENT_BORKO_WEATHER_LOCK = 'advent_borko_weather_lock';
const ADVENT_BORKO_WEATHER_TTL = 3 * HOUR_IN_SECONDS;
const ADVENT_BORKO_WEATHER_TIMEOUT = 20;
const ADVENT_BORKO_WEATHER_MAX_BYTES = 20971520;
// Dijelovi dana po satu prognoze (DHMZ sat je lokalno vrijeme).
const ADVENT_BORKO_WEATHER_PARTS = ['noć' => [0, 5], 'jutro' => [6, 11], 'poslijepodne' => [12, 17], 'večer' => [18, 23]];
// Legenda simbola s meteo.hr (prognoze_model, meteoroloski_simboli); "n" na kraju je noćna inačica istog simbola.
const ADVENT_BORKO_WEATHER_SYMBOLS = [
    1 => 'vedro', 2 => 'malo oblačno', 3 => 'umjereno oblačno', 4 => 'pretežno oblačno', 5 => 'oblačno, ali svijetlo',
    6 => 'oblačno', 7 => 'magla, umjereno do pretežno oblačno', 8 => 'magla, nebo vedro', 9 => 'magla, malo do umjereno oblačno',
    10 => 'maglovito', 11 => 'oblačno i maglovito', 12 => 'promjenljivo oblačno uz malo kiše',
    13 => 'promjenljivo oblačno uz umjerenu kišu', 14 => 'promjenljivo oblačno uz znatnu količinu kiše',
    15 => 'promjenljivo oblačno uz moguću grmljavinu', 16 => 'promjenljivo oblačno uz malo kiše i moguću grmljavinu',
    17 => 'promjenljivo oblačno uz umjerenu kišu i moguću grmljavinu', 18 => 'promjenljivo oblačno uz jaku kišu i moguću grmljavinu',
    19 => 'promjenljivo oblačno uz malo kiše i snijega', 20 => 'promjenljivo oblačno uz kišu i snijeg',
    21 => 'promjenljivo oblačno uz znatnu količinu kiše i snijega', 22 => 'promjenljivo oblačno uz malo snijega',
    23 => 'promjenljivo oblačno uz snijeg', 24 => 'promjenljivo oblačno uz znatnu količinu snijega',
    25 => 'promjenljivo oblačno uz snijeg i moguću grmljavinu', 26 => 'oblačno uz malo kiše', 27 => 'oblačno uz umjerenu kišu',
    28 => 'oblačno uz znatnu količinu kiše', 29 => 'oblačno uz moguću grmljavinu', 30 => 'oblačno uz malo kiše i moguću grmljavinu',
    31 => 'oblačno uz umjerenu kišu i moguću grmljavinu', 32 => 'oblačno uz jaku kišu i moguću grmljavinu',
    33 => 'oblačno uz malo kiše i snijega', 34 => 'oblačno uz kišu i snijeg', 35 => 'oblačno uz znatnu količinu kiše i snijega',
    36 => 'oblačno uz malo snijega', 37 => 'oblačno uz umjerenu količinu snijega', 38 => 'oblačno uz znatnu količinu snijega',
    39 => 'magla uz kišu', 40 => 'magla uz snijeg', 41 => 'oblačno i maglovito uz mogući snijeg', 42 => 'oblačno i maglovito uz moguću kišu',
];
const ADVENT_BORKO_WEATHER_SNOW = [19, 20, 21, 22, 23, 24, 25, 33, 34, 35, 36, 37, 38, 40, 41];
// Mjesta s više postaja: koja je glavna kad posjetitelj napiše samo ime grada.
const ADVENT_BORKO_WEATHER_ALIASES = ['zagreb' => 'zagreb gric'];

if (!function_exists('advent_borko_weather_key')) {
    /** Ime mjesta u ključ za traženje: mala slova, bez dijakritike i interpunkcije ("ZAGREB-GRIČ" => "zagreb gric"). */
    function advent_borko_weather_key(string $name): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower(remove_accents($name))));
    }
}

if (!function_exists('advent_borko_weather_symbol')) {
    /** "26n" => 26 */
    function advent_borko_weather_symbol(string $code): int
    {
        return (int) rtrim(trim($code), 'n');
    }
}

if (!function_exists('advent_borko_weather_mode')) {
    /** Najčešći simbol u dijelu dana; uz jednak broj prednost ima onaj s oborinom (veći broj u legendi). */
    function advent_borko_weather_mode(array $symbols): string
    {
        $counts = array_count_values(array_filter($symbols));
        if (!$counts) {
            return '';
        }
        uksort($counts, static fn(int $a, int $b): int => [$counts[$b], $b] <=> [$counts[$a], $a]);
        return ADVENT_BORKO_WEATHER_SYMBOLS[array_key_first($counts)] ?? '';
    }
}

if (!function_exists('advent_borko_weather_summarize_day')) {
    /** @param list<array{hour:int, t:float, symbol:int, rain:float, prob:int}> $hours */
    function advent_borko_weather_summarize_day(array $hours): array
    {
        $temps = array_column($hours, 't');
        $symbols = array_column($hours, 'symbol');
        $parts = [];
        foreach (ADVENT_BORKO_WEATHER_PARTS as $part => [$from, $to]) {
            $in_part = array_filter($hours, static fn(array $h): bool => $h['hour'] >= $from && $h['hour'] <= $to);
            if ($in_part) {
                $part_temps = array_column($in_part, 't');
                $parts[$part] = [
                    'temp'    => sprintf('%d do %d °C', (int) round(min($part_temps)), (int) round(max($part_temps))),
                    'vrijeme' => advent_borko_weather_mode(array_column($in_part, 'symbol')),
                ];
            }
        }
        return [
            'tmin'          => (int) round(min($temps)),
            'tmax'          => (int) round(max($temps)),
            'oborina_mm'    => round(array_sum(array_column($hours, 'rain')), 1),
            'vjerojatnost'  => max(array_column($hours, 'prob')),
            'snijeg'        => (bool) array_intersect($symbols, ADVENT_BORKO_WEATHER_SNOW),
            'magla'         => (bool) array_intersect($symbols, [7, 8, 9, 10, 11, 39, 40, 41, 42]),
            'dijelovi_dana' => $parts,
        ];
    }
}

if (!function_exists('advent_borko_weather_parse')) {
    /** @return array{updated:string, places:array<string,array{name:string, days:array<string,array>}>}|null */
    function advent_borko_weather_parse(string $xml): ?array
    {
        $previous = libxml_use_internal_errors(true);
        $root = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$root instanceof SimpleXMLElement || !isset($root->grad)) {
            return null;
        }

        $places = [];
        foreach ($root->grad as $place) {
            $name = trim((string) $place['ime']);
            $hours_by_day = [];
            foreach ($place->dan as $slot) {
                $date = DateTime::createFromFormat('!d.m.Y.', trim((string) $slot['datum']));
                if (!$date || !is_numeric((string) $slot->t_2m)) {
                    continue;
                }
                $hours_by_day[$date->format('Y-m-d')][] = [
                    'hour'   => (int) $slot['sat'],
                    't'      => (float) $slot->t_2m,
                    'symbol' => advent_borko_weather_symbol((string) $slot->simbol),
                    'rain'   => (float) $slot->oborina,
                    'prob'   => (int) $slot->vjerojatnost,
                ];
            }
            if ($name === '' || !$hours_by_day) {
                continue;
            }
            $places[advent_borko_weather_key($name)] = [
                'name' => mb_convert_case(mb_strtolower($name), MB_CASE_TITLE),
                'days' => array_map('advent_borko_weather_summarize_day', $hours_by_day),
            ];
        }
        return $places ? ['updated' => trim((string) $root->izmjena), 'places' => $places] : null;
    }
}

if (!function_exists('advent_borko_weather_refresh')) {
    /** Dohvat i spremanje nove prognoze; vraća spremljene podatke ili null (stara prognoza ostaje). */
    function advent_borko_weather_refresh(): ?array
    {
        $response = wp_safe_remote_get(ADVENT_BORKO_WEATHER_URL, [
            'timeout'             => ADVENT_BORKO_WEATHER_TIMEOUT,
            'limit_response_size' => ADVENT_BORKO_WEATHER_MAX_BYTES,
            'user-agent'          => 'Mozilla/5.0 (compatible; TelegramAdventBorko/1.0)',
        ]);
        $status = is_wp_error($response) ? $response->get_error_message() : (int) wp_remote_retrieve_response_code($response);
        $data = $status === 200 ? advent_borko_weather_parse((string) wp_remote_retrieve_body($response)) : null;
        if ($data === null) {
            error_log('[advent-borko] DHMZ prognoza nije osvježena (' . ($status === 200 ? 'neispravan XML' : $status) . ').');
            return null;
        }
        $data['fetched'] = time();
        update_option(ADVENT_BORKO_WEATHER_OPTION, $data, false);
        return $data;
    }
}

if (!function_exists('advent_borko_weather_data')) {
    /** Spremljena prognoza; zastarjela se osvježava nakon slanja odgovora, a kad je nema, odmah. */
    function advent_borko_weather_data(): ?array
    {
        $stored = get_option(ADVENT_BORKO_WEATHER_OPTION);
        $data = is_array($stored) && is_array($stored['places'] ?? null) ? $stored : null;
        $is_fresh = $data !== null && (int) ($data['fetched'] ?? 0) > time() - ADVENT_BORKO_WEATHER_TTL;
        if ($is_fresh || get_transient(ADVENT_BORKO_WEATHER_LOCK)) {
            return $data;
        }
        set_transient(ADVENT_BORKO_WEATHER_LOCK, 1, 10 * MINUTE_IN_SECONDS); // i neuspjeh čeka 10 min do novog pokušaja

        if ($data === null) {
            return advent_borko_weather_refresh();
        }
        register_shutdown_function(static function (): void {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request(); // posjetitelj već ima odgovor, dohvat ide u pozadini
            }
            advent_borko_weather_refresh();
        });
        return $data;
    }
}

if (!function_exists('advent_borko_weather_find')) {
    /** Mjesto po imenu (bez obzira na kvačice; i "Zagreb" za Zagreb-Grič), ili null. */
    function advent_borko_weather_find(array $places, string $query): ?array
    {
        $key = advent_borko_weather_key($query);
        if ($key === '') {
            return null;
        }
        $key = ADVENT_BORKO_WEATHER_ALIASES[$key] ?? $key;
        if (isset($places[$key])) {
            return $places[$key];
        }
        foreach ($places as $place_key => $place) {
            if (str_starts_with($place_key, $key . ' ')) {
                return $place; // "split" => prva postaja tog imena
            }
        }
        return null;
    }
}

if (!function_exists('advent_borko_weather_days')) {
    /** @return list<string> datumi (Y-m-d) za "danas", "sutra", "YYYY-MM-DD" ili "sve" */
    function advent_borko_weather_days(string $when, array $available): array
    {
        $today = current_time('Y-m-d');
        $date = match (trim(mb_strtolower($when))) {
            'danas' => $today,
            'sutra' => wp_date('Y-m-d', strtotime($today . ' +1 day')),
            'sve'   => null,
            default => preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($when)) ? trim($when) : null,
        };
        $future = array_values(array_filter($available, static fn(string $day): bool => $day >= $today));
        return $date === null ? $future : array_values(array_intersect($future, [$date]));
    }
}

if (!function_exists('advent_borko_weather_weekday')) {
    function advent_borko_weather_weekday(string $date): string
    {
        $names = ['nedjelja', 'ponedjeljak', 'utorak', 'srijeda', 'četvrtak', 'petak', 'subota'];
        return $names[(int) (new DateTime($date))->format('w')];
    }
}

if (!function_exists('advent_borko_weather_tool')) {
    function advent_borko_weather_tool(): array
    {
        return [
            'name'        => ADVENT_BORKO_WEATHER_TOOL,
            'description' => 'Vremenska prognoza DHMZ-a za mjesto u Hrvatskoj, do 7 dana unaprijed: najniža i najviša '
                . 'temperatura, vrijeme po dijelovima dana (noć, jutro, poslijepodne, večer), oborina, snijeg i magla.',
            'inputSchema' => [
                'type'                 => 'object',
                'properties'           => [
                    'mjesto' => ['type' => 'string', 'description' => 'Ime mjesta u nominativu, npr. "Zagreb", "Rijeka", "Makarska"'],
                    'dan'    => ['type' => 'string', 'description' => '"danas", "sutra", datum "YYYY-MM-DD" ili "sve" za svih 7 dana'],
                ],
                'required'             => ['mjesto', 'dan'],
                'additionalProperties' => false,
            ],
            'strict'      => true,
        ];
    }
}

if (!function_exists('advent_borko_weather_used')) {
    /** Bilježi je li u ovom zahtjevu prognoza vraćena modelu (za liniju s izvorom u chatu). */
    function advent_borko_weather_used(?bool $set = null): bool
    {
        static $used = false;
        if ($set !== null) {
            $used = $set;
        }
        return $used;
    }
}

if (!function_exists('advent_borko_weather_tool_result')) {
    function advent_borko_weather_tool_result(array $input): string
    {
        $data = advent_borko_weather_data();
        $today = current_time('Y-m-d');
        if ($data === null) {
            return (string) wp_json_encode(['greska' => 'Prognoza DHMZ-a trenutno nije dostupna.'], JSON_UNESCAPED_UNICODE);
        }
        $place = advent_borko_weather_find($data['places'], (string) ($input['mjesto'] ?? ''));
        if ($place === null) {
            return (string) wp_json_encode(['greska' => 'Za to mjesto DHMZ nema prognozu. Pokušaj s najbližim većim mjestom.'], JSON_UNESCAPED_UNICODE);
        }
        $days = advent_borko_weather_days((string) ($input['dan'] ?? 'sve'), array_keys($place['days']));
        if (!$days) {
            return (string) wp_json_encode([
                'greska'        => 'Za taj dan prognoza još ne postoji (DHMZ prognozira do 7 dana unaprijed).',
                'dostupni_dani' => array_keys($place['days']),
            ], JSON_UNESCAPED_UNICODE);
        }

        advent_borko_weather_used(true);
        $forecast = [];
        foreach ($days as $day) {
            $forecast[] = ['datum' => $day, 'dan_u_tjednu' => advent_borko_weather_weekday($day)] + $place['days'][$day];
        }
        return (string) wp_json_encode([
            'izvor'  => 'DHMZ',
            'mjesto' => $place['name'],
            'danas'  => $today . ' (' . advent_borko_weather_weekday($today) . ', ' . current_time('H:i') . ')',
            'izmjena' => $data['updated'],
            'prognoza' => $forecast,
        ], JSON_UNESCAPED_UNICODE);
    }
}
