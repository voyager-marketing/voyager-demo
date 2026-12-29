<?php
/**
 * The five parts of the suite, as the map, the part pages and the workflow
 * lanes describe them. One file, so a part is described once.
 *
 * `file` is the plugin or theme header the live version is read from.
 * `gives` maps a part to what this part hands it. The map draws a line for
 * each entry, in both directions. Counts are never written here: they come
 * from the registries at render time (voyager_demo_part_facts()).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'ai' => [
        'name'    => 'Voyager AI',
        'job'     => 'Writes, checks and answers',
        'file'    => 'voyager-ai/voyager-ai.php',
        'summary' => 'Voyager AI drafts pages and posts, checks them for search and quality, and answers questions about the site. Every action is a named ability that an agent or a person can run.',
        'alone'   => 'Drafts, SEO checks and chat all run with no other Voyager plugin active.',
        'gives'   => [
            'orbit'  => 'A record of each AI action: who asked, what ran and what it cost.',
            'core'   => 'Drafts for city, industry and neighborhood pages, with the fields filled in.',
        ],
        'does'    => [
            'Drafts content'            => 'Pages, posts, FAQs, titles, descriptions and alt text, written from a short brief and the site\'s own guidelines.',
            'Checks before publishing'  => 'Reads a finished page for quality, search and accessibility problems and says what to change.',
            'Picks the right model'     => 'Long reasoning goes to a larger model. Short, repeated jobs go to a faster one.',
            'Keeps spending in bounds'  => 'A site can have a monthly AI budget. Crossing it stops new requests and tells the admin.',
            'Keeps a record'            => 'Every run is logged with its cost. The audit log stores fingerprints of the input and output, never the text.',
            'Fails closed'              => 'If a permission check breaks, the answer is no.',
        ],
    ],
    'orbit' => [
        'name'    => 'Voyager Orbit',
        'job'     => 'Runs the site day to day',
        'file'    => 'voyager-orbit/voyager-core.php',
        'summary' => 'Orbit records every lead, says where it came from, and looks after the site: health checks, backups, updates and a safe way to edit.',
        'alone'   => 'Lead tracking and site care run on any WordPress site, with any theme.',
        'gives'   => [
            'blocks' => 'Live numbers that a block can show, and a count of where each block is used.',
            'ai'     => 'Draft copies to edit, so an agent never changes the live page directly.',
            'core'   => 'A signed identity for the site, which Core uses to fetch its updates.',
            'theme'  => 'Health checks on the site the theme is running.',
        ],
        'does'    => [
            'Captures leads'        => 'Form entries, phone clicks and email clicks, from WPForms, Gravity Forms, Contact Form 7 and Elementor forms.',
            'Finds the source'      => 'Search, ads, email, social, a referral or a direct visit, read from the visit itself.',
            'Scores each lead'      => 'A number from 0 to 100, so the best ones are answered first.',
            'Edits on a copy'       => 'An agent\'s change lands on a draft copy. A person approves it or throws it away.',
            'Watches the site'      => 'Health checks, an activity log and login protection, in one admin screen.',
            'Keeps it recoverable'  => 'Backups can be started and checked from the same place.',
        ],
    ],
    'blocks' => [
        'name'    => 'Voyager Blocks',
        'job'     => 'Builds the pages',
        'file'    => 'voyager-blocks/voyager-blocks.php',
        'summary' => 'Blocks is the kit pages are made from: custom blocks, ready-made patterns, and bindings that put live data inside an ordinary paragraph or heading.',
        'alone'   => 'Every block and pattern works in any block theme, and takes on that theme\'s colors and type.',
        'gives'   => [
            'ai'    => 'A catalog of its blocks and a design guide that any agent can read before it builds.',
            'theme' => 'Sections that use the theme\'s tokens, so one palette change repaints them all.',
        ],
        'does'    => [
            'Custom blocks'        => 'Heroes, counters, pricing, testimonials, portfolios and motion, all editable in the block editor.',
            'Ready-made patterns'  => 'Whole sections and pages to drop in and rewrite.',
            'Live data in text'    => 'A binding fills a heading or button from a field, a report, Notion, Airtable or the visitor\'s location.',
            'Motion with an off switch' => 'Visitors who ask for reduced motion get the finished page, with nothing hidden.',
            'Loads what it needs'  => 'A page downloads scripts only for the blocks it uses.',
            'Reads like a catalog' => 'Agents can list the blocks, their settings and the rules for using them.',
        ],
    ],
    'core' => [
        'name'    => 'Voyager Core',
        'job'     => 'Holds the content',
        'file'    => 'voyager-core/voyager-core.php',
        'summary' => 'Core gives a site its content types: projects, services, team, testimonials and local pages, each with the fields it needs. It has no design of its own.',
        'alone'   => 'The content types work in any theme. Switch off the ones a site does not need.',
        'gives'   => [
            'blocks' => 'Named fields that a block can show, such as a city, a headline or a price range.',
            'ai'     => 'A hold on city pages until a person has read them, and an editor role that cannot publish.',
        ],
        'does'    => [
            'Seven content types'       => 'Portfolio, team, services, testimonials, service areas, industry pages and neighborhoods.',
            'Fields made for blocks'    => 'Each type lists the fields a block may show, so no template code is needed.',
            'A person signs off'        => 'A city page goes back to draft if it is published before someone marks it reviewed.',
            'A limited role for AI'     => 'The AI editor can write and revise. It cannot publish or delete.',
            'Switches, not settings'    => 'Every content type has one on and off switch.',
            'Content outlives the plugin' => 'Removing Core removes its options. It keeps everything you wrote.',
        ],
    ],
    'theme' => [
        'name'    => 'Voyager Block Theme',
        'job'     => 'Sets the look',
        'file'    => 'theme',
        'summary' => 'The theme is the canvas: templates, spacing, type scale and section styles. A child theme like this one adds the brand on top.',
        'alone'   => 'It is a complete block theme. Every template opens in the Site Editor.',
        'gives'   => [
            'blocks' => 'Colors, type and spacing, passed down as named tokens.',
            'core'   => 'A plain page layout for each content type, ready for a child theme to dress.',
        ],
        'does'    => [
            'Tokens, not hard-coded color' => 'Colors, type and spacing are named once. Everything else refers to the names.',
            'Section styles'     => 'Compact, standard, panel, spacious and hero: one click changes a section\'s rhythm.',
            'Brand in a child theme' => 'A client\'s look lives in a small child theme, so the parent can update underneath it.',
            'Quiet motion'       => 'Sections ease in with CSS alone. No animation library is loaded.',
            'Readable buttons'   => 'A check measures button contrast in every state before a change is accepted.',
            'Fully editable'     => 'Headers, footers and templates are blocks.',
        ],
    ],
];
