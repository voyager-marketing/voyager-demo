<?php
/**
 * The suite showcase: the map on the front page, a page for each part, the
 * block and pattern bench, the workflow visualizer, the ability explorer,
 * and the preview route the bench loads.
 *
 * Every count, version and list on these pages is read from the running
 * site. The words live in seeds/suite.php and seeds/workflows.php.
 *
 * Interactive markup follows assets/js/mcp-playground.js: the first paint is
 * rendered here, complete and readable without scripts, and
 * assets/js/suite.js takes over from there.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

const VOYAGER_DEMO_SUITE_STORE = 'voyager-demo/suite';

/** Which part registers the abilities in each namespace. */
const VOYAGER_DEMO_ABILITY_OWNERS = [
    'voyager-orbit'   => 'orbit',
    'voyager-content' => 'ai',
    'voyager-client'  => 'ai',
    'voyager-theme'   => 'ai',
    'pseo'            => 'ai',
    'chat'            => 'ai',
    'gsc'             => 'ai',
    'voyager-blocks'  => 'blocks',
];

/**
 * @return array<string, array<string, mixed>>
 */
function voyager_demo_suite_parts(): array {
    static $parts = null;

    return $parts ??= require VOYAGER_DEMO_PATH . '/seeds/suite.php';
}

/**
 * The installed version of a part, or '' when it is not on this site.
 */
function voyager_demo_part_version(string $part): string {
    $file = (string) (voyager_demo_suite_parts()[$part]['file'] ?? '');

    if ('theme' === $file) {
        return (string) (wp_get_theme(get_template())->get('Version') ?: '');
    }

    $path = WP_PLUGIN_DIR . '/' . $file;

    return is_readable($path)
        ? (string) (get_file_data($path, ['version' => 'Version'])['version'] ?? '')
        : '';
}

/**
 * Registered abilities, grouped by the part that owns them. Anything that is
 * not one of ours (core, Rank Math, the MCP adapter) is under 'other'.
 *
 * @return array<string, list<\WP_Ability>>
 */
function voyager_demo_abilities_by_part(): array {
    static $by_part = null;

    if (null !== $by_part) {
        return $by_part;
    }

    $by_part = [];
    foreach (function_exists('wp_get_abilities') ? wp_get_abilities() : [] as $ability) {
        $namespace             = explode('/', $ability->get_name())[0];
        $owner                 = VOYAGER_DEMO_ABILITY_OWNERS[$namespace] ?? 'other';
        $by_part[$owner][] = $ability;
    }

    return $by_part;
}

/**
 * Top-level Voyager blocks (a child block is listed with its parent).
 *
 * @return array<string, \WP_Block_Type>
 */
function voyager_demo_suite_blocks(): array {
    return array_filter(
        \WP_Block_Type_Registry::get_instance()->get_all_registered(),
        static fn ($block): bool => str_starts_with($block->name, 'voyager/') && ! $block->parent && ! $block->ancestor
    );
}

/**
 * Patterns the gallery shows: the suite's own, minus this site's pages.
 *
 * @return array<string, array<string, mixed>>
 */
function voyager_demo_suite_patterns(): array {
    $patterns = [];
    foreach (\WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern) {
        // ai-generated-meta fills in on a generated post, so on its own it is empty.
        if (preg_match('~^voyager(-open)?/(?!ai-generated-meta$)~', (string) $pattern['name'])) {
            $patterns[$pattern['name']] = $pattern;
        }
    }

    return $patterns;
}

/**
 * Tokens without the older names that theme.json keeps for the pattern library.
 *
 * @param list<array{name?: string}> $tokens
 * @return list<array<string, mixed>>
 */
function voyager_demo_own_tokens(array $tokens): array {
    return array_values(array_filter($tokens, static fn (array $token): bool => ! str_ends_with((string) ($token['name'] ?? ''), '(alias)')));
}

/**
 * Live facts about a part, as number => noun pairs.
 *
 * @return list<array{0: int, 1: string}>
 */
function voyager_demo_part_facts(string $part): array {
    $abilities = count(voyager_demo_abilities_by_part()[$part] ?? []);
    $facts     = [];

    switch ($part) {
        case 'blocks':
            $facts[] = [count(voyager_demo_suite_blocks()), 'blocks'];
            $facts[] = [count(voyager_demo_suite_patterns()), 'patterns'];
            $facts[] = [count(voyager_demo_binding_sources()), 'binding sources'];
            break;
        case 'core':
            $facts[] = [count(voyager_demo_core_types()), 'content types on'];
            $facts[] = [array_sum(array_map('count', voyager_demo_core_fields())), 'fields a block can show'];
            break;
        case 'theme':
            $settings = wp_get_global_settings();
            $facts[]  = [count($settings['color']['palette']['theme'] ?? []), 'color tokens'];
            $facts[]  = [count(voyager_demo_own_tokens($settings['typography']['fontSizes']['theme'] ?? [])), 'type sizes'];
            $facts[]  = [count(voyager_demo_own_tokens($settings['spacing']['spacingSizes']['theme'] ?? [])), 'spacing steps'];
            break;
    }

    if ($abilities > 0) {
        $facts[] = [$abilities, 'abilities'];
    }

    return array_values(array_filter($facts, static fn (array $fact): bool => $fact[0] > 0));
}

/**
 * Voyager's own binding sources (core's are left out).
 *
 * @return array<string, string> Name to label.
 */
function voyager_demo_binding_sources(): array {
    $sources = [];
    foreach (\WP_Block_Bindings_Registry::get_instance()->get_all_registered() as $source) {
        if (str_starts_with($source->name, 'voyager/')) {
            $sources[$source->name] = (string) $source->label;
        }
    }
    ksort($sources);

    return $sources;
}

/**
 * A core paragraph bound to a source: the markup, ready to render or to show.
 *
 * @param array<string, string> $args
 */
function voyager_demo_bound_paragraph(string $source, array $args): string {
    $attrs = wp_json_encode(
        ['metadata' => ['bindings' => ['content' => ['source' => $source, 'args' => $args]]]],
        JSON_UNESCAPED_SLASHES
    );

    return "<!-- wp:paragraph {$attrs} -->\n<p></p>\n<!-- /wp:paragraph -->";
}

/** Which visitor the personalized page pretends to be. 0 is the real one. */
function voyager_demo_visitor(): int {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks a sample line, changes nothing.
    return min(99, absint(is_scalar($_GET['visitor'] ?? null) ? $_GET['visitor'] : 0));
}

/**
 * Draw the A/B lines for the pretend visitor, through Blocks' own filter.
 *
 * @param list<string> $variants
 */
function voyager_demo_visitor_variant(string $value, array $variants, string $test_id): string {
    $visitor = voyager_demo_visitor();
    if (0 === $visitor || ! str_starts_with($test_id, 'demo-') || ! $variants) {
        return $value;
    }

    // Step through the headlines, and through the buttons a third as fast, so
    // the first nine visitors see every pairing once.
    $step = 'demo-button' === $test_id ? intdiv($visitor - 1, 3) + $visitor : $visitor;

    return $variants[$step % count($variants)];
}
add_filter('voyager_ab_test_value', 'voyager_demo_visitor_variant', 10, 3);

/** Pages whose lines depend on the visitor or the clock are never cached. */
function voyager_demo_no_page_cache(): void {
    if (is_page(['personalization-demo', 'block-bindings'])) {
        defined('DONOTCACHEPAGE') || define('DONOTCACHEPAGE', true);
        nocache_headers();
    }
}
add_action('template_redirect', 'voyager_demo_no_page_cache', 5);

