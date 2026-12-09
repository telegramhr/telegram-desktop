<?php
/**
 * Plugin Name: Telegram Sentry
 * Description: Minimal Sentry error tracking without SDK. Uses native PHP error handlers and Sentry HTTP API.
 * Version: 1.1.0
 * Author: Telegram Media Grupa
 * Author URI: https://telegram.hr
 * License: Proprietary
 */

if (!defined('ABSPATH')) {
    return;
}

final class Telegram_Sentry {

    private const MAX_EVENTS_PER_REQUEST = 10;
    // The same error (message, file, line) is sent at most once per this many
    // seconds across all requests. Shared through the Redis object cache.
    private const DEDUP_TTL = 300;

    private static ?self $instance = null;

    private string $dsn;
    private string $dsn_key;
    private string $project_id;
    private string $envelope_url;
    private int $error_mask;
    private int $event_count = 0;
    /** @var callable|null */
    private $previous_error_handler = null;
    /** @var callable|null */
    private $previous_exception_handler = null;

    /**
     * Fatal error types that set_error_handler cannot catch.
     * Used exclusively by shutdown handler to avoid double-reporting.
     */
    private const FATAL_ERRORS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

    public static function init(): void {
        if (self::$instance !== null) {
            return;
        }

        // SENTRY_DSN in wp-config.php overrides everything. Defining it as ''
        // switches the plugin off (kill switch).
        if (defined('SENTRY_DSN')) {
            $dsn = (string) SENTRY_DSN;
        } else {
            $dsn = getenv('SENTRY_DSN') ?: self::default_dsn();
        }
        if ($dsn === '') {
            return;
        }

        if (PHP_SAPI === 'cli' || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return;
        }

        $parsed = self::parse_dsn($dsn);
        if ($parsed === null) {
            return;
        }

        self::$instance = new self($parsed);
    }

    /**
     * Client keys on project 9 (public, like the PWA keys). The dev key is
     * used on dev.telegram.hr and on local or development installs, the
     * production key everywhere else.
     */
    private const DSN_DEV = 'https://724d4726b5a9d1689eca8116838592b7@sentry.smartcode.rocks/9';
    private const DSN_PRODUCTION = 'https://2ff91206c6edfc0a760c633f05c259c0@sentry.smartcode.rocks/9';

    private static function default_dsn(): string {
        $home = defined('WP_HOME') ? (string) WP_HOME : '';
        if ($home === '' && function_exists('get_option')) {
            $home = (string) get_option('home');
        }
        $type = function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production';

        if (strpos($home, '//dev.') !== false || in_array($type, ['local', 'development'], true)) {
            return self::DSN_DEV;
        }
        return self::DSN_PRODUCTION;
    }

    private static function parse_dsn(string $dsn): ?array {
        $parts = parse_url($dsn);
        if (!$parts || empty($parts['scheme']) || empty($parts['host']) || empty($parts['user']) || empty($parts['path'])) {
            return null;
        }

        $project_id = ltrim($parts['path'], '/');
        if (!is_numeric($project_id)) {
            return null;
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $base_url = $parts['scheme'] . '://' . $parts['host'] . $port;

        return [
            'dsn'          => $dsn,
            'key'          => $parts['user'],
            'project_id'   => $project_id,
            'envelope_url' => $base_url . '/api/' . $project_id . '/envelope/',
        ];
    }

    private function __construct(array $config) {
        $this->dsn          = $config['dsn'];
        $this->dsn_key      = $config['key'];
        $this->project_id   = $config['project_id'];
        $this->envelope_url = $config['envelope_url'];

        $this->error_mask = E_ERROR | E_WARNING | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR
                          | E_USER_ERROR | E_USER_WARNING | E_RECOVERABLE_ERROR;

        $this->previous_error_handler = set_error_handler([$this, 'handle_error']);
        $this->previous_exception_handler = set_exception_handler([$this, 'handle_exception']);
        register_shutdown_function([$this, 'handle_shutdown']);
    }

    public function handle_error(int $errno, string $errstr, string $errfile = '', int $errline = 0): bool {
        try {
            if (!($errno & $this->error_mask)) {
                if ($this->previous_error_handler) {
                    return call_user_func($this->previous_error_handler, $errno, $errstr, $errfile, $errline);
                }
                return false;
            }

            $this->send_event(
                $this->build_event(
                    $errstr,
                    $this->error_level($errno),
                    $errfile,
                    $errline,
                    $this->build_stacktrace_from_backtrace(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)),
                    $this->error_type_name($errno)
                )
            );
        } catch (\Throwable $e) {
            // Silently ignore - never break the site.
        }

        if ($this->previous_error_handler) {
            return call_user_func($this->previous_error_handler, $errno, $errstr, $errfile, $errline);
        }

        return false;
    }

