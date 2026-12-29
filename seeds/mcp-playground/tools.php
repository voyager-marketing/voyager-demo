<?php
/**
 * MCP playground — whitelisted tool catalog + recorded responses (TK-2162).
 *
 * Lives under seeds/ because it ships with the theme as authored content
 * (labels, explainers, recorded payloads) rather than as logic. It is not a
 * page seed: voyager_demo_get_showcase_seeds() only globs seeds/showcases/
 * and seeds/pages/, so this file is never upserted as a post.
 *
 * WIRE CONTRACT — the companion voyager-mcp-server task implements this.
 * The theme's REST proxy (voyager-demo/v1/mcp-playground) posts:
 *
 *     POST <endpoint>
 *     Content-Type: application/json
 *     { "tool": "<slug>", "arguments": { … } }
 *
 * and expects the Voyager ability envelope back, unchanged:
 *
 *     { "abilityVersion": "2.1.0", "data": { … } }
 *
 * `arguments` is omitted entirely when a tool needs none, so the request the
 * proxy sends matches the preview the page shows, byte for byte. Only slugs
 * present in this file are ever forwarded. The endpoint must enforce its own
 * read-only whitelist too — this list is a client-side convenience, not a
 * security boundary.
 *
 * PROVENANCE OF THE RECORDED PAYLOADS.
 * Every payload below is real captured output, not a hand-written example of
 * what a response might look like. They come from two sources, deliberately:
 *
 *   - Three tools read this site's own registries and content, so they are
 *     recorded against the demo install itself and their requests carry no
 *     `site_id` — the endpoint defaults to the calling site. The page ends up
 *     describing itself, which is the entire premise of the demo. These are the
 *     abilities' own return values, wrapped in the envelope the endpoint adds.
 *
 *   - `blocks_get_binding_stats` is recorded against v3.voyagermark.com and its
 *     request names that site explicitly. Binding telemetry needs traffic, and
 *     a freshly seeded demo install reports zeroes — a true but useless answer.
 *     The explainer says so rather than leaving the reader to wonder why one
 *     tool points somewhere else.
 *
 * None of this is live: the demo-scoped public endpoint does not exist yet.
 * `recorded_from` is rendered per tool so no visitor has to guess.
 *
 * RE-RECORD BEFORE LAUNCH. The three demo payloads currently name
 * voyager-demo.test because that is where the build runs today; on
 * demo.voyagermark.com they must be captured again so permalinks and counts
 * match the live site. If the endpoint's envelope ever differs from
 * `{abilityVersion, data}` these go stale silently — the UI cannot detect that,
 * only a re-record can.
 *
 * @package VoyagerDemo
 * @since   0.2.0
 */

declare(strict_types=1);

