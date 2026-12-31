<?php
/**
 * MCP playground: /mcp-playground/.
 *
 * A visitor picks a read-only tool, runs it, and reads the answer. The browser
 * talks only to this theme's own REST routes. A route answers from a recording
 * or sends the call to the public playground endpoint, and says which it did.
 * There is no fallback between the two: a live call that fails is shown as a
 * failure, never replaced by a recording.
 *
 * The endpoint serves four read-only tools against this demo site and nothing
 * else. It speaks JSON-RPC 2.0 (tools/list and tools/call), takes no
 * credentials, and answers only a request whose Origin is this site.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

/** The day the files in seeds/mcp-playground/recorded/ were captured. */
const VOYAGER_DEMO_MCP_RECORDED_AT = '2026-12-31';

/** Calls one address may make to this site's routes in a minute. */
const VOYAGER_DEMO_MCP_CALLS_PER_MINUTE = 12;

/** The abilities behind the sequence's two calls, as the audit log names them. */
const VOYAGER_DEMO_MCP_SEQUENCE_ABILITIES = ['voyager-orbit/list-posts', 'voyager-orbit/get-post'];

/**
 * The public playground endpoint, or '' to serve recordings.
 *
 * This one value decides the page's mode. It comes from the
 * VOYAGER_DEMO_MCP_ENDPOINT constant when that is defined (an empty constant
 * forces recordings), otherwise from the voyager_demo_mcp_endpoint option:
 *
 *     wp option update voyager_demo_mcp_endpoint <url>   live
 *     wp option delete voyager_demo_mcp_endpoint         recorded
 *
 * Never point it at the private MCP surface.
 */
function voyager_demo_mcp_endpoint(): string {
    $endpoint = defined('VOYAGER_DEMO_MCP_ENDPOINT')
        ? VOYAGER_DEMO_MCP_ENDPOINT
        : get_option('voyager_demo_mcp_endpoint', '');

    /**
     * Filters the public playground endpoint URL.
     *
     * @param string $endpoint Absolute URL, or '' to serve recordings.
     */
    $endpoint = apply_filters('voyager_demo_mcp_endpoint', is_string($endpoint) ? $endpoint : '');

    return is_string($endpoint) ? esc_url_raw(trim($endpoint), ['https', 'http']) : '';
}

/** 'live' when an endpoint is set, 'recorded' otherwise. */
function voyager_demo_mcp_mode(): string {
    return '' === voyager_demo_mcp_endpoint() ? 'recorded' : 'live';
}

/**
 * This site's origin, which the endpoint checks: scheme, host and any port.
 */
function voyager_demo_mcp_origin(): string {
    $parts = (array) wp_parse_url(home_url());

    return ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
}

/**
 * A recorded answer, or null when the file is missing or malformed.
 *
 * @return array<string, mixed>|null
 */
function voyager_demo_mcp_recording(string $name): ?array {
    $file = VOYAGER_DEMO_PATH . '/seeds/mcp-playground/recorded/' . $name . '.json';
    $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;

    return is_array($data) ? $data : null;
}

/**
 * Send one JSON-RPC request to the endpoint.
 *
 * @param array<string, mixed> $params
 * @return array{result: array<string, mixed>, ms: int}|\WP_Error The error's
 *         message is safe to show. Transport detail goes to the debug log.
 */
function voyager_demo_mcp_rpc(string $method, array $params = [], int $timeout = 12) {
    $body = ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method];
    if ([] !== $params) {
        $body['params'] = $params;
    }

    $started  = microtime(true);
    $response = wp_remote_post(voyager_demo_mcp_endpoint(), [
        'timeout'     => $timeout,
        'redirection' => 0,
        'headers'     => [
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
            'Origin'       => voyager_demo_mcp_origin(),
        ],
        'body'        => (string) wp_json_encode($body),
    ]);
    $ms = (int) round((microtime(true) - $started) * 1000);

    $fail = static fn (string $code, string $message, int $status = 502): \WP_Error
        => new \WP_Error('voyager_demo_mcp_' . $code, $message, ['status' => $status]);

    if (is_wp_error($response)) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('voyager-demo MCP playground: ' . $response->get_error_message()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }

        return $fail('unreachable', __('The endpoint did not answer.', 'voyager-demo'));
    }

    $code    = (int) wp_remote_retrieve_response_code($response);
    $payload = json_decode((string) wp_remote_retrieve_body($response), true);

    if (429 === $code) {
        // The endpoint counts by address, and every visitor's call leaves from
        // this server, so the limit is shared.
        return $fail('busy', __('The endpoint is at its limit for this minute, which all visitors share. Wait a minute and try again.', 'voyager-demo'), 429);
    }
    if (403 === $code) {
        return $fail('refused', __('The endpoint refused this site.', 'voyager-demo'));
    }
    if (503 === $code) {
        return $fail('off', __('The endpoint is switched off right now.', 'voyager-demo'));
    }
    if (is_array($payload) && isset($payload['error']['code'])) {
        return -32602 === (int) $payload['error']['code']
            ? $fail('rejected', __('The endpoint does not accept this request.', 'voyager-demo'), 400)
            : $fail('tool_failed', __('The tool failed while it ran.', 'voyager-demo'));
    }
    if (200 !== $code || ! is_array($payload) || ! is_array($payload['result'] ?? null)) {
        /* translators: %d: HTTP status code. */
        return $fail('unreadable', sprintf(__('The endpoint answered %d with something this page could not read.', 'voyager-demo'), $code));
    }

    return ['result' => $payload['result'], 'ms' => $ms];
}

