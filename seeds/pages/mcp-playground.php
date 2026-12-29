<?php
/**
 * Seed: /mcp-playground/ page — interactive tool-call console (TK-2162).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'post_type'  => 'page',
    'slug'       => 'mcp-playground',
    'title'      => 'MCP Playground',
    'excerpt'    => 'Fire a read-only Voyager tool call from your browser and read the raw JSON that comes back.',
    'menu_order' => 1,
    'content'    => <<<'HTML'
<!-- wp:heading {"level":1,"fontSize":"4xl","style":{"typography":{"letterSpacing":"-0.03em"}}} -->
<h1 class="wp-block-heading has-4-xl-font-size" style="letter-spacing:-0.03em">MCP Playground</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"fg-3","fontSize":"lg"} -->
<p class="has-fg-3-color has-text-color has-lg-font-size">This is what an AI agent sees when it talks to a Voyager site. Pick a tool, read the request we are about to send, send it, and read the answer exactly as the tool returned it.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"textColor":"fg-4"} -->
<p class="has-fg-4-color has-text-color">Every tool here only reads. Your browser sends a tool name to this site, and this site looks up the rest, so no private address or token is ever in the page.</p>
<!-- /wp:paragraph -->

<!-- wp:pattern {"slug":"voyager-demo/mcp-playground"} /-->

<!-- wp:paragraph {"textColor":"fg-4","fontSize":"sm"} -->
<p class="has-fg-4-color has-text-color has-sm-font-size">These are four of the tools. The <a href="/abilities/">abilities page</a> lists every action registered on this site, with what each one needs.</p>
<!-- /wp:paragraph -->
HTML,
];
