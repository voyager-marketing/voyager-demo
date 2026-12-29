<?php
/**
 * Seed: Personalized page.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'slug'       => 'personalization-demo',
    'post_type'  => 'page',
    'title'      => 'Personalized page',
    'excerpt'    => 'One page that changes with the visitor, the hour and the visit.',
    'menu_order' => 40,
    'content'    => <<<'HTML'
<!-- wp:pattern {"slug":"voyager-demo/demo-personalization"} /-->
HTML,
];
