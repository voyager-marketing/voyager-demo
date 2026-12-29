<?php
/**
 * View: Suite: Voyager Core. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<?php echo voyager_demo_part_head('core') . voyager_demo_part_body('core'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<section class="vd-section"><h2>Content types on this site</h2><p class="vd-lead">Read from this site now. Open one to see the fields a block can show.</p>
<?php echo voyager_demo_core_table(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
<section class="vd-section"><h2>Watch a city page get written</h2><p class="vd-lead">Core holds the page until someone has read it.</p>
<?php echo voyager_demo_workflows('city'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</section>
</div>
