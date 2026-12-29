<?php
/**
 * View: Suite: Home. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_suite_map('<h1>Take a Voyager site apart</h1><p class="vd-lead">Five parts make this site. Each is good at one job and works alone. Pick one to see what it does and what it hands to the others.</p>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</div>
<div class="vd-wrap alignfull">
<section class="vd-section" id="follow"><h2>Follow one job through the suite</h2><p class="vd-lead">Step through it. The record grows as each part adds what it knows.</p>
<?php echo voyager_demo_workflows('lead'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<p class="vd-small"><a href="<?php echo esc_url(home_url('/workflows/')); ?>">See the other workflows</a></p></section>
</div>
<div class="vd-wrap alignfull">
<section class="vd-section" id="demos"><h2>Everything you can try here</h2>
<ul class="vd-index">
<?php foreach (voyager_demo_index() as [$path, $part, $title, $text]) : ?>
<li data-part="<?php echo esc_attr($part); ?>"><a href="<?php echo esc_url(home_url($path)); ?>"><?php echo esc_html($title); ?></a><p><?php echo esc_html($text); ?></p></li>
<?php endforeach; ?>
</ul></section>
</div>
