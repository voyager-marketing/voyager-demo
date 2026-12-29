<?php
/**
 * Seed: Patterns. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'pattern-gallery',
    'post_type'  => 'page',
    'title'      => 'Patterns',
    'excerpt'    => 'Browse every Voyager pattern, live.',
    'menu_order' => 0,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/pattern-gallery"} /-->',
];
