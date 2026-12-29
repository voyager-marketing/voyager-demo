<?php
/**
 * View: Suite: Pattern gallery. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>Sections, ready to drop in</h1><p class="vd-lead">A pattern is a finished section you rewrite. These are the ones registered on this site, with their sample words.</p></header>
<?php echo voyager_demo_pattern_bench(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</div>
