<?php
/**
 * View: Suite: Voyager AI. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_part_head('ai') . voyager_demo_part_body('ai'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<section class="vd-section"><h2>Watch an agent make an edit</h2><p class="vd-lead">The agent works on a copy, and a person has the last word.</p>
<?php echo voyager_demo_workflows('agent'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<section class="vd-section"><h2>Every action it can take</h2><p class="vd-lead">Open one to see what it needs. The same list is what an agent reads.</p>
<?php echo voyager_demo_ability_explorer(['ai']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<p class="vd-section"><a href="<?php echo esc_url(home_url('/mcp-playground/')); ?>">See what a call and its answer look like</a></p>
</div>