/**
 * Every Voyager binding source, with the state and fields Blocks reports.
 *
 * Blocks 2.46 and later keep an inventory (inc/binding-registry.php). A source
 * outside it, or an older Blocks, is listed by its label alone.
 *
 * @return list<array{name: string, label: string, text: string, ready: bool, fields: array<string, string>}>
 */
function voyager_demo_binding_inventory(): array {
    $known    = [];
    $registry = '\\VoyagerBlocks\\BindingRegistry\\';
    if (function_exists($registry . 'get_sources') && function_exists($registry . 'resolve_availability')) {
        foreach (($registry . 'get_sources')() as $source) {
            $known[$source['name']] = $source;
        }
    }

    $list = [];
    foreach (voyager_demo_binding_sources() as $name => $label) {
        $source = $known[$name] ?? null;
        $state  = $source ? ($registry . 'resolve_availability')($source) : ['available' => true, 'reason' => ''];
        $fields = $source && function_exists($registry . 'resolve_fields')
            ? array_column(($registry . 'resolve_fields')($source, (bool) $state['available']), 'label', 'key')
            : [];
        $text   = VOYAGER_DEMO_BINDING_TEXT[$name] ?? (string) ($source['description'] ?? '');

        $list[] = [
            'name'   => $name,
            'label'  => str_replace('Voyager ', '', $label),
            'text'   => $text,
            'ready'  => (bool) $state['available'],
            'fields' => $fields,
        ];
    }

    return $list;
}

/** What each source is for, in a visitor's words. */
const VOYAGER_DEMO_BINDING_TEXT = [
    'voyager/ab-test'        => 'Shows one of several lines, and keeps showing a visitor the same one.',
    'voyager/ai-content'     => 'Text written by an ability, from a prompt in the block.',
    'voyager/airtable'       => 'Fields from a record in a connected Airtable base.',
    'voyager/analytics'      => 'Traffic and search numbers for the last 30 days.',
    'voyager/conditional'    => 'Picks between two lines by the hour, the day, the month or who is looking.',
    'voyager/contextual-cta' => 'A call to action that matches the page it sits on.',
    'voyager/geo'            => 'The visitor\'s city and region, when the host passes it along.',
    'voyager/meta'           => 'Any custom field on the current post.',
    'voyager/notion'         => 'Fields from the Notion page behind a post.',
    'voyager/orbit'          => 'Totals that Orbit keeps, such as leads and abilities.',
    'voyager/post-meta-text' => 'The fields Core adds to its content types.',
    'voyager/pulse'          => 'Counts this site keeps about itself. This theme adds it.',
    'voyager/site-data'      => 'Company name, phone, address, hours and profiles, entered once in Settings.',
];

/**
 * Core's content types that are switched on here.
 *
 * @return array<string, \WP_Post_Type>
 */
function voyager_demo_core_types(): array {
    $types = [];
    foreach (['services', 'portfolio', 'team', 'testimonials', 'service_area', 'industry_page', 'neighborhood'] as $slug) {
        $type = get_post_type_object($slug);
        if ($type) {
            $types[$slug] = $type;
        }
    }

    return $types;
}

/**
 * @return array<string, array<string, array{label: string, type: string}>>
 */
function voyager_demo_core_fields(): array {
    return function_exists('voyager_core_get_bindable_fields') ? voyager_core_get_bindable_fields() : [];
}

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

/**
 * Register the shared stylesheet and script module.
 */
function voyager_demo_register_suite_assets(): void {
    $css = VOYAGER_DEMO_PATH . '/assets/css/suite.css';
    wp_register_style(
        'voyager-demo-suite',
        VOYAGER_DEMO_URI . '/assets/css/suite.css',
        [],
        is_readable($css) ? (string) filemtime($css) : VOYAGER_DEMO_VERSION
    );

    $js = VOYAGER_DEMO_PATH . '/assets/js/suite.js';
    wp_register_script_module(
        VOYAGER_DEMO_SUITE_STORE,
        VOYAGER_DEMO_URI . '/assets/js/suite.js',
        ['@wordpress/interactivity'],
        is_readable($js) ? (string) filemtime($js) : VOYAGER_DEMO_VERSION
    );
}
add_action('init', 'voyager_demo_register_suite_assets');

/**
 * Called by every component below, so a page without one loads neither file.
 */
function voyager_demo_suite_boot(): void {
    wp_enqueue_style('voyager-demo-suite');
    wp_enqueue_script_module(VOYAGER_DEMO_SUITE_STORE);
}

/**
 * Interactivity attributes for a component root.
 *
 * @param array<string, mixed> $context
 */
function voyager_demo_suite_root(array $context): string {
    return sprintf(
        'data-wp-interactive="%s" data-wp-context="%s"',
        esc_attr(VOYAGER_DEMO_SUITE_STORE),
        esc_attr((string) wp_json_encode($context, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES))
    );
}

/**
 * Server-rendered block that prints one file from inc/views/.
 *
 * The views list the registered patterns, and reading that list runs every
 * pattern file. A pattern that built its view inline would run itself again,
 * without end. So a pattern holds only this block, and the view is built when
 * the block renders.
 */
function voyager_demo_register_view_block(): void {
    register_block_type('voyager-demo/view', [
        'api_version'     => 3,
        'title'           => 'Suite view',
        'category'        => 'theme',
        'attributes'      => ['name' => ['type' => 'string', 'default' => ''], 'align' => ['type' => 'string']],
        'supports'        => ['inserter' => false, 'html' => false],
        'render_callback' => static function (array $attributes): string {
            $view = VOYAGER_DEMO_PATH . '/inc/views/' . sanitize_key($attributes['name']) . '.php';
            if (! is_readable($view)) {
                return '';
            }
            voyager_demo_suite_boot();
            ob_start();
            include $view;

            return (string) ob_get_clean();
        },
    ]);
}
add_action('init', 'voyager_demo_register_view_block');

/* -------------------------------------------------------------------------
 * The map
 * ---------------------------------------------------------------------- */

/**
 * What each plane in the cutaway shows. Drawn from the live site, so the
 * planes are small views of the real thing.
 */
function voyager_demo_plane_art(string $part): string {
    $html = '';

    switch ($part) {
        case 'theme':
            $palette = array_column(wp_get_global_settings()['color']['palette']['theme'] ?? [], 'slug');
            foreach (array_slice($palette, 0, 20) as $slug) {
                $html .= '<i style="background:var(--wp--preset--color--' . esc_attr($slug) . ')"></i>';
            }
            return '<span class="vd-art vd-art--theme"><b>Aa</b><span>' . $html . '</span></span>';
        case 'core':
            foreach (voyager_demo_core_types() as $slug => $type) {
                $html .= '<span><b>' . esc_html($type->labels->name) . '</b><i></i><i></i></span>';
            }
            return '<span class="vd-art vd-art--core">' . $html . '</span>';
        case 'blocks':
            foreach (['wide', 'third', 'third', 'third', 'half', 'half', 'wide low'] as $shape) {
                $html .= '<i class="' . esc_attr($shape) . '"></i>';
            }
            return '<span class="vd-art vd-art--blocks">' . $html . '</span>';
        case 'orbit':
            foreach ([['Form sent', 100], ['Phone click', 85], ['Email click', 85], ['Form sent', 100], ['Phone click', 85]] as [$label, $score]) {
                $html .= '<span><b>' . esc_html($label) . '</b><i style="--w:' . (int) $score . '%"></i><em>' . (int) $score . '</em></span>';
            }
            return '<span class="vd-art vd-art--orbit">' . $html . '</span>';
        case 'ai':
            foreach ([92, 78, 86, 40] as $width) {
                $html .= '<i style="--w:' . (int) $width . '%"></i>';
            }
            return '<span class="vd-art vd-art--ai"><b>Draft ready to read</b>' . $html . '<span><em>Discard</em><em>Approve</em></span></span>';
    }

    return '';
}

