<?php
/**
 * Seed: AI hero writer.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'ai-live-demo',
    'post_type'  => 'page',
    'title'      => 'AI hero writer',
    'excerpt'    => 'Describe a business and get a page opener.',
    'menu_order' => 40,
    'content'    => <<<'HTML'
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|8","bottom":"var:preset|spacing|8"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--8);padding-bottom:var(--wp--preset--spacing--8)">
<!-- wp:heading {"level":1,"fontSize":"4xl"} -->
<h1 class="wp-block-heading has-4-xl-font-size">Describe a business, get a page opener</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"fg-3","fontSize":"lg"} -->
<p class="has-fg-3-color has-text-color has-lg-font-size">Type a sentence about a business and stop. The headline, the text, the button and the numbers fill in below. Writing needs a sign-in.</p>
<!-- /wp:paragraph -->

<!-- wp:voyager/ai-live-preview {"businessDescription":""} /-->

<!-- wp:paragraph {"textColor":"fg-3"} -->
<p class="has-fg-3-color has-text-color">Try "A family bakery in Austin that delivers before 8 AM". The words are a draft to edit, and any number in it is an example.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"textColor":"fg-3"} -->
<p class="has-fg-3-color has-text-color"><a href="/suite/ai/">See what Voyager AI does</a>, or <a href="/abilities/">search every ability on this site</a>.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
HTML,
];
