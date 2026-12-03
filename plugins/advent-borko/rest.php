<?php
/**
 * Borko - javni REST endpoint za razgovor: POST /wp-json/advent/v1/borko
 *
 * Tijelo: { post_id: int, messages: [{ role: "user"|"assistant", content: string }, ...] }
 * Odgovor: { success: true, data: { reply, items[] }, error: null } ili { success: false, data: null, error }
 *
 * Bez nonca: stranica je iza page cachea (WP Fastest Cache, Cloudflare), pa bi nonce zastario.
 * Zloupotrebu ograničavaju limiti po IP-u i dnevni limit za cijeli endpoint.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_MAX_MESSAGES = 12;          // 6 pitanja + 6 odgovora; starije poruke frontend odbacuje
const ADVENT_BORKO_MAX_USER_CHARS = 500;
const ADVENT_BORKO_MAX_ASSISTANT_CHARS = 1500;
const ADVENT_BORKO_IP_LIMIT = 15;              // pitanja po IP-u ...
const ADVENT_BORKO_IP_WINDOW = 10 * MINUTE_IN_SECONDS; // ... u ovom prozoru
const ADVENT_BORKO_DAILY_LIMIT = 5000;         // ukupno dnevno, gornja granica troška (filter advent_borko_daily_limit)

if (!function_exists('advent_borko_client_ip')) {
    function advent_borko_client_ip(): string
    {
        // Produkcija je iza Cloudflarea; bez restore-IP konfiguracije REMOTE_ADDR je adresa CF-a.
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        $ip = filter_var(trim((string) $ip), FILTER_VALIDATE_IP) ?: 'unknown';
        return (string) apply_filters('advent_borko_client_ip', $ip);
    }
}

if (!function_exists('advent_borko_hit_limit')) {
    /** Povećava brojač i vraća true kad je limit prekoračen. */
    function advent_borko_hit_limit(string $key, int $limit, int $window): bool
    {
        $bucket = 'advent_borko_rl_' . md5($key) . '_' . intdiv(time(), $window);
        $count = (int) get_transient($bucket) + 1;
        set_transient($bucket, $count, $window);
        return $count > $limit;
    }
}

if (!function_exists('advent_borko_validate_history')) {
    /** @return list<array{role:string,content:string}>|WP_Error */
    function advent_borko_validate_history($messages)
    {
        if (!is_array($messages) || $messages === [] || count($messages) > ADVENT_BORKO_MAX_MESSAGES) {
            return new WP_Error('borko_bad_request', 'Neispravan razgovor.', ['status' => 400]);
        }
        $history = [];
        foreach (array_values($messages) as $i => $message) {
            $expected = $i % 2 === 0 ? 'user' : 'assistant';
            $role = is_array($message) ? ($message['role'] ?? null) : null;
            $content = is_array($message) && is_string($message['content'] ?? null)
                ? trim(wp_strip_all_tags($message['content']))
                : '';
            $max = $expected === 'user' ? ADVENT_BORKO_MAX_USER_CHARS : ADVENT_BORKO_MAX_ASSISTANT_CHARS;
            if ($role !== $expected || $content === '' || mb_strlen($content) > $max) {
                return new WP_Error('borko_bad_request', 'Neispravan razgovor.', ['status' => 400]);
            }
            $history[] = ['role' => $role, 'content' => $content];
        }
        if (end($history)['role'] !== 'user') {
            return new WP_Error('borko_bad_request', 'Neispravan razgovor.', ['status' => 400]);
        }
        return $history;
    }
}

if (!function_exists('advent_borko_valid_post')) {
    function advent_borko_valid_post(int $post_id): bool
    {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'native' || !function_exists('get_field') || !get_field('advent_borko', $post_id)) {
            return false;
        }
        // Urednik može testirati Borka i na neobjavljenom postu (preview).
        return $post->post_status === 'publish' || current_user_can('edit_post', $post_id);
    }
}

if (!function_exists('advent_borko_rest_response')) {
    function advent_borko_rest_response(?array $data, ?WP_Error $error = null): WP_REST_Response
    {
        $status = $error ? (int) ($error->get_error_data()['status'] ?? 500) : 200;
        $response = new WP_REST_Response([
            'success' => $error === null,
            'data'    => $data,
            'error'   => $error ? ['code' => $error->get_error_code(), 'message' => $error->get_error_message()] : null,
        ], $status);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
}

if (!function_exists('advent_borko_rest_handle')) {
    function advent_borko_rest_handle(WP_REST_Request $request): WP_REST_Response
    {
        $post_id = (int) $request->get_param('post_id');
        if (!advent_borko_valid_post($post_id)) {
            return advent_borko_rest_response(null, new WP_Error('borko_not_found', 'Razgovor nije dostupan.', ['status' => 404]));
        }
        $history = advent_borko_validate_history($request->get_param('messages'));
        if (is_wp_error($history)) {
            return advent_borko_rest_response(null, $history);
        }

        $daily_limit = (int) apply_filters('advent_borko_daily_limit', ADVENT_BORKO_DAILY_LIMIT);
        if (advent_borko_hit_limit('ip:' . advent_borko_client_ip(), ADVENT_BORKO_IP_LIMIT, ADVENT_BORKO_IP_WINDOW)) {
            return advent_borko_rest_response(null, new WP_Error('borko_rate_limited', 'Previše pitanja u kratkom vremenu. Pokušaj ponovno za nekoliko minuta.', ['status' => 429]));
        }
        if (advent_borko_hit_limit('daily', $daily_limit, DAY_IN_SECONDS)) {
            error_log('[advent-borko] Dosegnut dnevni limit razgovora (' . $daily_limit . ').');
            return advent_borko_rest_response(null, new WP_Error('borko_busy', 'Borko je za danas odgovorio na sva pitanja. Vrati se sutra!', ['status' => 503]));
        }

        try {
            $result = advent_borko_reply($post_id, $history);
        } catch (\Throwable $e) {
            // Javni endpoint nikad ne vraća PHP grešku: zadnja mreža ispod advent_borko_reply.
            error_log('[advent-borko] Neočekivana greška ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $result = new WP_Error('borko_error', 'Borko trenutno ne može odgovoriti.', ['status' => 502]);
        }
        return is_wp_error($result) ? advent_borko_rest_response(null, $result) : advent_borko_rest_response($result);
    }
}

add_action('rest_api_init', static function (): void {
    register_rest_route('advent/v1', '/borko', [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => 'advent_borko_rest_handle',
        'permission_callback' => '__return_true', // javno; zaštita kroz validaciju i limite
        'args'                => [
            'post_id'  => ['required' => true, 'type' => 'integer', 'minimum' => 1],
            'messages' => ['required' => true, 'type' => 'array'],
        ],
    ]);
});