/**
 * The parts a part gives to and takes from, as one list.
 *
 * @return list<array{part: string, way: string, text: string}>
 */
function voyager_demo_part_links(string $part): array {
    $parts = voyager_demo_suite_parts();
    $links = [];

    foreach ($parts[$part]['gives'] ?? [] as $to => $text) {
        $links[] = ['part' => $to, 'way' => 'gives', 'text' => $text];
    }
    foreach ($parts as $from => $other) {
        if (isset($other['gives'][$part])) {
            $links[] = ['part' => $from, 'way' => 'takes', 'text' => $other['gives'][$part]];
        }
    }

    return $links;
}

/**
 * "1.2.3, 44 blocks, 169 patterns" for a part.
 */
function voyager_demo_part_factline(string $part): string {
    $version = voyager_demo_part_version($part);
    $facts   = array_map(
        static fn (array $fact): string => number_format_i18n($fact[0]) . ' ' . $fact[1],
        voyager_demo_part_facts($part)
    );

    $line = $version ? 'Version ' . $version . ' on this site' : 'Not installed on this site';

    return $facts ? $line . ', with ' . wp_sprintf('%l', $facts) : $line;
}

/**
 * The interactive map of the suite.
 *
 * @param string $intro Escaped markup to set beside the map, above the tabs.
 */
function voyager_demo_suite_map(string $intro = ''): string {
    voyager_demo_suite_boot();

    $parts    = voyager_demo_suite_parts();
    $selected = 'blocks';
    $linked   = [];
    foreach (array_keys($parts) as $part) {
        $linked[$part] = array_values(array_unique(array_column(voyager_demo_part_links($part), 'part')));
    }

    $planes = $tabs = $panels = '';
    $depth  = count($parts);

    foreach ($parts as $slug => $part) {
        $on      = $slug === $selected;
        $context = esc_attr((string) wp_json_encode(['id' => $slug]));
        $state   = $on ? 'on' : (in_array($slug, $linked[$selected], true) ? 'linked' : 'off');
        --$depth;

        $planes .= sprintf(
            '<span class="vd-plane" data-part="%1$s" data-state="%2$s" style="--z:%3$d" data-wp-context="%4$s" data-wp-bind--data-state="state.mapState" data-wp-on--click="actions.pick">%5$s</span>',
            esc_attr($slug),
            esc_attr($state),
            $depth,
            $context,
            voyager_demo_plane_art($slug)
        );

        $tabs .= sprintf(
            '<button type="button" role="tab" id="vd-tab-%1$s" aria-controls="vd-panel-%1$s" aria-selected="%2$s" tabindex="%3$s" data-part="%1$s" data-state="%4$s" data-wp-context="%5$s" data-wp-bind--data-state="state.mapState" data-wp-bind--aria-selected="state.isPicked" data-wp-bind--tabindex="state.tabIndex" data-wp-on--click="actions.pick" data-wp-on--keydown="actions.tabKeys"><b>%6$s</b><span>%7$s</span></button>',
            esc_attr($slug),
            $on ? 'true' : 'false',
            $on ? '0' : '-1',
            esc_attr($state),
            $context,
            esc_html($part['name']),
            esc_html($part['job'])
        );

        $links = '';
        foreach (voyager_demo_part_links($slug) as $link) {
            $links .= sprintf(
                '<li data-part="%1$s"><b>%2$s %3$s</b> %4$s</li>',
                esc_attr($link['part']),
                'gives' === $link['way'] ? 'Gives' : 'Takes from',
                esc_html($parts[$link['part']]['name']),
                esc_html($link['text'])
            );
        }

        $panels .= sprintf(
            '<div class="vd-map__panel" role="tabpanel" id="vd-panel-%1$s" aria-labelledby="vd-tab-%1$s" data-part="%1$s"%2$s data-wp-context="%3$s" data-wp-bind--hidden="state.isNotPicked"><h2>%4$s</h2><p class="vd-lead">%5$s</p><p class="vd-facts">%6$s</p><ul class="vd-links">%7$s</ul><p class="vd-alone"><b>On its own</b> %8$s</p><p><a class="vd-go" href="%9$s">See %4$s at work</a></p></div>',
            esc_attr($slug),
            $on ? '' : ' hidden',
            $context,
            esc_html($part['name']),
            esc_html($part['summary']),
            esc_html(voyager_demo_part_factline($slug)),
            $links,
            esc_html($part['alone']),
            esc_url(home_url('/suite/' . $slug . '/'))
        );
    }

    return sprintf(
        '<div class="vd-map%5$s" %1$s>%6$s<div class="vd-map__stage" aria-hidden="true"><div class="vd-map__stack">%2$s</div></div><div class="vd-map__tabs" role="tablist" aria-label="Parts of the suite">%3$s</div><div class="vd-map__panels">%4$s</div></div>',
        voyager_demo_suite_root(['map' => ['picked' => $selected], 'linked' => $linked]),
        $planes,
        $tabs,
        $panels,
        $intro ? ' vd-map--opener' : '',
        $intro ? '<header class="vd-intro">' . $intro . '</header>' : ''
    );
}

/* -------------------------------------------------------------------------
 * Part pages
 * ---------------------------------------------------------------------- */

/**
 * Head of a part page: name, job, live facts.
 */
function voyager_demo_part_head(string $part): string {
    voyager_demo_suite_boot();
    $data = voyager_demo_suite_parts()[$part];

    return sprintf(
        '<header class="vd-part" data-part="%1$s"><div class="vd-part__words"><h1>%2$s</h1><p class="vd-lead">%3$s</p><p class="vd-facts">%4$s</p></div><div class="vd-part__plane" aria-hidden="true"><span class="vd-plane" data-part="%1$s" data-state="on">%5$s</span></div></header>',
        esc_attr($part),
        esc_html($data['name']),
        esc_html($data['summary']),
        esc_html(voyager_demo_part_factline($part)),
        voyager_demo_plane_art($part)
    );
}

/**
 * What a part does, how it connects, and the way to the other parts.
 */
function voyager_demo_part_body(string $part): string {
    $parts = voyager_demo_suite_parts();
    $does  = $links = $nav = '';

    foreach ($parts[$part]['does'] as $name => $text) {
        $does .= '<div><dt>' . esc_html($name) . '</dt><dd>' . esc_html($text) . '</dd></div>';
    }
    foreach (voyager_demo_part_links($part) as $link) {
        $links .= sprintf(
            '<li data-part="%1$s"><b>%2$s <a href="%3$s">%4$s</a></b> %5$s</li>',
            esc_attr($link['part']),
            'gives' === $link['way'] ? 'Gives' : 'Takes from',
            esc_url(home_url('/suite/' . $link['part'] . '/')),
            esc_html($parts[$link['part']]['name']),
            esc_html($link['text'])
        );
    }

    return sprintf(
        '<section class="vd-section" data-part="%1$s"><h2>What it does</h2><dl class="vd-does">%2$s</dl></section><section class="vd-section" data-part="%1$s"><h2>How it works with the rest</h2><ul class="vd-links vd-links--wide">%3$s</ul><p class="vd-alone"><b>On its own</b> %4$s</p></section>',
        esc_attr($part),
        $does,
        $links,
        esc_html($parts[$part]['alone'])
    );
}

