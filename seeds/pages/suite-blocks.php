<?php
/**
 * Seed: Voyager Blocks. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'blocks',
    'post_type'  => 'page',
    'parent'     => 'suite',
    'title'      => 'Voyager Blocks',
    'excerpt'    => 'Blocks, patterns and live data for building pages.',
    'menu_order' => 3,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/suite-blocks"} /-->',
];
