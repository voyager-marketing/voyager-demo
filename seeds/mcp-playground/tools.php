<?php
/**
 * MCP playground: the tools the page offers, and what it says about each.
 *
 * The public endpoint decides which tools exist and what their annotations
 * are (tools/list). This file adds what the endpoint does not publish: plain
 * words, the arguments the page opens with, and which of them a visitor may
 * change. A tool missing here is not offered; a tool the endpoint stops
 * serving disappears from the live page.
 *
 *   arguments   what the request opens with, and the recording's request
 *   fields      the arguments a visitor may change, live mode only. The
 *               server accepts nothing else (voyager_demo_mcp_arguments()).
 *   highlights  label => path into `data`, shown above the raw answer. A `*`
 *               in a path takes every item of a list.
 *
 * recorded/<slug>.json is the endpoint's own `structuredContent` for exactly
 * the `arguments` below, and recorded/tools-list.json is its tools/list
 * answer. recorded/sequence.json holds one real run of the sequence: both
 * answers, and the matching rows of the site's audit log with the columns the
 * page shows. Never edit a recording by hand. Change the arguments and record
 * again, then move VOYAGER_DEMO_MCP_RECORDED_AT.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [

    [
        'slug'       => 'wp_list_posts',
        'summary'    => __('Finds content by type, status, topic, field or date.', 'voyager-demo'),
        'why'        => __('An agent that can list content can check it, refresh it and link it. The answer also says how many there are in total, so a careful agent knows to ask for the next page.', 'voyager-demo'),
        'reads'      => __('Published titles, addresses, dates and excerpts on this demo site.', 'voyager-demo'),
        'arguments'  => [
            'post_type' => 'page',
            'per_page'  => 3,
            'orderby'   => 'modified',
            'order'     => 'DESC',
        ],
        'fields'     => [
            'post_type' => [
                'label'   => __('Content type', 'voyager-demo'),
                'options' => [
                    'page'        => __('Pages', 'voyager-demo'),
                    'post'        => __('Posts', 'voyager-demo'),
                    'vd_showcase' => __('Showcases', 'voyager-demo'),
                ],
            ],
            'per_page'  => [
                'label'   => __('How many', 'voyager-demo'),
                'options' => [1 => '1', 3 => '3', 5 => '5', 10 => '10'],
            ],
        ],
        'highlights' => [
            __('Total found', 'voyager-demo') => 'total',
            __('Titles', 'voyager-demo')      => 'posts.*.title',
        ],
    ],

    [
        'slug'       => 'wp_get_post',
        'summary'    => __('Reads one page: its title, address, status and search description.', 'voyager-demo'),
        'why'        => __('Before an agent changes a page it reads the page. This is that first look.', 'voyager-demo'),
        'reads'      => __('One published page on this demo site.', 'voyager-demo'),
        'arguments'  => ['slug' => 'workflows'],
        'fields'     => [
            'slug' => [
                'label'   => __('Page', 'voyager-demo'),
                'options' => [
                    'workflows'  => __('Workflows', 'voyager-demo'),
                    'suite'      => __('The suite', 'voyager-demo'),
                    'playground' => __('Playground', 'voyager-demo'),
                    'abilities'  => __('Abilities', 'voyager-demo'),
                ],
            ],
        ],
        'highlights' => [
            __('Title', 'voyager-demo')              => 'title',
            __('Status', 'voyager-demo')             => 'status',
            __('Address', 'voyager-demo')            => 'permalink',
            __('Search description', 'voyager-demo') => 'seo.meta_description',
        ],
    ],

    [
        'slug'       => 'wp_score_seo',
        'summary'    => __('Scores a draft for search and says what to fix.', 'voyager-demo'),
        'why'        => __('An agent that writes needs a way to check its own work. The answer lists every check, whether it passed, and how to fix the ones that did not.', 'voyager-demo'),
        'reads'      => __('Only the text in the request. Nothing is saved.', 'voyager-demo'),
        'arguments'  => [
            'title'         => 'Drain cleaning in Riverton: what it costs and how long it takes',
            'focus_keyword' => 'drain cleaning',
            'html'          => '<p>Drain cleaning clears a slow or blocked pipe before it backs up. Most kitchen drains take under an hour.</p><h2>What drain cleaning costs</h2><p>The price depends on where the blockage is and how long it has been there.</p>',
        ],
        'fields'     => [
            'title'         => ['label' => __('Title', 'voyager-demo'), 'max' => 200],
            'focus_keyword' => ['label' => __('Search phrase', 'voyager-demo'), 'max' => 80],
            'html'          => ['label' => __('Draft, as text or HTML', 'voyager-demo'), 'max' => 6000, 'multiline' => true],
        ],
        'highlights' => [
            __('Score out of 100', 'voyager-demo') => 'score',
            __('Checks passed', 'voyager-demo')    => 'passed',
            __('Checks failed', 'voyager-demo')    => 'failed',
            __('Word count', 'voyager-demo')       => 'word_count',
        ],
    ],

    [
        'slug'       => 'site_get_health',
        'summary'    => __('Reports the versions this site runs and whether anything needs attention.', 'voyager-demo'),
        'why'        => __('An agent looking after a site checks this first, and again after an update.', 'voyager-demo'),
        'reads'      => __('Versions, memory, scheduled tasks, recent errors and the certificate of this demo site.', 'voyager-demo'),
        'arguments'  => [],
        'fields'     => [],
        'highlights' => [
            __('Status', 'voyager-demo')               => 'status',
            __('WordPress', 'voyager-demo')            => 'wp_version',
            __('PHP', 'voyager-demo')                  => 'php_version',
            __('Orbit', 'voyager-demo')                => 'orbit_version',
            __('Certificate days left', 'voyager-demo') => 'ssl_expiry_days',
        ],
    ],

];
