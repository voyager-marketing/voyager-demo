<?php
/**
 * View: Suite: Voyager Blocks. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_part_head('blocks') . voyager_demo_part_body('blocks'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<section class="vd-section"><h2>Try every block</h2><p class="vd-lead">Each preview is the real block, running in this theme.</p>
<?php echo voyager_demo_block_bench(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<section class="vd-section"><h2>Where live data can come from</h2><p class="vd-lead">A binding fills an ordinary heading, paragraph or button from one of these.</p>
<ul class="vd-links vd-links--wide">
<?php foreach (voyager_demo_binding_sources() as $source => $label) : ?>
<li data-part="blocks"><b><?php echo esc_html(str_replace('Voyager ', '', $label)); ?></b> <code><?php echo esc_html($source); ?></code></li>
<?php endforeach; ?>
</ul></section>
<p class="vd-section"><a href="<?php echo esc_url(home_url('/block-bindings/')); ?>">See bindings with live values</a></p>
</div>
