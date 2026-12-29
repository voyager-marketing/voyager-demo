<?php
/**
 * Seed: Voyager Core. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'core',
    'post_type'  => 'page',
    'parent'     => 'suite',
    'title'      => 'Voyager Core',
    'excerpt'    => 'Content types and the fields blocks can show.',
    'menu_order' => 4,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/suite-core"} /-->',
];
