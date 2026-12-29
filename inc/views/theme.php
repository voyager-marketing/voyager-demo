<?php
/**
 * View: Suite: Voyager Block Theme. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_part_head('theme') . voyager_demo_part_body('theme'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<section class="vd-section"><h2>Change a section with one click</h2><p class="vd-lead">Pick a style. The words stay put.</p>
<?php echo voyager_demo_style_bench(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<section class="vd-section"><h2>The tokens behind this page</h2>
<div class="vd-tokens">
<?php echo voyager_demo_token_sheet(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</div></section>
</div>
