<?php
/**
 * Seed: Notion form.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'notion-pipeline-demo',
    'post_type'  => 'page',
    'title'      => 'Notion form',
    'excerpt'    => 'A form that builds itself from a Notion database.',
    'menu_order' => 40,
    'content'    => <<<'HTML'
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|8","bottom":"var:preset|spacing|8"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--8);padding-bottom:var(--wp--preset--spacing--8)">
<!-- wp:heading {"level":1,"fontSize":"4xl"} -->
<h1 class="wp-block-heading has-4-xl-font-size">A form that reads its own database</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"fg-3","fontSize":"lg"} -->
<p class="has-fg-3-color has-text-color has-lg-font-size">This form gets its fields from a Notion database. Add a property in Notion and a field appears here. Filling it in needs an administrator sign-in.</p>
<!-- /wp:paragraph -->

<!-- wp:voyager/notion-form {"title":"Create a page from Notion","subtitle":"The fields come from the connected database.","databaseAlias":"content"} /-->

<!-- wp:paragraph {"textColor":"fg-3"} -->
<p class="has-fg-3-color has-text-color"><a href="/workflows/#notion">Step through what happens after a row is saved</a>.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
HTML,
];
