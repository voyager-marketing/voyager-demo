<?php
/**
 * View: Suite: Voyager Orbit. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_part_head('orbit') . voyager_demo_part_body('orbit'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<section class="vd-section"><h2>Score a lead</h2><p class="vd-lead">Change the answers and watch the number. Orbit's own scorer worked out every result.</p>
<?php echo voyager_demo_lead_scorer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<section class="vd-section"><h2>Every action it can take</h2><p class="vd-lead">Open one to see what it needs, and whether it only reads or can change the site.</p>
<?php echo voyager_demo_ability_explorer(['orbit']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
</div>