/**
 * Core's content types with their live counts and fields.
 */
function voyager_demo_core_table(): string {
    $fields = voyager_demo_core_fields();
    $rows   = '';

    foreach (voyager_demo_core_types() as $slug => $type) {
        $count = (int) (wp_count_posts($slug)->publish ?? 0);
        $list  = '';
        foreach ($fields[$slug] ?? [] as $key => $field) {
            $list .= '<li><b>' . esc_html((string) ($field['label'] ?? $key)) . '</b> <code>' . esc_html((string) $key) . '</code></li>';
        }

        $rows .= sprintf(
            '<li><h3>%1$s <code>%2$s</code></h3><p>%3$s on this site</p>%4$s</li>',
            esc_html($type->labels->name),
            esc_html($slug),
            esc_html(number_format_i18n($count) . ' published'),
            $list ? '<details><summary>' . count($fields[$slug]) . ' fields a block can show</summary><ul>' . $list . '</ul></details>' : ''
        );
    }

    return $rows ? '<ul class="vd-types">' . $rows . '</ul>' : '<p>Voyager Core is not active on this site, so there are no content types to list.</p>';
}

/**
 * The lead scorer, answered by Orbit's own class.
 */
function voyager_demo_lead_scorer(): string {
    $class = 'Voyager\\Orbit\\Modules\\Leads\\Services\\LeadScorer';
    if (! class_exists($class)) {
        return '<p>Voyager Orbit is not active on this site, so there is no scorer to try.</p>';
    }
    voyager_demo_suite_boot();

    $actions = ['form_submit' => 'Sent a form', 'phone_click' => 'Tapped the phone number', 'email_click' => 'Tapped the email address', 'page_view' => 'Left contact details another way'];
    $sources = ['organic_search' => 'Search', 'paid_search' => 'Search ad', 'email' => 'Email', 'referral' => 'Another site', 'social' => 'Social', 'direct' => 'Typed the address'];
    $details = ['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone'];

    $scorer = new $class();
    $scores = [];
    foreach (array_keys($actions) as $action) {
        foreach (array_keys($sources) as $source) {
            for ($bits = 0; $bits < 8; $bits++) {
                $lead = ['lead_type' => $action, 'traffic_source' => $source];
                foreach (array_keys($details) as $i => $detail) {
                    if ($bits & (1 << $i)) {
                        $lead[$detail] = 'x';
                    }
                }
                $scores["$action|$source|$bits"] = $scorer->calculate($lead);
            }
        }
    }

    $radios = static function (string $name, array $options, string $checked): string {
        $html = '';
        foreach ($options as $value => $label) {
            $html .= sprintf(
                '<label><input type="radio" name="vd-%1$s" value="%2$s"%3$s data-wp-on--change="actions.score"> <span>%4$s</span></label>',
                esc_attr($name),
                esc_attr($value),
                checked($value, $checked, false),
                esc_html($label)
            );
        }

        return $html;
    };

    $boxes = '';
    foreach (array_keys($details) as $i => $detail) {
        $boxes .= '<label><input type="checkbox" value="' . (1 << $i) . '" name="vd-detail" data-wp-on--change="actions.score"> <span>' . esc_html($details[$detail]) . '</span></label>';
    }

    $start = $scores['page_view|organic_search|0'];

    return sprintf(
        '<form class="vd-score" %1$s data-wp-on--submit="actions.stop"><fieldset><legend>What the visitor did</legend>%2$s</fieldset><fieldset><legend>How they found the site</legend>%3$s</fieldset><fieldset><legend>What they left</legend>%4$s</fieldset><output class="vd-score__out" style="--s:%5$d" data-wp-style----s="context.result.score"><b data-wp-text="context.result.score">%5$d</b><span>out of 100</span></output></form>',
        voyager_demo_suite_root(['scores' => $scores, 'result' => ['score' => $start]]),
        $radios('action', $actions, 'page_view'),
        $radios('source', $sources, 'organic_search'),
        $boxes,
        $start
    );
}

/**
 * The theme's color and type tokens, from its merged theme.json.
 */
function voyager_demo_token_sheet(): string {
    $settings = wp_get_global_settings();
    $colors   = $sizes = '';

    foreach ($settings['color']['palette']['theme'] ?? [] as $color) {
        $colors .= '<li><i style="background:var(--wp--preset--color--' . esc_attr($color['slug']) . ')"></i>' . esc_html($color['slug']) . '</li>';
    }
    foreach (array_reverse(voyager_demo_own_tokens($settings['typography']['fontSizes']['theme'] ?? [])) as $size) {
        $sizes .= '<li><span style="font-size:' . esc_attr((string) $size['size']) . '">Voyager</span><code>' . esc_html($size['slug']) . '</code></li>';
    }

    return '<div><h3>Color</h3><ul class="vd-swatches">' . $colors . '</ul></div><div><h3>Type</h3><ul class="vd-typescale">' . $sizes . '</ul></div>';
}

/**
 * Every demo on the site, for the front page index.
 *
 * @return list<array{0: string, 1: string, 2: string, 3: string}> Path, part, title, text.
 */
function voyager_demo_index(): array {
    return [
        ['/blocks/', 'blocks', 'Block gallery', 'Every block, live, with markup to copy.'],
        ['/pattern-gallery/', 'blocks', 'Pattern gallery', 'Finished sections and pages to browse at desktop and phone width.'],
        ['/block-bindings/', 'blocks', 'Block bindings', 'Ordinary text filled from live sources.'],
        ['/personalization-demo/', 'blocks', 'Personalized page', 'One page that changes with the visitor, the hour and the visit.'],
        ['/workflows/', 'orbit', 'Workflows', 'Five jobs, one step at a time.'],
        ['/suite/orbit/', 'orbit', 'Lead scorer', 'Change the visit and watch the score.'],
        ['/showcase/pulse/', 'blocks', 'Pulse', 'Numbers this site counts about itself.'],
        ['/abilities/', 'ai', 'Abilities', 'Every action an agent can take here, searchable.'],
        ['/mcp-playground/', 'ai', 'MCP playground', 'Send a request the way an agent does and read the answer.'],
        ['/ai-live-demo/', 'ai', 'AI hero writer', 'Describe a business and get a page opener. Needs a sign-in to write.'],
        ['/sparkle-editor/', 'ai', 'Sparkle editor', 'Rewrite any line in place. Needs a sign-in to write.'],
        ['/suite/core/', 'core', 'Content types', 'What Core adds to WordPress, field by field.'],
        ['/suite/theme/', 'theme', 'Section styles', 'One passage in every section style, and the tokens under it.'],
        ['/playground/', 'theme', 'Playground', 'A throwaway WordPress in your browser.'],
        ['/changelog/', 'orbit', 'Changelog', 'A Notion database, shown as a page.'],
        ['/showcase/behind-the-build/', 'theme', 'Behind the build', 'How this site is put together.'],
    ];
}

/* -------------------------------------------------------------------------
 * The bench: a list on the left, one live item on the right
 * ---------------------------------------------------------------------- */