    public function handle_exception(\Throwable $exception): void {
        try {
            $frames = [];
            foreach ($exception->getTrace() as $frame) {
                $frames[] = [
                    'filename' => $frame['file'] ?? '(unknown)',
                    'lineno'   => $frame['line'] ?? 0,
                    'function' => $frame['function'] ?? '(unknown)',
                ];
            }

            // Reverse: Sentry expects bottom-up (entry point first, crash site last).
            // getTrace() returns top-down, so reverse and then append the throw site.
            $frames = array_reverse($frames);
            $frames[] = [
                'filename' => $exception->getFile(),
                'lineno'   => $exception->getLine(),
                'function' => '(main)',
            ];

            $this->send_event(
                $this->build_event(
                    get_class($exception) . ': ' . $exception->getMessage(),
                    'error',
                    $exception->getFile(),
                    $exception->getLine(),
                    $frames,
                    get_class($exception)
                )
            );
        } catch (\Throwable $e) {
            // Silently ignore.
        }

        if ($this->previous_exception_handler) {
            call_user_func($this->previous_exception_handler, $exception);
        }
    }

    public function handle_shutdown(): void {
        try {
            $error = error_get_last();
            if ($error === null) {
                return;
            }
            if (!($error['type'] & self::FATAL_ERRORS)) {
                return;
            }

            $this->send_event(
                $this->build_event(
                    $error['message'],
                    $this->error_level($error['type']),
                    $error['file'],
                    $error['line'],
                    [
                        [
                            'filename' => $error['file'],
                            'lineno'   => $error['line'],
                            'function' => '(main)',
                        ],
                    ],
                    $this->error_type_name($error['type'])
                ),
                true // blocking - fatal shutdown must complete before process exits
            );
        } catch (\Throwable $e) {
            // Silently ignore.
        }
    }

