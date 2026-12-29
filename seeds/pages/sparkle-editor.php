<?php
/**
 * Seed: Sparkle editor.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'sparkle-editor',
    'post_type'  => 'page',
    'title'      => 'Sparkle editor',
    'excerpt'    => 'Rewrite any line in place.',
    'menu_order' => 40,
    'content'    => <<<'HTML'
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|8","bottom":"var:preset|spacing|8"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--8);padding-bottom:var(--wp--preset--spacing--8)">
<!-- wp:heading {"level":1,"fontSize":"4xl"} -->
<h1 class="wp-block-heading has-4-xl-font-size">Rewrite a line where it stands</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"fg-3","fontSize":"lg"} -->
<p class="has-fg-3-color has-text-color has-lg-font-size">Point at any line below and press the sparkle. Pick a tone, and the line is rewritten in place. Writing needs a sign-in.</p>
<!-- /wp:paragraph -->

<!-- wp:voyager/ai-sparkle-editor {"align":"wide","testimonialQuote":"Sample text. Point here and press the sparkle to rewrite it.","testimonialAuthor":"A sample line, not a customer"} /-->

<!-- wp:paragraph {"textColor":"fg-3"} -->
<p class="has-fg-3-color has-text-color">The words come from Voyager AI, and the button and the editing come from Voyager Blocks. <a href="/suite/ai/">See what Voyager AI does</a>.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
HTML,
];