/**
 * The endpoint's published tools by name, or null when it could not say.
 *
 * Live answers are kept for an hour, a failure for a minute, so a page view
 * rarely waits on the endpoint and never spends the shared limit.
 *
 * @return array<string, array<string, mixed>>|null
 */
function voyager_demo_mcp_published(): ?array {
    if ('recorded' === voyager_demo_mcp_mode()) {
        $result = voyager_demo_mcp_recording('tools-list');
    } else {
        $key    = 'voyager_demo_mcp_list_' . md5(voyager_demo_mcp_endpoint());
        $result = get_transient($key);

        if (! is_array($result)) {
            $answer = voyager_demo_mcp_rpc('tools/list', [], 4);
            $failed = is_wp_error($answer);
            $result = $failed ? ['failed' => true] : $answer['result'];
            set_transient($key, $result, $failed ? MINUTE_IN_SECONDS : HOUR_IN_SECONDS);
        }
    }

    if (! is_array($result) || ! is_array($result['tools'] ?? null)) {
        return null;
    }

    $tools = [];
    foreach ($result['tools'] as $tool) {
        $hints = is_array($tool) ? ($tool['annotations'] ?? null) : null;
        // The endpoint promises read-only tools. Hold it to that here too.
        if (is_array($hints) && true === ($hints['readOnlyHint'] ?? null) && false === ($hints['destructiveHint'] ?? null)) {
            $tools[(string) ($tool['name'] ?? '')] = $tool;
        }
    }

    return $tools;
}

/**
 * The tools this page offers. `published` is the endpoint's own entry, or null
 * when the endpoint could not be asked.
 *
 * @return list<array<string, mixed>>
 */
function voyager_demo_mcp_tools(): array {
    static $tools = null;

    if (null !== $tools) {
        return $tools;
    }

    $published = voyager_demo_mcp_published();
    $tools     = [];

    foreach ((array) include VOYAGER_DEMO_PATH . '/seeds/mcp-playground/tools.php' as $tool) {
        if (null === $published || isset($published[$tool['slug']])) {
            $tools[] = $tool + ['published' => $published[$tool['slug']] ?? null];
        }
    }

    return $tools;
}

/**
 * One offered tool by name, or null.
 *
 * @return array<string, mixed>|null
 */
function voyager_demo_mcp_tool(string $slug): ?array {
    foreach (voyager_demo_mcp_tools() as $tool) {
        if ($tool['slug'] === $slug) {
            return $tool;
        }
    }

    return null;
}

/**
 * The arguments to send: the tool's own, with a visitor's changes to the
 * fields it opens up. Anything else in the input is an error, not ignored.
 *
 * @param array<string, mixed> $tool
 * @param array<mixed>         $input
 * @return array<string, mixed>|\WP_Error
 */
function voyager_demo_mcp_arguments(array $tool, array $input) {
    $arguments = $tool['arguments'];

    foreach ($input as $name => $value) {
        $field = $tool['fields'][$name] ?? null;
        $valid = null !== $field && (is_string($value) || is_int($value));

        if ($valid && isset($field['options'])) {
            $valid = isset($field['options'][$value]);
            $value = is_int($arguments[$name]) ? (int) $value : (string) $value;
        } elseif ($valid) {
            $value = trim(wp_check_invalid_utf8((string) $value));
            $valid = '' !== $value && mb_strlen($value) <= $field['max'];
        }

        if (! $valid) {
            return new \WP_Error(
                'voyager_demo_mcp_bad_input',
                null === $field
                    ? __('This page does not send that argument.', 'voyager-demo')
                    /* translators: %s: field label. */
                    : sprintf(__('"%s" is empty, too long or not one of the choices.', 'voyager-demo'), $field['label']),
                ['status' => 400]
            );
        }

        $arguments[$name] = $value;
    }

    return $arguments;
}

