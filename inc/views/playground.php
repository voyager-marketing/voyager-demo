<?php
/**
 * View: Suite: Playground. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>Your own WordPress, in this tab</h1><p class="vd-lead">Start a throwaway WordPress site with Open Blocks, our free block pack. Edit anything. Closing the tab clears it.</p></header>
<?php echo voyager_demo_playground_bench(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
<p class="vd-small vd-section">Open Blocks is the public part of the suite. The other plugins are not public downloads, so their demos run on this site: <a href="<?php echo esc_url(home_url('/blocks/')); ?>">try the blocks</a>.</p>
</div>