return [

    [
        'slug'          => 'blocks_get_binding_sources',
        'family'        => 'blocks_*',
        'recorded_from' => 'voyager-demo.test (local build)',
        'recorded_at'   => '2026-07-27',
        'summary'       => __('Lists every block binding source on this site: core\'s, Voyager\'s, and any a plugin added.', 'voyager-demo'),
        'why'           => __('A binding source is how a block gets its text from somewhere other than the post. An agent asks this first, so it only uses sources that exist. The last entry, voyager/pulse, is one this theme adds itself.', 'voyager-demo'),
        'reads'         => __('The list of binding sources. No posts, settings or visitor data.', 'voyager-demo'),
        'request'       => [
            'tool' => 'blocks_get_binding_sources',
        ],
        'recorded' => <<<'JSON'
{
  "abilityVersion": "2.1.0",
  "data": {
    "sources": [
      { "name": "voyager/post-meta-text", "label": "Voyager Post Meta", "plugin": "voyager-blocks", "uses_context": ["postId"], "description": "Voyager binding source: Voyager Post Meta" },
      { "name": "voyager/orbit", "label": "Voyager Orbit", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager Orbit" },
      { "name": "voyager/site-data", "label": "Voyager Site Data", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager Site Data" },
      { "name": "voyager/contextual-cta", "label": "Voyager Contextual CTA", "plugin": "voyager-blocks", "uses_context": ["postId", "postType"], "description": "Voyager binding source: Voyager Contextual CTA" },
      { "name": "voyager/geo", "label": "Voyager Geo", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager Geo" },
      { "name": "voyager/ai-content", "label": "Voyager AI Content", "plugin": "voyager-blocks", "uses_context": ["postId", "postType"], "description": "Voyager binding source: Voyager AI Content" },
      { "name": "voyager/notion", "label": "Voyager Notion", "plugin": "voyager-blocks", "uses_context": ["postId"], "description": "Voyager binding source: Voyager Notion" },
      { "name": "voyager/ab-test", "label": "Voyager A/B Test", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager A/B Test" },
      { "name": "voyager/analytics", "label": "Voyager Analytics", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager Analytics" },
      { "name": "voyager/meta", "label": "Voyager Meta", "plugin": "voyager-blocks", "uses_context": ["postId", "postType"], "description": "Voyager binding source: Voyager Meta" },
      { "name": "voyager/airtable", "label": "Voyager Airtable", "plugin": "voyager-blocks", "uses_context": ["postId"], "description": "Voyager binding source: Voyager Airtable" },
      { "name": "voyager/conditional", "label": "Voyager Conditional", "plugin": "voyager-blocks", "uses_context": ["postId", "postType"], "description": "Voyager binding source: Voyager Conditional" },
      { "name": "core/pattern-overrides", "label": "Pattern Overrides", "plugin": "wordpress-core", "uses_context": ["pattern/overrides"], "description": "" },
      { "name": "core/post-data", "label": "Post Data", "plugin": "wordpress-core", "uses_context": ["postId", "postType"], "description": "" },
      { "name": "core/post-meta", "label": "Post Meta", "plugin": "wordpress-core", "uses_context": ["postId", "postType"], "description": "" },
      { "name": "core/term-data", "label": "Term Data", "plugin": "wordpress-core", "uses_context": ["termId", "taxonomy"], "description": "" },
      { "name": "voyager/pulse", "label": "Voyager Pulse", "plugin": "voyager-blocks", "uses_context": [], "description": "Voyager binding source: Voyager Pulse" }
    ],
    "total": 17
  }
}
JSON,
    ],

    [
        'slug'          => 'blocks_get_binding_stats',
        'family'        => 'blocks_*',
        'recorded_from' => 'v3.voyagermark.com',
        'recorded_at'   => '2026-07-27',
        'summary'       => __('Counts binding lookups over the last 7 days: how many found a value, how many fell back, and which sources did the work.', 'voyager-demo'),
        'why'           => __('Watch fallback_count. When a binding finds no value the page shows its fallback text and still looks fine, so a count is how you notice. This request names a second site, because a demo has little traffic to count.', 'voyager-demo'),
        'reads'         => __('Totals only. Nothing about any one visitor.', 'voyager-demo'),
        'request'       => [
            'tool'      => 'blocks_get_binding_stats',
            'arguments' => ['site_id' => 'v3.voyagermark.com', 'days' => 7],
        ],
        'recorded' => <<<'JSON'
{
  "abilityVersion": "2.1.0",
  "data": {
    "total_resolutions": 309,
    "fallback_count": 132,
    "by_source": {
      "voyager/notion": 228,
      "voyager/contextual-cta": 54,
      "voyager/site-data": 24,
      "voyager/geo": 3
    },
    "pages_rendered": 4,
    "days_with_data": 1,
    "period_days": 7
  }
}
JSON,
    ],

    [
        'slug'          => 'wp_list_posts',
        'family'        => 'wp_*',
        'recorded_from' => 'voyager-demo.test (local build)',
        'recorded_at'   => '2026-07-27',
        'summary'       => __('Finds posts of any type by status, taxonomy, field or date.', 'voyager-demo'),
        'why'           => __('An agent that can list content can check it, refresh it and link it. This one asks for three of this site\'s demo pages. The answer also says how many there are in total, so a careful agent knows to ask for the next page.', 'voyager-demo'),
        'reads'         => __('Published demo pages: titles, addresses, dates and excerpts.', 'voyager-demo'),
        'request'       => [
            'tool'      => 'wp_list_posts',
            'arguments' => [
                'post_type' => 'vd_showcase',
                'per_page'  => 3,
                'orderby'   => 'menu_order',
                'order'     => 'ASC',
            ],
        ],
        'recorded' => <<<'JSON'
{
  "abilityVersion": "2.1.0",
  "data": {
    "posts": [
      {
        "ID": 9,
        "title": "Block Bindings",
        "slug": "bindings",
        "status": "publish",
        "type": "vd_showcase",
        "date": "2026-07-27 11:52:58",
        "modified": "2026-07-27 16:59:32",
        "author": 0,
        "excerpt": "Every binding source on this install feeding standard core blocks — no shortcodes, no custom render callbacks, no hard-coded values.",
        "permalink": "http://voyager-demo.test/showcase/bindings/"
      },
      {
        "ID": 13,
        "title": "Tech Ecosystem",
        "slug": "tech-ecosystem",
        "status": "publish",
        "type": "vd_showcase",
        "date": "2026-07-27 11:52:58",
        "modified": "2026-07-27 16:59:32",
        "author": 0,
        "excerpt": "The six pieces of the Voyager platform and how they actually connect — this is the literal deployment running the site you are on.",
        "permalink": "http://voyager-demo.test/showcase/tech-ecosystem/"
      },
      {
        "ID": 5,
        "title": "AI Agents",
        "slug": "ai-agents",
        "status": "publish",
        "type": "vd_showcase",
        "date": "2026-07-27 11:52:58",
        "modified": "2026-07-27 16:59:32",
        "author": 0,
        "excerpt": "The agent fleet that operates this site — what each agent does, what depends on what, and where the humans stay in the loop.",
        "permalink": "http://voyager-demo.test/showcase/ai-agents/"
      }
    ],
    "total": 9,
    "pages": 3,
    "page": 1
  }
}
JSON,
    ],

    [
        'slug'          => 'wp_get_theme_details',
        'family'        => 'wp_*',
        'recorded_from' => 'voyager-demo.test (local build)',
        'recorded_at'   => '2026-07-27',
        'summary'       => __('Lists the installed themes, with versions, parents and waiting updates.', 'voyager-demo'),
        'why'           => __('The site describes its own stack: voyager-block-theme as the parent, which brings structure and no colors, and voyager-demo on top, which brings the brand.', 'voyager-demo'),
        'reads'         => __('Theme names, versions and update status. No file contents.', 'voyager-demo'),
        'request'       => [
            'tool' => 'wp_get_theme_details',
        ],
        'recorded' => <<<'JSON'
{
  "abilityVersion": "2.1.0",
  "data": {
    "themes": [
      {
        "slug": "voyager-block-theme",
        "name": "Voyager Block Theme",
        "version": "2.0.1",
        "active": false,
        "parent_theme": null,
        "update_available": false,
        "update_version": null,
        "author": "Voyager Marketing",
        "description": "Structural canvas parent theme. Ships structural font-size and spacing scales but no color palette and no font families — child&hellip;",
        "template": "voyager-block-theme",
        "status": "inactive"
      },
      {
        "slug": "voyager-demo",
        "name": "Voyager Demo",
        "version": "0.1.0",
        "active": true,
        "parent_theme": "voyager-block-theme",
        "update_available": false,
        "update_version": null,
        "author": "Voyager Marketing",
        "description": "Public showcase site for the Voyager plugin suite (Orbit, Blocks, Core). Sibling to voyagermark — this theme dogfoods every binding&hellip;",
        "template": "voyager-block-theme",
        "status": "active"
      }
    ],
    "active_theme": "voyager-demo",
    "total": 2
  }
}
JSON,
    ],

];