/**
 * @param array<string, list<array{id: string, title: string, text?: string, url: string, copy?: string, note?: string, code?: string, part?: string}>> $groups
 * @param array<string, mixed> $args `label`, `noun`, `click` (wait for a click before loading), `height`.
 */
function voyager_demo_bench(array $groups, array $args): string {
    $groups = array_filter($groups);
    if (! $groups) {
        return '<p>Nothing is registered on this site yet.</p>';
    }
    voyager_demo_suite_boot();

    $args  = wp_parse_args($args, ['label' => 'Items', 'noun' => 'items', 'click' => false, 'height' => 520]);
    $items = $list = [];
    $html  = '';
    $total = 0;

    foreach ($groups as $group => $entries) {
        $buttons = '';
        foreach ($entries as $entry) {
            ++$total;
            $items[$entry['id']] = array_diff_key($entry, ['id' => 1]);
            $context             = ['id' => $entry['id'], 'find' => strtolower($entry['title'] . ' ' . $entry['id'] . ' ' . $group . ' ' . ($entry['text'] ?? ''))];
            $buttons            .= sprintf(
                '<li data-wp-context="%1$s" data-wp-bind--hidden="state.isFiltered"><button type="button" aria-pressed="%2$s" data-wp-bind--aria-pressed="state.isShown" data-wp-on--click="actions.show">%3$s</button></li>',
                esc_attr((string) wp_json_encode($context)),
                1 === $total ? 'true' : 'false',
                esc_html($entry['title'])
            );
        }
        $html .= '<section><h3>' . esc_html($group) . '</h3><ul>' . $buttons . '</ul></section>';
    }

    $first = array_key_first($items);
    $item  = $items[$first];

    return sprintf(
        '<div class="vd-bench" %1$s data-wp-init="callbacks.bench"><div class="vd-bench__list"><label class="vd-find"><span>Find in %2$s %3$s</span><input type="search" autocomplete="off" data-wp-on--input="actions.find"></label><div class="vd-bench__groups" tabindex="0" role="group" aria-label="%4$s">%5$s</div></div><div class="vd-bench__show" id="vd-show"><div class="vd-bench__words" aria-live="polite"><h2 data-wp-text="state.item.title">%6$s</h2><p data-wp-text="state.item.text">%7$s</p><p class="vd-bench__note"%8$s data-wp-bind--hidden="!state.item.note" data-wp-text="state.item.note">%9$s</p></div><div class="vd-bench__bar"><div role="group" aria-label="Preview width"><button type="button" aria-pressed="true" data-wp-context=\'{"w":"full"}\' data-wp-bind--aria-pressed="state.isWidth" data-wp-on--click="actions.width">Desktop</button><button type="button" aria-pressed="false" data-wp-context=\'{"w":"phone"}\' data-wp-bind--aria-pressed="state.isWidth" data-wp-on--click="actions.width">Phone</button></div><button type="button" class="vd-copy" hidden data-wp-bind--hidden="!state.item.copy" data-wp-on--click="actions.copy" data-wp-text="context.bench.copyLabel">Copy block markup</button><a href="%10$s" target="_blank" rel="noopener" data-wp-bind--href="state.item.url">Open in a new tab</a></div><div class="vd-bench__frame" data-width="full" data-wp-bind--data-width="context.bench.width" style="--h:%11$dpx">%12$s<iframe title="%13$s" loading="lazy" allow="fullscreen; clipboard-write"%14$s data-wp-bind--src="state.frameSrc" data-wp-bind--hidden="!context.bench.started" data-wp-bind--title="state.item.title" data-wp-on--load="actions.fit"></iframe></div></div></div>',
        voyager_demo_suite_root([
            'items' => $items,
            'bench' => [
                'shown'     => $first,
                'query'     => '',
                'width'     => 'full',
                'started'   => ! $args['click'],
                'copyLabel' => 'Copy block markup',
            ],
        ]),
        esc_html(number_format_i18n($total)),
        esc_html($args['noun']),
        esc_attr($args['label']),
        $html,
        esc_html($item['title']),
        esc_html($item['text'] ?? ''),
        empty($item['note']) ? ' hidden' : '',
        esc_html($item['note'] ?? ''),
        esc_url($item['url']),
        (int) $args['height'],
        $args['click']
            ? '<div class="vd-bench__start" data-wp-bind--hidden="context.bench.started"><button type="button" class="wp-element-button" data-wp-on--click="actions.start">Start WordPress</button><p>It runs inside this browser tab and takes about half a minute. Nothing you do there is saved.</p></div>'
            : '',
        esc_attr($item['title']),
        $args['click'] ? ' hidden' : ' src="' . esc_url($item['url']) . '"'
    );
}

/**
 * Which shelf a block sits on. A new block lands on "More" until it is
 * placed here, so it always shows.
 */
const VOYAGER_DEMO_BLOCK_SHELVES = [
    'Page openers'       => ['hero-showcase', 'light-pillar', 'galaxy-background', 'parallax-section', 'animated-section'],
    'Services and prices' => ['service-cards', 'service-features', 'service-showcase', 'sticky-service-cards', 'pricing-toggle', 'why-choose-cards', 'roi-calculator'],
    'Proof and people'   => ['testimonial-card', 'testimonial-carousel', 'team-flip-card', 'portfolio-grid', 'portfolio-filter', 'comparison-slider', 'video-lightbox'],
    'Numbers'            => ['animated-counter', 'stats-counter', 'sourced-number', 'data-chart'],
    'Motion and detail'  => ['text-reveal', 'magnetic-cards', 'macos-dock', 'cursor-trail', 'scroll-progress', 'icon-block', 'sigil'],
    'Live data and AI'   => ['binding-registry', 'notion-form', 'ai-live-preview', 'ai-sparkle-editor', 'playground-preview'],
];

/** What a visitor should know before trying a block here. */
const VOYAGER_DEMO_BLOCK_NOTES = [
    'ai-live-preview'    => 'Writing needs a signed-in user, so visitors see the block without a live answer.',
    'ai-sparkle-editor'  => 'Rewriting needs a signed-in user, so visitors see the block without a live answer.',
    'notion-form'        => 'The form is for signed-in admins on this site.',
    'playground-preview' => 'Try WordPress in the browser on the Playground page instead.',
    'cursor-trail'       => 'Move a mouse over the preview. The trail is off on touch screens.',
    'scroll-progress'    => 'Scroll the preview to see it fill.',
    'portfolio-filter'   => 'It lists the site\'s portfolio entries. This site has none published.',
];

/**
 * Block name for each saved demo in seeds/blocks/.
 */
function voyager_demo_block_demo(string $slug): string {
    $file = VOYAGER_DEMO_PATH . '/seeds/blocks/' . sanitize_key($slug) . '.html';

    return is_readable($file) ? trim((string) file_get_contents($file)) : '';
}

/**
 * The block bench: every top-level Voyager block registered here.
 */