/**
 * The tools/call parameters for a tool. `arguments` is left out when there are
 * none: an empty PHP array would go out as [] and not {}.
 *
 * @param array<string, mixed> $arguments
 * @return array<string, mixed>
 */
function voyager_demo_mcp_params(string $slug, array $arguments): array {
    return array_filter(['name' => $slug, 'arguments' => $arguments], static fn ($value): bool => [] !== $value);
}

/**
 * Call a tool on the endpoint and take the structured part of its answer.
 *
 * @param array<string, mixed> $arguments
 * @return array{result: array<string, mixed>, ms: int}|\WP_Error
 */
function voyager_demo_mcp_call(string $slug, array $arguments) {
    $answer = voyager_demo_mcp_rpc('tools/call', voyager_demo_mcp_params($slug, $arguments));

    if (is_wp_error($answer)) {
        return $answer;
    }

    $structured = $answer['result']['structuredContent'] ?? null;
    if (! empty($answer['result']['isError']) || ! is_array($structured)) {
        return new \WP_Error('voyager_demo_mcp_tool_failed', __('The tool failed while it ran.', 'voyager-demo'), ['status' => 502]);
    }

    return ['result' => $structured, 'ms' => $answer['ms']];
}

/**
 * The few values worth reading first, from the catalog's paths.
 *
 * @param array<string, string> $paths
 * @param array<string, mixed>  $result
 * @return list<array{label: string, value: string}>
 */
function voyager_demo_mcp_highlights(array $paths, array $result): array {
    $rows = [];

    foreach ($paths + [__('The tool says', 'voyager-demo') => 'error'] as $label => $path) {
        $values = [$result['data'] ?? null];

        foreach (explode('.', $path) as $key) {
            $next = [];
            foreach ($values as $value) {
                if (is_array($value)) {
                    array_push($next, ...('*' === $key ? array_values($value) : [$value[$key] ?? null]));
                }
            }
            $values = $next;
        }

        $values = array_filter($values, static fn ($value): bool => is_scalar($value) && '' !== $value);
        if ([] !== $values) {
            $rows[] = [
                'label' => $label,
                'value' => implode(', ', array_map(static fn ($value): string => is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value, $values)),
            ];
        }
    }

    return $rows;
}

/**
 * Count calls against this address's minute. True when it is over.
 *
 * Fixed one-minute buckets on a hash of the address: enough to keep a public
 * route from being used as a free proxy.
 */
