<?php
/**
 * Seed: Blocks. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'blocks',
    'post_type'  => 'page',
    'title'      => 'Blocks',
    'excerpt'    => 'Try every Voyager block, live.',
    'menu_order' => 0,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/block-gallery"} /-->',
];
