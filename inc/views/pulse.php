<?php
/**
 * View: Pulse. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

$vd_groups = [
    'What is installed' => [
        'block_count'          => 'Voyager blocks, counting child blocks',
        'pattern_count'        => 'patterns, from every plugin and theme',
        'ability_count'        => 'abilities an agent can call',
        'binding_source_count' => 'sources a block can read from',
    ],
    'What is published' => [
        'total_content'      => 'published pages, posts and demos',
        'content_this_month' => 'of them added this month',
        'newest_post_date'   => 'when the latest one went out',
        'freshness_score'    => 'of them edited in the last 90 days',
    ],
];
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>This site counts itself</h1><p class="vd-lead">Every number here comes from one binding source, <code>voyager/pulse</code>, which this theme adds. It reads this WordPress and keeps the answer for two hours.</p></header>
<?php foreach ($vd_groups as $vd_title => $vd_keys) : ?>
<section class="vd-section"><h2><?php echo esc_html($vd_title); ?></h2>
<dl class="vd-counts">
<?php foreach ($vd_keys as $vd_key => $vd_label) : ?>
<div data-part="orbit"><dt><?php echo esc_html($vd_label); ?></dt><dd><?php echo do_blocks(voyager_demo_bound_paragraph('voyager/pulse', ['key' => $vd_key])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core renders and escapes the bound paragraph. ?></dd></div>
<?php endforeach; ?>
</dl></section>
<?php endforeach; ?>
<section class="vd-section"><h2>Use one anywhere</h2><p class="vd-lead">Paste this into any post on this site and the paragraph shows the count.</p>
<pre class="vd-pre"><code><?php echo esc_html(voyager_demo_bound_paragraph('voyager/pulse', ['key' => 'block_count'])); ?></code></pre>
<p class="vd-after"><a href="<?php echo esc_url(home_url('/block-bindings/')); ?>">See every binding source</a></p></section>
</div>
