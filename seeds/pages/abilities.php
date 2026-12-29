<?php
/**
 * Seed: /abilities/ page, the live ability registry (TK-2164).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'post_type'  => 'page',
    'slug'       => 'abilities',
    'title'      => 'Abilities',
    'excerpt'    => 'Every action an agent can take on this site, read from its live registry.',
    'menu_order' => 0,
    'content'    => '<!-- wp:pattern {"slug":"voyager-demo/abilities-registry"} /-->',
];