function voyager_demo_block_bench(): string {
    $shelves = array_fill_keys(array_keys(VOYAGER_DEMO_BLOCK_SHELVES), []);
    $place   = [];
    foreach (VOYAGER_DEMO_BLOCK_SHELVES as $shelf => $slugs) {
        foreach ($slugs as $order => $slug) {
            $place[$slug] = [$shelf, $order];
        }
    }

    foreach (voyager_demo_suite_blocks() as $name => $block) {
        $slug          = substr($name, 8);
        [$shelf, $order] = $place[$slug] ?? ['More', count($shelves['More'] ?? []) + 100];
        $demo          = voyager_demo_block_demo($slug);
        $note          = VOYAGER_DEMO_BLOCK_NOTES[$slug] ?? '';
        if ('portfolio-filter' === $slug && post_type_exists('portfolio') && (int) wp_count_posts('portfolio')->publish > 0) {
            $note = '';
        }

        $shelves[$shelf][$order] = [
            'id'    => $slug,
            'title' => (string) ($block->title ?: $slug),
            'text'  => (string) $block->description,
            'url'   => home_url('/preview/block/' . $slug . '/'),
            'copy'  => $demo,
            'note'  => $demo ? $note : 'No demo is saved for this block yet.',
        ];
    }
    foreach ($shelves as &$shelf) {
        ksort($shelf);
        $shelf = array_values($shelf);
    }
    unset($shelf);

    return voyager_demo_bench($shelves, ['label' => 'Blocks', 'noun' => 'blocks']);
}

/**
 * The pattern bench, shelved by the pattern's first category.
 */
function voyager_demo_pattern_bench(): string {
    $labels = [];
    foreach (\WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered() as $category) {
        $labels[$category['name']] = (string) $category['label'];
    }

    $shelves = [];
    foreach (voyager_demo_suite_patterns() as $name => $pattern) {
        $open  = str_starts_with($name, 'voyager-open/');
        $key   = (string) ($pattern['categories'][0] ?? '');
        $shelf = $open ? 'Open Blocks (free)' : html_entity_decode($labels[$key] ?? 'More');

        $shelves[$shelf][] = [
            'id'    => str_replace('/', '--', $name),
            'title' => (string) $pattern['title'],
            'text'  => (string) ($pattern['description'] ?? ''),
            'url'   => home_url('/preview/pattern/' . str_replace('/', '--', $name) . '/'),
            'copy'  => '<!-- wp:pattern {"slug":"' . $name . '"} /-->',
        ];
    }

    $first = ['Hero', 'Features', 'Services', 'Testimonials', 'Pricing', 'Call to Action'];
    uksort($shelves, static function (string $a, string $b) use ($first): int {
        $rank = static fn (string $s): int => false === ($i = array_search($s, $first, true)) ? 50 : (int) $i;

        return [$rank($a), $a] <=> [$rank($b), $b];
    });

    return voyager_demo_bench($shelves, ['label' => 'Patterns', 'noun' => 'patterns']);
}

/**
 * The theme bench: one passage in each section style.
 */
function voyager_demo_style_bench(): string {
    $entries = [];
    foreach (voyager_demo_section_styles() as $slug => $label) {
        $entries[] = [
            'id'    => $slug,
            'title' => $label,
            'text'  => 'The same words, buttons and columns each time. Only the section style changes.',
            'url'   => home_url('/preview/style/' . $slug . '/'),
        ];
    }

    return voyager_demo_bench(['Section styles' => $entries], ['label' => 'Section styles', 'noun' => 'section styles']);
}

/**
 * Section styles the parent theme registers.
 *
 * @return array<string, string>
 */
function voyager_demo_section_styles(): array {
    $styles = [];
    foreach (glob(get_template_directory() . '/styles/sections/*.json') ?: [] as $file) {
        $data = json_decode((string) file_get_contents($file), true);
        if (! empty($data['slug'])) {
            $styles[(string) $data['slug']] = (string) ($data['title'] ?? $data['slug']);
        }
    }

    return $styles;
}

/**
 * Open Blocks demos that boot in WordPress Playground. The pack and its
 * blueprints are public, so a visitor's browser can fetch them.
 */
function voyager_demo_playground_bench(): string {
    $base  = 'https://raw.githubusercontent.com/voyager-marketing/voyager-open-blocks/main/';
    $url   = static fn (string $file): string => 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode($base . $file);
    $items = [
        'Whole pack' => [['pack', 'All of Open Blocks', 'blueprint.json', 'A new WordPress site with the free block pack active. Open the editor and build a page.']],
        'One section' => [
            ['hero', 'Hero', 'blueprints/hero.json', 'A page opener with a headline and buttons.'],
            ['services', 'Services', 'blueprints/services.json', 'A row of services to rewrite.'],
            ['process-steps', 'Process steps', 'blueprints/process-steps.json', 'How the work goes, in order.'],
            ['reviews', 'Reviews', 'blueprints/reviews.json', 'Customer reviews.'],
            ['faq', 'Questions and answers', 'blueprints/faq.json', 'Questions that open one at a time.'],
            ['contact-section', 'Contact', 'blueprints/contact-section.json', 'Contact details and a form area.'],
        ],
        'One block' => [
            ['comparison-slider', 'Comparison slider', 'blueprints/comparison-slider.json', 'Drag between a before and an after picture.'],
            ['stats', 'Stats', 'blueprints/stats.json', 'Numbers with labels.'],
            ['site-data', 'Site data', 'blueprints/site-data.json', 'A phone number kept in one place and shown in many.'],
        ],
    ];

    $groups = [];
    foreach ($items as $group => $entries) {
        foreach ($entries as [$id, $title, $file, $text]) {
            $groups[$group][] = ['id' => $id, 'title' => $title, 'text' => $text, 'url' => $url($file)];
        }
    }

    return voyager_demo_bench($groups, ['label' => 'Playground sites', 'noun' => 'starting points', 'click' => true, 'height' => 720]);
}

/* -------------------------------------------------------------------------
 * Abilities
 * ---------------------------------------------------------------------- */

/**
 * List of abilities with a detail pane, read from the live registry.
 *
 * @param list<string>|null $only Parts to include, or null for all.
 */
function voyager_demo_ability_explorer(?array $only = null): string {
    $parts  = voyager_demo_suite_parts();
    $groups = '';
    $total  = 0;

    foreach (['ai', 'orbit', 'blocks', 'core', 'theme', 'other'] as $owner) {
        $abilities = voyager_demo_abilities_by_part()[$owner] ?? [];
        if (! $abilities || (null !== $only && ! in_array($owner, $only, true))) {
            continue;
        }
        usort($abilities, static fn ($a, $b): int => strcasecmp($a->get_label(), $b->get_label()));

        $rows = '';
        foreach ($abilities as $ability) {
            ++$total;
            $notes  = (array) ($ability->get_meta_item('annotations') ?? []);
            $effect = ! empty($notes['destructive']) ? 'Can overwrite or delete' : (! empty($notes['readonly']) ? 'Reads' : 'Writes');
            $fields = '';
            $schema = (array) $ability->get_input_schema();
            foreach ((array) ($schema['properties'] ?? []) as $key => $property) {
                $property = (array) $property;
                $type     = implode(' or ', (array) ($property['type'] ?? 'any'));
                $fields  .= sprintf(
                    '<li><code>%1$s</code> %2$s%3$s</li>',
                    esc_html((string) $key),
                    esc_html($type . (in_array($key, (array) ($schema['required'] ?? []), true) ? ', required' : '')),
                    empty($property['description']) ? '' : '<span>' . esc_html(wp_strip_all_tags((string) $property['description'])) . '</span>'
                );
            }

            $rows .= sprintf(
                '<details data-wp-context="%1$s" data-wp-bind--hidden="state.isFiltered"><summary><b>%2$s</b><span class="vd-effect" data-effect="%3$s">%3$s</span></summary><p>%4$s</p><p><code>%5$s</code></p>%6$s</details>',
                esc_attr((string) wp_json_encode(['find' => strtolower($ability->get_name() . ' ' . $ability->get_label() . ' ' . $ability->get_description())])),
                esc_html($ability->get_label()),
                esc_html($effect),
                esc_html($ability->get_description()),
                esc_html($ability->get_name()),
                $fields ? '<h4>What it takes</h4><ul>' . $fields . '</ul>' : '<p>It takes no input.</p>'
            );
        }

        $groups .= sprintf(
            '<section data-part="%1$s"><h3>%2$s</h3><p>%3$s</p>%4$s</section>',
            esc_attr($owner),
            esc_html($parts[$owner]['name'] ?? 'WordPress and other plugins'),
            esc_html(sprintf(_n('%s ability', '%s abilities', count($abilities), 'voyager-demo'), number_format_i18n(count($abilities)))),
            $rows
        );
    }

    if (! $total) {
        return '<p>No abilities are registered on this site.</p>';
    }
    voyager_demo_suite_boot();

    return sprintf(
        '<div class="vd-abilities" %1$s><label class="vd-find"><span>Find in %2$s abilities</span><input type="search" autocomplete="off" data-wp-on--input="actions.find"></label>%3$s</div>',
        voyager_demo_suite_root(['bench' => ['query' => '']]),
        esc_html(number_format_i18n($total)),
        $groups
    );
}

