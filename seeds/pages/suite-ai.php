<?php
/**
 * Seed: Voyager AI. The page is one pattern, so its words ship with the theme.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'ai',
    'post_type'  => 'page',
    'parent'     => 'suite',
    'title'      => 'Voyager AI',
    'excerpt'    => 'Drafts, checks and answers, with a record of every action.',
    'menu_order' => 1,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/suite-ai"} /-->',
];
