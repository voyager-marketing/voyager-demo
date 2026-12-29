<?php
/**
 * Seed: Voyager Block Theme. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'theme',
    'post_type'  => 'page',
    'parent'     => 'suite',
    'title'      => 'Voyager Block Theme',
    'excerpt'    => 'Tokens, templates and section styles.',
    'menu_order' => 5,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/suite-theme"} /-->',
];