/* -------------------------------------------------------------------------
 * Workflows
 * ---------------------------------------------------------------------- */

/**
 * Lane label and part colour for each place a step can happen.
 *
 * @return array{0: string, 1: string}
 */
function voyager_demo_lane(string $lane): array {
    $others = [
        'visitor' => 'Visitor',
        'person'  => 'A person',
        'agent'   => 'AI agent',
        'notion'  => 'Notion',
        'portal'  => 'Portal',
        'fleet'   => 'Test sites',
    ];
    $parts  = voyager_demo_suite_parts();

    return isset($parts[$lane]) ? [str_replace('Voyager ', '', (string) $parts[$lane]['name']), $lane] : [$others[$lane] ?? $lane, 'people'];
}

/**
 * One workflow: lanes, the path through them, and the record it carries.
 *
 * @param array<string, mixed> $flow
 */
function voyager_demo_workflow(string $slug, array $flow, bool $open, string $tag = 'h2'): string {
    $steps = $flow['steps'];
    $lanes = array_values(array_unique(array_column($steps, 0)));
    $count = count($steps);
    $rows  = count($lanes);
    $path  = '';
    $nodes = $rail = $words = '';
    $x     = static fn (int $i): float => ($i + 0.5) * 100 / $count;
    $y     = static fn (string $lane): float => (array_search($lane, $lanes, true) + 0.5) * 100 / $rows;
    $spots = [];

    foreach ($lanes as $lane) {
        [$label, $part] = voyager_demo_lane($lane);
        $rail          .= '<span data-part="' . esc_attr($part) . '">' . esc_html($label) . '</span>';
    }

    foreach ($steps as $i => [$lane, $title, $text, $adds]) {
        [$label, $part] = voyager_demo_lane($lane);
        $spots[]        = [round($x($i), 2), round($y($lane), 2)];

        if ($i > 0) {
            [$px, $py] = $spots[$i - 1];
            [$nx, $ny] = $spots[$i];
            $mid       = ($px + $nx) / 2;
            $path     .= sprintf(
                '<path d="M%1$s %2$sC%3$s %2$s %3$s %4$s %5$s %4$s" vector-effect="non-scaling-stroke" data-wp-context=\'{"i":%6$d}\' data-wp-class--is-done="state.isReached"/>',
                $px,
                $py,
                $mid,
                $ny,
                $nx,
                $i
            );
        }

        $nodes .= sprintf(
            '<button type="button" data-part="%1$s" style="left:%2$s%%;top:%3$s%%" aria-label="Step %4$d of %5$d: %6$s" data-wp-context=\'{"i":%7$d}\' data-wp-class--is-done="state.isReached" data-wp-bind--aria-current="state.isStep" data-wp-on--click="actions.jump">%4$d</button>',
            esc_attr($part),
            $spots[$i][0],
            $spots[$i][1],
            $i + 1,
            $count,
            esc_attr($title),
            $i
        );

        $record = '';
        foreach ($steps as $j => [, , , $more]) {
            if ($j > $i) {
                break;
            }
            foreach ($more as $key => $value) {
                $record .= sprintf(
                    '<span%1$s><i>%2$s</i> %3$s</span>',
                    $j === $i ? ' class="is-new"' : '',
                    esc_html((string) $key),
                    esc_html(is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value)
                );
            }
        }

        $words .= sprintf(
            '<li data-part="%1$s" data-wp-context=\'{"i":%2$d}\' data-wp-bind--hidden="state.isNotStep"%3$s><div><p class="vd-flow__who">%4$s</p><h3>%5$s</h3><p>%6$s</p></div><div class="vd-flow__record"><h4>The record so far</h4>%7$s</div></li>',
            esc_attr($part),
            $i,
            0 === $i ? '' : ' hidden',
            esc_html($label),
            esc_html($title),
            esc_html($text),
            $record
        );
    }

    return sprintf(
        '<div class="vd-flow" id="%1$s" %2$s%3$s data-wp-bind--hidden="state.isOtherFlow"><%13$s>%4$s</%13$s><p class="vd-lead">%5$s</p><div class="vd-flow__chart" style="--rows:%6$d"><div class="vd-flow__rail" aria-hidden="true">%7$s</div><div class="vd-flow__field"><svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">%8$s</svg>%9$s<span class="vd-flow__token" aria-hidden="true" style="left:%10$s%%;top:%11$s%%" data-wp-style--left="state.tokenLeft" data-wp-style--top="state.tokenTop"></span></div></div><div class="vd-flow__controls"><button type="button" disabled data-wp-bind--disabled="state.atStart" data-wp-on--click="actions.back">Back</button><button type="button" class="wp-element-button" data-wp-bind--disabled="state.atEnd" data-wp-on--click="actions.next">Next step</button><button type="button" data-wp-on--click="actions.play" data-wp-text="state.playLabel">Play all steps</button></div><ol class="vd-flow__words" aria-live="polite">%12$s</ol></div>',
        esc_attr($slug),
        voyager_demo_suite_root_context(['flow' => $slug, 'spots' => $spots, 'live' => ['step' => 0, 'playing' => false]]),
        $open ? '' : ' hidden',
        esc_html($flow['title']),
        esc_html($flow['summary']),
        $rows,
        $rail,
        $path,
        $nodes,
        $spots[0][0],
        $spots[0][1],
        $words,
        tag_escape($tag)
    );
}

/**
 * A nested context inside a component root.
 *
 * @param array<string, mixed> $context
 */
function voyager_demo_suite_root_context(array $context): string {
    return 'data-wp-context="' . esc_attr((string) wp_json_encode($context)) . '"';
}

/**
 * All workflows with a picker, or one on its own.
 */
