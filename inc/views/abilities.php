<?php
/**
 * View: Abilities Registry (live). Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>What an agent can do here</h1><p class="vd-lead">WordPress keeps a list of the actions each plugin offers. This is that list for this site, read just now. Agents see the same one over MCP.</p></header>
<?php echo voyager_demo_ability_explorer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
</div>