    private function build_event(string $message, string $level, string $file, int $line, array $frames, string $exception_type = 'Error'): array {
        $event_id = function_exists('wp_generate_uuid4')
            ? str_replace('-', '', wp_generate_uuid4())
            : bin2hex(random_bytes(16));

        $request_url = '';
        if (!empty($_SERVER['REQUEST_URI'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'unknown';
            if (function_exists('sanitize_text_field')) {
                $host = sanitize_text_field($host);
            }
            $request_url = $scheme . '://' . $host . $_SERVER['REQUEST_URI'];
        }

        global $wp_version;

        // Determine environment.
        $environment = 'production';
        if (function_exists('wp_get_environment_type')) {
            $environment = wp_get_environment_type();
        }
        $env_override = getenv('SENTRY_ENVIRONMENT');
        if ($env_override !== false && $env_override !== '') {
            $environment = $env_override;
        }

        $event = [
            'event_id'    => $event_id,
            'timestamp'   => gmdate('Y-m-d\TH:i:s\Z'),
            'platform'    => 'php',
            'level'       => $level,
            'environment' => $environment,
            'server_name' => gethostname() ?: 'unknown',
            'message'     => [
                'formatted' => $message,
            ],
            'tags' => [
                'php_version' => PHP_VERSION,
                'wp_version'  => $wp_version ?? 'unknown',
            ],
            'request' => [
                'url'    => $request_url,
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            ],
            'exception' => [
                'values' => [
                    [
                        'type'  => $exception_type,
                        'value' => $message,
                        'stacktrace' => [
                            'frames' => $frames,
                        ],
                    ],
                ],
            ],
        ];

        if (defined('SENTRY_RELEASE')) {
            $event['release'] = SENTRY_RELEASE;
        }

        return $event;
    }

    private function send_event(array $event, bool $blocking = false): void {
        if ($this->event_count >= self::MAX_EVENTS_PER_REQUEST) {
            return;
        }
        if ($this->is_duplicate($event)) {
            return;
        }
        $this->event_count++;

        $json_encode = function_exists('wp_json_encode') ? 'wp_json_encode' : 'json_encode';

        // Use raw DSN in envelope header (no /api/ segment).
        $header = $json_encode([
            'event_id' => $event['event_id'],
            'dsn'      => $this->dsn,
            'sdk'      => ['name' => 'telegram-sentry', 'version' => '1.1.0'],
            'sent_at'  => gmdate('Y-m-d\TH:i:s\Z'),
        ]);

        $item_header = $json_encode([
            'type' => 'event',
        ]);

        $payload = $json_encode($event);

        $envelope = $header . "\n" . $item_header . "\n" . $payload;

        if (!function_exists('wp_remote_post')) {
            // Fallback: use raw cURL when WP HTTP API is unavailable (early fatal).
            $this->send_raw_curl($envelope, $blocking);
            return;
        }

        wp_remote_post($this->envelope_url, [
            'headers'  => [
                'Content-Type'  => 'application/x-sentry-envelope',
                'X-Sentry-Auth' => sprintf(
                    'Sentry sentry_version=7, sentry_client=telegram-sentry/1.1.0, sentry_key=%s',
                    $this->dsn_key
                ),
            ],
            'body'     => $envelope,
            'timeout'  => $blocking ? 2 : 0.5,
            'blocking' => $blocking,
        ]);
    }

    /**
     * wp_cache_add() only succeeds when the key is not stored yet, so the first
     * request reports the error and the others skip it until the key expires.
     */
    private function is_duplicate(array $event): bool {
        if (!function_exists('wp_cache_add')) {
            return false;
        }
        $frames = $event['exception']['values'][0]['stacktrace']['frames'] ?? [];
        $top    = end($frames) ?: [];
        $key    = md5(($event['message']['formatted'] ?? '') . '|' . ($top['filename'] ?? '') . '|' . ($top['lineno'] ?? ''));
        return !wp_cache_add($key, 1, 'telegram_sentry', self::DEDUP_TTL);
    }

    /**
     * Raw cURL fallback for when wp_remote_post is unavailable (early fatal errors).
     */
    private function send_raw_curl(string $envelope, bool $blocking): void {
        if (!function_exists('curl_init')) {
            return;
        }

        $ch = curl_init($this->envelope_url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $envelope,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $blocking ? 2 : 1,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-sentry-envelope',
                sprintf(
                    'X-Sentry-Auth: Sentry sentry_version=7, sentry_client=telegram-sentry/1.1.0, sentry_key=%s',
                    $this->dsn_key
                ),
            ],
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    private function error_level(int $errno): string {
        return match ($errno) {
            E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE => 'fatal',
            E_USER_ERROR, E_RECOVERABLE_ERROR               => 'error',
            E_WARNING, E_USER_WARNING                        => 'warning',
            default                                          => 'error',
        };
    }

    /**
     * Map PHP error constants to readable type names.
     */
    private function error_type_name(int $errno): string {
        return match ($errno) {
            E_ERROR          => 'E_ERROR',
            E_WARNING        => 'E_WARNING',
            E_PARSE          => 'E_PARSE',
            E_NOTICE         => 'E_NOTICE',
            E_CORE_ERROR     => 'E_CORE_ERROR',
            E_COMPILE_ERROR  => 'E_COMPILE_ERROR',
            E_USER_ERROR     => 'E_USER_ERROR',
            E_USER_WARNING   => 'E_USER_WARNING',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            default          => 'PHP Error (' . $errno . ')',
        };
    }

    private function build_stacktrace_from_backtrace(array $backtrace): array {
        $frames = [];
        // Sentry expects frames in caller-first (reversed) order, but we build bottom-up.
        foreach (array_reverse($backtrace) as $frame) {
            // Skip internal handler frames.
            if (isset($frame['class']) && $frame['class'] === self::class) {
                continue;
            }
            $frames[] = [
                'filename' => $frame['file'] ?? '(unknown)',
                'lineno'   => $frame['line'] ?? 0,
                'function' => isset($frame['class'])
                    ? $frame['class'] . $frame['type'] . $frame['function']
                    : ($frame['function'] ?? '(unknown)'),
            ];
        }
        return $frames;
    }
}

Telegram_Sentry::init();
