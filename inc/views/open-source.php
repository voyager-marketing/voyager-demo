<?php
/**
 * View: Open source. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

$vd_repos = [
    ['blocks', 'Voyager Open Blocks', 'voyager-open-blocks', 'Blocks, binding sources and patterns for any WordPress site. Each one comes with written instructions an AI agent can follow.'],
    ['core', 'Voyager Wayfinder', 'voyager-wayfinder', 'Maps a WordPress site from the inside and says where each thing is edited. It only reads.'],
    ['theme', 'Voyager Demo', 'voyager-demo', 'The theme behind this site, with its patterns, its scripts and its full history.'],
];
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>The parts you can take</h1><p class="vd-lead">Three Voyager projects are public. Read the code or open an issue.</p></header>
<ul class="vd-types">
<?php foreach ($vd_repos as [$vd_part, $vd_name, $vd_slug, $vd_text]) : ?>
<li data-part="<?php echo esc_attr($vd_part); ?>"><h2><?php echo esc_html($vd_name); ?></h2><p><a href="<?php echo esc_url('https://github.com/voyager-marketing/' . $vd_slug); ?>">View on GitHub</a></p><p><?php echo esc_html($vd_text); ?></p></li>
<?php endforeach; ?>
</ul>
<section class="vd-section"><h2>The rest of the suite</h2><p class="vd-lead">The block theme, Core, Blocks, Orbit and Voyager AI come with Voyager's own builds. You can use all five on this site.</p>
<p class="vd-after"><a href="<?php echo esc_url(home_url('/suite/')); ?>">See the parts of the suite</a></p></section>
</div>
