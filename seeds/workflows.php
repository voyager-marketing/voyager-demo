<?php
/**
 * Workflows for the /workflows/ visualizer. Each step names the lane it
 * happens in: a part of the suite (keys of seeds/suite.php), or one of
 * `visitor`, `person`, `agent`, `notion`, `portal`, `fleet`.
 *
 * `adds` is what the step adds to the record that travels along the path.
 * The records are examples, and the page says so. What each step does was
 * read from the plugins' code; change the text when the code changes.
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

return [
    'lead' => [
        'title'   => 'A visitor becomes a lead',
        'summary' => 'From a search result to a scored lead, without anyone copying anything.',
        'steps'   => [
            ['visitor', 'Arrives from a search', 'Someone searches for a service and opens the page. Orbit notes where the visit came from.', ['page' => '/services/roof-repair/', 'referrer' => 'google.com']],
            ['blocks', 'Reads the page', 'The page is built from blocks. The headline and phone number are filled in by bindings.', ['read' => 'Roof repair in Austin']],
            ['visitor', 'Sends the form', 'The visitor fills in the form the site already uses. Orbit works with four common form plugins.', ['lead_type' => 'form_submit', 'name' => 'Sam Example']],
            ['orbit', 'Works out the source', 'Orbit reads campaign tags first, then the referring site. This one is organic search.', ['traffic_source' => 'organic_search']],
            ['orbit', 'Scores and saves it', 'A completed form scores 100. A phone or email click scores 85. The lead is stored on the site itself.', ['score' => 100]],
            ['portal', 'Reaches the team', 'The lead is sent on to the Voyager Portal. If that fails, Orbit keeps it and tries again.', ['synced' => true]],
        ],
    ],
    'agent' => [
        'title'   => 'An agent edits a page',
        'summary' => 'The agent does the work on a copy. A person decides if it goes live.',
        'steps'   => [
            ['agent', 'Asks what it can do', 'The agent connects over MCP and lists the site\'s abilities. Each one says what it needs and whether it writes.', ['request' => 'list abilities']],
            ['ai', 'Passes the gate', 'The site checks who is asking. Anything other than a clear yes is refused, even if the check itself breaks.', ['allowed' => true]],
            ['orbit', 'Makes a draft copy', 'Orbit duplicates the page. The live version is not touched.', ['editing' => 'draft copy']],
            ['ai', 'Writes the change', 'The new text goes into the copy.', ['changed' => 'headline, first paragraph']],
            ['ai', 'Logs the run', 'The record holds the ability, the actor and the cost, with fingerprints in place of the text.', ['logged' => 'ability, actor, cost']],
            ['person', 'Approves or discards', 'A person compares the copy with the live page and decides.', ['decision' => 'approved']],
            ['theme', 'Goes live', 'The approved copy replaces the page, in the same templates and styles.', ['status' => 'publish']],
        ],
    ],
    'city' => [
        'title'   => 'A city page gets written',
        'summary' => 'AI fills in the page. It cannot be published until someone has read it.',
        'steps'   => [
            ['person', 'Names the city', 'Someone picks a service and a city.', ['sa_city' => 'Austin', 'sa_state' => 'TX']],
            ['core', 'Creates the entry', 'Core opens a service area page with a field for each part of it.', ['post_type' => 'service_area', 'status' => 'draft']],
            ['ai', 'Fills in the fields', 'Voyager AI writes the headline, the body, the FAQ and the search description.', ['sa_hero_headline' => 'Roof repair in Austin']],
            ['core', 'Holds it', 'Publishing now would send it straight back to draft. The page has not been read.', ['sa_human_reviewed' => 'no']],
            ['person', 'Reads and marks it', 'Someone checks the facts, edits, and marks the page as reviewed.', ['sa_human_reviewed' => 'yes']],
            ['blocks', 'Shows the fields', 'One pattern serves every city. Each heading and button is bound to a field.', ['pattern' => 'service area']],
            ['theme', 'Goes live', 'The page publishes in the site\'s own design.', ['status' => 'publish']],
        ],
    ],
    'notion' => [
        'title'   => 'A Notion row becomes a page',
        'summary' => 'The team writes in Notion. The site keeps up.',
        'steps'   => [
            ['notion', 'A row is written', 'Someone adds a row to a connected Notion database.', ['Name' => 'Spring update', 'Status' => 'Published']],
            ['blocks', 'The sync finds it', 'Blocks reads the database and matches rows to pages by the Notion page id.', ['matched_by' => '_notion_page_id']],
            ['blocks', 'The page is made or updated', 'A new row makes a page. A known row updates the page it already has, so nothing is duplicated.', ['post_type' => 'notion_page']],
            ['blocks', 'A template fills in', 'Each database has a template. Its headings and text are bound to the row\'s properties.', ['template' => 'changelog']],
            ['theme', 'It appears on the site', 'The page uses the site\'s own type, color and spacing.', ['url' => '/changelog/']],
        ],
    ],
    'release' => [
        'title'   => 'An update reaches a site',
        'summary' => 'New versions run on Voyager\'s own sites before any client site gets one.',
        'steps'   => [
            ['person', 'A change is approved', 'The change is reviewed and merged.', ['change' => 'fix: card width']],
            ['fleet', 'It is tested on real WordPress', 'The built plugin is installed on a real WordPress, alone and with the rest of the suite.', ['tested' => 'alone, with suite']],
            ['fleet', 'It runs here first', 'This demo runs a new version before other sites do.', ['ring' => 'our own sites']],
            ['person', 'Someone promotes it', 'A version goes to client sites only after a person says so.', ['ring' => 'all sites']],
            ['orbit', 'Each site asks for it', 'The site signs its request. A site that is not registered gets nothing.', ['request' => 'signed']],
            ['core', 'The plugin updates', 'Core, Blocks, Orbit and Voyager AI all update the same way.', ['updated' => true]],
        ],
    ],
];