function voyager_demo_workflows(string $only = ''): string {
    voyager_demo_suite_boot();
    $flows = require VOYAGER_DEMO_PATH . '/seeds/workflows.php';

    if ('' !== $only) {
        return '<div class="vd-flows" ' . voyager_demo_suite_root(['flows' => ['open' => $only]]) . '>' . voyager_demo_workflow($only, $flows[$only], true, 'h3') . '</div>';
    }

    $first = (string) array_key_first($flows);
    $tabs  = $html = '';
    foreach ($flows as $slug => $flow) {
        $on    = $slug === $first;
        $tabs .= sprintf(
            '<button type="button" aria-pressed="%1$s" %2$s data-wp-bind--aria-pressed="state.isOpenFlow" data-wp-on--click="actions.openFlow">%3$s</button>',
            $on ? 'true' : 'false',
            voyager_demo_suite_root_context(['flow' => $slug]),
            esc_html($flow['title'])
        );
        $html .= voyager_demo_workflow($slug, $flow, $on);
    }

    return sprintf(
        '<div class="vd-flows" %1$s data-wp-init="callbacks.flowFromHash"><div class="vd-flows__pick" role="group" aria-label="Workflows">%2$s</div>%3$s<p class="vd-small">The names and values in the records are examples. The steps are what the plugins do.</p></div>',
        voyager_demo_suite_root(['flows' => ['open' => $first]]),
        $tabs,
        $html
    );
}

/* -------------------------------------------------------------------------
 * Preview route: /preview/<block|pattern|style>/<slug>/
 * ---------------------------------------------------------------------- */

/**
 * The block markup for a preview path, or null when the path is not one.
 */
function voyager_demo_preview_markup(string $kind, string $slug): ?string {
    if ('block' === $kind) {
        $markup = isset(voyager_demo_suite_blocks()['voyager/' . $slug]) ? voyager_demo_block_demo($slug) : '';

        return '' === $markup ? null : $markup;
    }

    if ('pattern' === $kind) {
        $pattern = voyager_demo_suite_patterns()[str_replace('--', '/', $slug)] ?? null;

        return $pattern ? (string) $pattern['content'] : null;
    }

    if ('style' === $kind && isset(voyager_demo_section_styles()[$slug])) {
        return sprintf(
            '<!-- wp:group {"align":"full","className":"is-style-%1$s","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull is-style-%1$s"><!-- wp:heading --><h2 class="wp-block-heading">Built around the way you work</h2><!-- /wp:heading --><!-- wp:paragraph --><p>This passage is a plain group with a heading, two columns and a button. Pick another style to see its spacing and surface change.</p><!-- /wp:paragraph --><!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Plan</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Agree what the page is for.</p><!-- /wp:paragraph --></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Build</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Put it together from sections.</p><!-- /wp:paragraph --></div><!-- /wp:column --></div><!-- /wp:columns --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">See the plan</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->',
            esc_attr($slug)
        );
    }

    return null;
}

/**
 * Recognise the route before WordPress looks for a page. Read from the path,
 * so it needs no rewrite rule and no flush on deploy.
 *
 * @param bool $parse Whether WordPress should parse the request.
 */
function voyager_demo_preview_route($parse, \WP $wp) {
    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);

    if (preg_match('~^/preview/(block|pattern|style)/([a-z0-9_-]+)/?$~', $path, $match)) {
        $GLOBALS['voyager_demo_preview'] = [$match[1], $match[2]];
        $wp->query_vars                  = [];

        return false;
    }

    return $parse;
}
add_filter('do_parse_request', 'voyager_demo_preview_route', 10, 2);

/**
 * Print a preview: the item alone, in this theme, with its real assets.
 */
function voyager_demo_preview_render(): void {
    if (empty($GLOBALS['voyager_demo_preview'])) {
        return;
    }
    [$kind, $slug] = $GLOBALS['voyager_demo_preview'];
    $markup        = voyager_demo_preview_markup($kind, $slug);

    add_filter('show_admin_bar', '__return_false');
    header('X-Robots-Tag: noindex');
    if (null === $markup) {
        status_header(404);
        $markup = '<!-- wp:paragraph --><p>No demo is saved for this one yet.</p><!-- /wp:paragraph -->';
    }

    voyager_demo_suite_boot_preview();
    // Rendered before wp_head(), as the template canvas does, so every block's
    // styles land in the head.
    $html = do_blocks($markup);
    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('vd-preview vd-preview--' . $kind); ?>>
    <?php wp_body_open(); ?>
    <main class="wp-site-blocks is-layout-constrained has-global-padding"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks from this theme or a registered pattern. ?></main>
    <?php wp_footer(); ?>
</body>
</html>
    <?php
    exit;
}
add_action('template_redirect', 'voyager_demo_preview_render', 0);

/**
 * A preview needs the stylesheet and none of the scripts.
 */
function voyager_demo_suite_boot_preview(): void {
    wp_enqueue_style('voyager-demo-suite');
}

/* -------------------------------------------------------------------------
 * Pages this showcase replaced
 * ---------------------------------------------------------------------- */

/**
 * Old page path to the page that covers it now. The old pages are still in
 * the admin: taking a line out brings one back. Temporary redirects, for the
 * same reason.
 */
const VOYAGER_DEMO_MOVED = [
    'platform'                                 => '/',
    'ecosystem'                                => '/',
    'technology'                               => '/',
    'why-voyager'                              => '/',
    'business-value-of-ai-powered-wordpress'   => '/',
    'ai-architecture'                          => '/suite/ai/',
    'ai-content-lab'                           => '/suite/ai/',
    'wpai-integration'                         => '/suite/ai/',
    'why-the-wordpress-ai-client-matters'      => '/suite/ai/',
    'ai-demos-from-simple-to-bleeding-edge'    => '/suite/ai/',
    'dataviews-the-future-of-wordpress-admin'  => '/suite/orbit/',
    'results'                                  => '/showcase/pulse/',
    'blocks-extensions'                        => '/blocks/',
    'wp7-showcase'                             => '/blocks/',
    'pattern-library'                          => '/pattern-gallery/',
    'design-showcase'                          => '/pattern-gallery/',
    'binding-sources'                          => '/block-bindings/',
    'automation'                               => '/workflows/',
    'fleet'                                    => '/workflows/#release',
    'auto-sync'                                => '/workflows/#notion',
    'notion-platform'                          => '/workflows/#notion',
    'client-portal'                            => '/workflows/#notion',
    'ad-campaigns'                             => '/workflows/#notion',
    'showcases'                                => '/#demos',
    'showcase/tech-ecosystem'                  => '/',
    'showcase/bindings'                        => '/block-bindings/',
    'showcase/ai-agents'                       => '/workflows/#agent',
    'showcase/ai-capabilities'                 => '/suite/ai/',
    'showcase/ai-marketplace'                  => '/abilities/',
    'showcase/design-system'                   => '/suite/theme/',
    // Linked from older copy, and never built.
    'community'                                => '/showcase/open-source/',
    'learn/wordpress-development'              => '/',
    'portfolio'                                => '/blocks/#portfolio-grid',
    'audit'                                    => '/contact/',
];

function voyager_demo_moved_redirect(): void {
    $path = trim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');

    if (isset(VOYAGER_DEMO_MOVED[$path]) && ! is_preview()) {
        wp_safe_redirect(home_url(VOYAGER_DEMO_MOVED[$path]), 302, 'Voyager Demo');
        exit;
    }
}
add_action('template_redirect', 'voyager_demo_moved_redirect', 1);

/**
 * Keep the replaced pages out of the sitemap.
 *
 * @param array<string, mixed>|false $url
 * @return array<string, mixed>|false
 */
function voyager_demo_sitemap_skip_moved($url, $type, $item) {
    if ('post' !== $type || ! is_array($url) || empty($url['loc'])) {
        return $url;
    }
    $path = trim((string) wp_parse_url((string) $url['loc'], PHP_URL_PATH), '/');

    return isset(VOYAGER_DEMO_MOVED[$path]) ? false : $url;
}
add_filter('rank_math/sitemap/entry', 'voyager_demo_sitemap_skip_moved', 11, 3);
