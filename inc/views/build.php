<?php
/**
 * View: Behind the build. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

$vd_steps = [
    ['theme', 'Tokens first', 'Colors, type and spacing come from the Voyager design system and land in one <code>theme.json</code>. No page carries a color of its own.', 'theme.json'],
    ['theme', 'Pages are patterns', 'Each page in WordPress is one line that names a pattern. The words and layout ship with the theme, so every deploy brings them along.', 'patterns/'],
    ['blocks', 'Galleries read the registry', 'The block, pattern and ability lists are built from what is registered when the page loads. A new release shows up here by itself.', 'inc/suite.php'],
    ['core', 'Moving parts use the Interactivity API', 'The map, the galleries and the workflows share one small script. It loads only on the pages that use it.', 'assets/js/suite.js'],
    ['orbit', 'Checks run before a merge', 'One of them measures every button in every state against every surface, and fails below 4.5:1 contrast.', '.github/workflows/'],
    ['ai', 'Agents write, people decide', 'Coding agents open the pull requests. The history on GitHub shows each one.', 'pull requests'],
];
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>How this site is built</h1><p class="vd-lead">It is a block theme with one job: show the suite as it is today. The source is public.</p></header>
<ol class="vd-types vd-build">
<?php foreach ($vd_steps as [$vd_part, $vd_title, $vd_text, $vd_where]) : ?>
<li data-part="<?php echo esc_attr($vd_part); ?>"><h2><?php echo esc_html($vd_title); ?></h2><p><code><?php echo esc_html($vd_where); ?></code></p><p><?php echo wp_kses($vd_text, ['code' => []]); ?></p></li>
<?php endforeach; ?>
</ol>
<section class="vd-section"><h2>What is running now</h2>
<ul class="vd-links vd-links--wide">
<?php foreach (voyager_demo_suite_parts() as $vd_slug => $vd_part) : ?>
<li data-part="<?php echo esc_attr($vd_slug); ?>"><b><a href="<?php echo esc_url(home_url('/suite/' . $vd_slug . '/')); ?>"><?php echo esc_html($vd_part['name']); ?></a></b><?php echo esc_html(voyager_demo_part_factline($vd_slug)); ?></li>
<?php endforeach; ?>
</ul>
<p class="vd-after"><a href="https://github.com/voyager-marketing/voyager-demo">Read the source on GitHub</a></p></section>
</div>
