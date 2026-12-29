<?php
/**
 * Seed: Block bindings.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'block-bindings',
    'post_type'  => 'page',
    'title'      => 'Block bindings',
    'excerpt'    => 'Ordinary text filled from live sources.',
    'menu_order' => 40,
    'content'    => <<<'HTML'
<!-- wp:pattern {"slug":"voyager-demo/bindings-showcase"} /-->
HTML,
];