function voyager_demo_mcp_rate_limit_exceeded(int $calls = 1): bool {
    $address = sanitize_text_field(wp_unslash((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
    $bucket  = 'voyager_demo_mcp_rl_' . md5($address . '|' . gmdate('Y-m-d H:i'));
    $used    = (int) get_transient($bucket);

    if ($used + $calls > VOYAGER_DEMO_MCP_CALLS_PER_MINUTE) {
        return true;
    }

    set_transient($bucket, $used + $calls, 2 * MINUTE_IN_SECONDS);

    return false;
}

function voyager_demo_mcp_rate_limit_error(): \WP_Error {
    return new \WP_Error(
        'voyager_demo_mcp_rate_limited',
        __('That is a lot of calls. Wait a minute and try again.', 'voyager-demo'),
        ['status' => 429]
    );
}

function voyager_demo_mcp_missing_recording(): \WP_Error {
    return new \WP_Error(
        'voyager_demo_mcp_missing_recording',
        __('The recording for this call is missing.', 'voyager-demo'),
        ['status' => 500]
    );
}

/**
 * Register the two routes. Both are public: the page is for anyone. Only an
 * offered tool can be named, only its open fields can be set, and the endpoint
 * serves nothing that writes.
 */
function voyager_demo_register_mcp_routes(): void {
    register_rest_route('voyager-demo/v1', '/mcp-playground', [
        'methods'             => 'POST',
        'callback'            => 'voyager_demo_mcp_rest_call',
        'permission_callback' => '__return_true',
        'args'                => [
            'tool'  => ['required' => true, 'type' => 'string'],
            'input' => ['type' => 'object', 'default' => []],
        ],
    ]);

    register_rest_route('voyager-demo/v1', '/mcp-playground/sequence', [
        'methods'             => 'POST',
        'callback'            => 'voyager_demo_mcp_rest_sequence',
        'permission_callback' => '__return_true',
    ]);
}
add_action('rest_api_init', 'voyager_demo_register_mcp_routes');

/**
 * Run one tool, or return its recording.
 *
 * @return \WP_REST_Response|\WP_Error
 */
function voyager_demo_mcp_rest_call(\WP_REST_Request $request) {
    if (voyager_demo_mcp_rate_limit_exceeded()) {
        return voyager_demo_mcp_rate_limit_error();
    }

    $tool = voyager_demo_mcp_tool((string) $request->get_param('tool'));
    if (null === $tool) {
        return new \WP_Error('voyager_demo_mcp_unknown_tool', __('This page does not offer that tool.', 'voyager-demo'), ['status' => 400]);
    }

    $mode = voyager_demo_mcp_mode();

    if ('live' === $mode) {
        $arguments = voyager_demo_mcp_arguments($tool, (array) $request->get_param('input'));
        if (is_wp_error($arguments)) {
            return $arguments;
        }

        $answer = voyager_demo_mcp_call($tool['slug'], $arguments);
        if (is_wp_error($answer)) {
            return $answer;
        }
    } else {
        $answer = ['result' => voyager_demo_mcp_recording($tool['slug']), 'ms' => null];
        if (null === $answer['result']) {
            return voyager_demo_mcp_missing_recording();
        }
    }

    return rest_ensure_response([
        'mode'        => $mode,
        'tool'        => $tool['slug'],
        'result'      => $answer['result'],
        'highlights'  => voyager_demo_mcp_highlights($tool['highlights'], $answer['result']),
        'upstream_ms' => $answer['ms'],
    ]);
}

/**
 * This site's audit log rows for the sequence's two abilities since a moment,
 * newest first, or null when Orbit's log is not here to read.
 *
 * Read from Orbit directly, not through the endpoint, so the log is a second
 * witness. Only the columns named here leave the server.
 *
 * @return list<array<string, mixed>>|null
 */
function voyager_demo_mcp_log_rows(string $since): ?array {
    $class = '\Voyager\Orbit\Modules\Audit\AuditLog';

    if (! class_exists($class) || ! method_exists($class, 'query')) {
        return null;
    }

    $rows = [];
    foreach (VOYAGER_DEMO_MCP_SEQUENCE_ABILITIES as $ability) {
        try {
            $found = $class::instance()->query(['tool' => $ability, 'since' => $since], 1, 1);
        } catch (\Throwable) {
            return null;
        }

        foreach ($found['rows'] ?? [] as $row) {
            $rows[] = array_intersect_key($row, array_flip(['id', 'occurred_at', 'tool', 'tier', 'status']));
        }
    }

    usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

    return $rows;
}

/**
 * The sequence: find the page changed last, open it by the ID that came back,
 * then look in this site's own audit log for both calls.
 *
 * @return \WP_REST_Response|\WP_Error
 */
function voyager_demo_mcp_rest_sequence() {
    if (voyager_demo_mcp_rate_limit_exceeded(2)) {
        return voyager_demo_mcp_rate_limit_error();
    }

    $mode      = voyager_demo_mcp_mode();
    $list_args = ['post_type' => 'page', 'per_page' => 1, 'orderby' => 'modified', 'order' => 'DESC'];

    if ('live' === $mode) {
        $since = gmdate('Y-m-d H:i:s');
        $list  = voyager_demo_mcp_call('wp_list_posts', $list_args);
        if (is_wp_error($list)) {
            return $list;
        }

        $id = (int) ($list['result']['data']['posts'][0]['ID'] ?? 0);
        if ($id < 1) {
            return new \WP_Error('voyager_demo_mcp_no_page', __('The first call found no page to open.', 'voyager-demo'), ['status' => 502]);
        }

        $get = voyager_demo_mcp_call('wp_get_post', ['post_id' => $id]);
        if (is_wp_error($get)) {
            return $get;
        }

        $list = $list['result'];
        $get  = $get['result'];
        $log  = voyager_demo_mcp_log_rows($since);
    } else {
        $recording = voyager_demo_mcp_recording('sequence');
        if (null === $recording) {
            return voyager_demo_mcp_missing_recording();
        }

        ['list' => $list, 'get' => $get, 'log' => $log] = $recording;
        $id = (int) $list['data']['posts'][0]['ID'];
    }

    $found  = $list['data']['posts'][0];
    $opened = $get['data'] ?? [];
    $logged = array_column(array_filter($log ?? [], static fn (array $row): bool => 'success' === $row['status']), 'tool');
    $same   = $id === (int) ($opened['post_id'] ?? 0) && ($found['title'] ?? null) === ($opened['title'] ?? '');
    $agree  = $same && [] === array_diff(VOYAGER_DEMO_MCP_SEQUENCE_ABILITIES, $logged);

    if ($agree) {
        $verdict = __('All three agree: the same page both times, and a log entry for each call.', 'voyager-demo');
    } elseif (! $same) {
        $verdict = __('The two calls do not describe the same page. It may have changed between them.', 'voyager-demo');
    } elseif (null === $log) {
        $verdict = __('The two calls agree. This site\'s audit log could not be read, so the third check did not run.', 'voyager-demo');
    } else {
        $verdict = __('The two calls agree, but this site\'s audit log does not show both of them.', 'voyager-demo');
    }

    return rest_ensure_response([
        'mode'    => $mode,
        'agree'   => $agree,
        'verdict' => $verdict,
        'steps'   => [
            [
                'title'  => __('1. Ask for the page changed last', 'voyager-demo'),
                'source' => 'wp_list_posts',
                /* translators: 1: page title, 2: page ID. */
                'found'  => sprintf(__('"%1$s", ID %2$d', 'voyager-demo'), $found['title'] ?? '', $id),
                'raw'    => $list,
            ],
            [
                'title'  => __('2. Open that page by its ID', 'voyager-demo'),
                'source' => 'wp_get_post',
                /* translators: 1: page title, 2: page address. */
                'found'  => sprintf(__('"%1$s", at %2$s', 'voyager-demo'), $opened['title'] ?? '', $opened['permalink'] ?? ''),
                'raw'    => $get,
            ],
            [
                'title'  => __('3. Look for both calls in the site\'s audit log', 'voyager-demo'),
                'source' => __('Orbit audit log, read by this site', 'voyager-demo'),
                'found'  => null === $log
                    ? __('The log could not be read.', 'voyager-demo')
                    /* translators: %d: number of log entries. */
                    : sprintf(_n('%d matching entry', '%d matching entries', count($log), 'voyager-demo'), count($log)),
                'raw'    => $log,
            ],
        ],
    ]);
}

/**
 * Register the view module. Plain ESM through core's import map, no build step.
 * Versioned by file time, like custom.css.
 */
function voyager_demo_register_mcp_script_module(): void {
    wp_register_script_module(
        'voyager-demo/mcp-playground',
        VOYAGER_DEMO_URI . '/assets/js/mcp-playground.js',
        ['@wordpress/interactivity'],
        (string) filemtime(VOYAGER_DEMO_PATH . '/assets/js/mcp-playground.js')
    );
}
add_action('init', 'voyager_demo_register_mcp_script_module');

/**
 * Give the page its starting state and enqueue the module. Called from the
 * pattern, so other pages carry none of it.
 *
 * @param list<array<string, mixed>> $tools
 */
function voyager_demo_mcp_playground_boot(array $tools): void {
    wp_interactivity_state('voyager-demo/mcp-playground', [
        'selected'        => $tools[0]['slug'],
        'status'          => 'idle',
        'response'        => '',
        'highlights'      => [],
        'error'           => '',
        'latency'         => '',
        // Empty objects must stay objects in the page's JSON.
        'arguments'       => array_map(static fn (array $args): object => (object) $args, array_column($tools, 'arguments', 'slug')),
        'changed'         => (object) [],
        'sequenceStatus'  => 'idle',
        'sequenceSteps'   => [],
        'sequenceVerdict' => '',
        'sequenceError'   => '',
        'endpoint'        => rest_url('voyager-demo/v1/mcp-playground'),
        'runLabel'        => __('Run this call', 'voyager-demo'),
        'sequenceLabel'   => __('Run all three steps', 'voyager-demo'),
        'callingLabel'    => __('Calling…', 'voyager-demo'),
        /* translators: %1$s: round-trip milliseconds. */
        'recordedLatency' => __('Recorded answer. %1$s ms to fetch it from this site.', 'voyager-demo'),
        /* translators: 1: upstream milliseconds, 2: round-trip milliseconds. */
        'liveLatency'     => __('Live answer. %1$s ms at the endpoint, %2$s ms in all.', 'voyager-demo'),
        'failedLabel'     => __('Call failed:', 'voyager-demo'),
    ]);

    wp_enqueue_script_module('voyager-demo/mcp-playground');
}
