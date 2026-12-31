# CLAUDE.md — voyager-demo

> Mission file for Claude Code and Managed Agents.
> Read this at the start of every session before taking any action.

## Project identity

- **Repo:** voyager-marketing/voyager-demo
- **Project and task links:** in the maintainers' own tracker, not in this public repo
- **Type:** wp-theme (WordPress block child theme)
- **Parent theme:** voyager-block-theme (native IntersectionObserver + CSS scroll-reveal — no GSAP; GSAP lives in voyager-blocks)
- **Sibling theme:** voyagermark (the agency marketing site at voyagermark.com)
- **Status:** Bootstrapping
- **Production:** https://demo.voyagermark.com (planned)
- **Dev/staging:** https://v3.voyagermark.com (this server)

## Mission

This theme is a **public showcase site** for the Voyager plugin suite (Orbit,
Blocks, Core). Its job is to dogfood every binding source, every AI ability,
every block pattern, every interactive feature we ship — so that prospects,
partner agencies, and developers evaluating the platform can see it working
live, in production, on a real WordPress site they can poke at.

Where voyagermark sells agency services, voyager-demo sells the platform.

It is allowed (encouraged) to be aggressive, experimental, and dense with
feature density that would feel obnoxious on a client site.

## Tech stack

- PHP 8.1+ / WordPress 7.0+ / Full Site Editing
- Parent: `voyager-block-theme` (structural canvas: templates, native IO + CSS scroll-reveal motion, block styles — no palette, no GSAP)
- Plugins: Voyager Orbit, Voyager Blocks, Voyager Core, RankMath SEO
- AI: WordPress AI Client + AI Provider for Anthropic + Abilities API + MCP Adapter
- Brand: **Voyager design-system v2** (accent #9B1750 magenta, accent-2 #8B5CF6
  violet, bg-canvas #08071A indigo hull, Voyager Display = Space Grotesk)

## Scope — what you may touch

```
- style.css          ← theme metadata
- theme.json         ← design tokens (Voyager v2 palette + fluid type scale)
- functions.php      ← theme setup, voyager/pulse binding, vd_showcase CPT
- inc/               ← the suite showcase: inc/suite.php (data, map, galleries, workflows, previews, redirects) and one view per page in inc/views/
- templates/         ← block templates (HTML)
- parts/             ← header / footer
- patterns/          ← voyager-demo/* showcase patterns (PHP)
- seeds/             ← vd_showcase seed content (wp voyager-demo seed-showcases)
- design/            ← tokens.dtcg.json: what each palette color and font is for, read by the design guide ability. Same values as theme.json; change both together
- design-system/     ← DS submodule (pinned tag; sync via wp voyager-demo sync-tokens — never edit contents)
- assets/css/        ← custom stylesheets
- assets/js/         ← custom scripts
- assets/fonts/      ← woff2 copied from design-system/assets/fonts/ at the pinned DS tag (deploy does not ship the submodule; re-copy on a DS bump)
- .github/workflows/button-contrast.yml  ← the one allowed workflow edit (VOY-1887); see "Button contrast gate" below
- .github/actions/button-contrast/       ← vendored from voyager-blank-child at a pinned sha; re-copy, never edit
```

**Never touch:** Parent theme files, the voyagermark sibling theme,
`vendor/`, `node_modules/`, `.github/workflows/` (except
`button-contrast.yml`, the single exception VOY-1887 authorized)

Two other workflows changed with the maintainers' sign-off and stay off-limits
without it: `deploy.yml` ships this theme and nothing else (plugins and the
parent theme update on the site from their own releases), and reads the deploy
host, SSH user and path from the `DEMO_HOST`, `DEMO_USER` and `DEMO_PATH`
Actions secrets. A new top-level theme directory has to be added to its copy
list.
`secret-scan.yml` runs gitleaks over the commits each pull request and each
push to main adds (run it by hand to scan the whole history).

## Button contrast gate

The "Button contrast" check renders this theme over voyager-block-theme in
WordPress Playground and fails when any button style, at rest, hovered,
focused or disabled, on any surface the theme paints, measures under 4.5:1.
It exists because demo's filled hover drifted to 4.13:1 (VOY-1870) with the
parent's own gate green.

The gate is voyager-blank-child's composite action. Private themes call it
pinned to a sha; demo is public and blank-child is private, and GitHub does
not let a public repo use a private repo's action, so demo carries a copy in
`.github/actions/button-contrast/`. `action.yml` names the source sha. To pick
up a change, re-copy the whole directory from blank-child at the new sha and
update that header. A local edit makes the copy drift from every other
theme's gate. The parent release it renders over is the `parent-tag` default
in `action.yml`; move it with the parent.

Surfaces beyond the fixture's three dark grounds are added in `functions.php`
through the `voyager_button_contrast_surfaces` filter, never in the fixture.
Run it locally with `node .github/actions/button-contrast/run.mjs` (needs `gh`
logged in, since the parent zip is private); `--known-bad` plants the control
and must exit 1.

## How the showcase is built

Every page is one line in WordPress: a pattern reference. The pattern is one
line too, a `voyager-demo/view` block that prints `inc/views/<name>.php`. So the
words ship with the theme, and a deploy updates every page without a content
write.

| Page | Pattern | View |
|---|---|---|
| / | voyager-demo/suite-home | home |
| /suite/ and /suite/{ai,orbit,blocks,core,theme}/ | voyager-demo/suite-* | index, ai, orbit, blocks, core, theme |
| /blocks/ | voyager-demo/block-gallery | block-gallery |
| /pattern-gallery/ | voyager-demo/pattern-gallery | pattern-gallery |
| /workflows/ | voyager-demo/workflows | workflows (steps in seeds/workflows.php) |
| /playground/ | voyager-demo/playground | playground |
| /abilities/ | voyager-demo/abilities-registry | abilities |
| /block-bindings/ | voyager-demo/bindings-showcase | bindings |
| /personalization-demo/ | voyager-demo/demo-personalization | personal |
| /showcase/pulse/ | voyager-demo/ecosystem-pulse | pulse |
| /showcase/behind-the-build/ | voyager-demo/behind-the-build | build |
| /showcase/open-source/ | voyager-demo/open-source | open-source |

Rules that keep it true:

- Counts, versions and lists come from the registries when the page loads. Do
  not type one into a view or a seed.
- Use the view block, not markup, in these patterns. Listing patterns runs every
  pattern file, so a pattern that lists patterns loops until memory runs out.
- WordPress keeps a theme's pattern list until the theme version changes. Bump
  `Version` in style.css when you add a pattern file. The deploy also clears it.
- A block's demo is `seeds/blocks/<slug>.html`. A new block shows up without one,
  marked as having no demo yet.
- Do not name a page `patterns`, `parts` or `assets`. The web server has
  directories with those names and answers 403 before WordPress runs.
- `/preview/<block|pattern|style>/<slug>/` renders one item for the galleries. It
  is noindex and has no rewrite rule.
- Pages this structure replaced redirect through `VOYAGER_DEMO_MOVED` in
  inc/suite.php. The posts are still in the database: remove a line to bring one
  back.
- theme.json carries the older size names (`small` to `xxxx-large`, `x-small` to
  `display-large`) as aliases, because the Blocks patterns use them. Names ending
  in "(alias)" are left out of the token counts.

`wp voyager-demo seed-showcases` creates every page from `seeds/pages/` and
`seeds/showcases/`. Deploy does not run it, so a new page is created on demo
through the Voyager MCP content tools. Keep `--` out of block-comment JSON in a
seed: the upsert path stores it as `u002du002d` (see the header of
`seeds/pages/open-blocks.php`). Pages not yet launched are listed in
`VOYAGER_DEMO_HELD_PAGES` in functions.php, which noindexes them and keeps them
out of the sitemap; launching one is removing its slug from that list.

/open-blocks/ is built from the pack's own patterns and blocks. Its pattern stage
switch is wired at render time in functions.php (`vd-stage*` classes) over the
`section-light` group style in theme.json. Its copy buttons (`vd-ob-copy`,
`vd-ob-copy-for-<item>`, `vd-ob-copy-markup`, `vd-ob-copy-prompt`) are wired the
same way: functions.php reads each pattern's markup from the registry and
assets/js/open-blocks-copy.js reveals the buttons.

### MCP playground — fixture vs live

The playground has one switch. `VOYAGER_DEMO_MCP_ENDPOINT` (wp-config.php, or
the `voyager_demo_mcp_endpoint` filter) is empty by default, which serves
recorded responses; set it to the demo-scoped **public** endpoint and the same
page starts proxying real calls. `VOYAGER_DEMO_MCP_TOKEN` is optional and
becomes a bearer header. Never point either at the private MCP surface.

The browser never talks to the endpoint. It posts a tool name to this theme's
own route (`POST /wp-json/voyager-demo/v1/mcp-playground`), which looks the
slug up in the whitelist, supplies the arguments server-side, and either
returns the fixture or proxies upstream — so no endpoint URL or token is ever
in the page source. Public and unauthenticated by design, throttled to 12
calls per address per minute.

The whitelist and the recorded payloads live in
`seeds/mcp-playground/tools.php`. Every payload is real captured output, never
an invented example, and comes from one of two places by design:

- **Three tools read this site's own registries and content**, so they are
  recorded against the demo install and their requests carry no `site_id` — the
  endpoint defaults to the calling site. The page describes itself, which is the
  premise of the demo.
- **`blocks_get_binding_stats` is recorded against v3.voyagermark.com** and
  names it explicitly, because telemetry needs traffic and a freshly seeded demo
  install honestly reports zeroes. The explainer says so on the page.

`arguments` is omitted entirely for tools that take none, so what the proxy puts
on the wire is byte-identical to the request preview the page renders.

**Re-record when the site moves on.** The three demo payloads were captured on
demo.voyagermark.com on 2026-12-29. If the endpoint's envelope
differs from `{abilityVersion, data}` they go stale silently and only a re-record
catches it.

Do not hand-edit a recorded payload to make it read better — it stops being
evidence. Change the source and re-record.

Frontend is the Interactivity API via a theme-owned script module
(`assets/js/mcp-playground.js`), unbundled ESM through WordPress's import map —
this theme has no npm pipeline. Read the header comments in that file and in
`patterns/mcp-playground.php` before editing either: first-paint attributes are
rendered in PHP on purpose, and selection is kept in store state rather than
element context. Both choices are load-bearing.

## Pattern library

This theme's own patterns use the `voyager-demo/<slug>` prefix. Reusable patterns
(hero, cta, logos, testimonials, contact, faq) come from the `voyager-blocks`
plugin via `voyager/<slug>`, and /pattern-gallery/ shows all of them.

## Block bindings

This theme registers `voyager/pulse` — composite ecosystem metrics (cities
covered, content volume, publishing velocity, freshness score, uptime, etc.).
Cached for 2 hours via transients. See `voyager_demo_compute_pulse_data()`.

`voyager/meta` and `voyager/orbit` come from elsewhere in the suite (Orbit
plugin or sibling themes). voyager-demo only owns pulse because it's the only
theme that ships the pattern consuming it.

## Fitness metric

**Primary signal:** Theme activates without errors + zero PHP warnings.

After every change:
1. `find . -name '*.php' -not -path './vendor/*' | xargs -P4 php -l`
2. `php -r "json_decode(file_get_contents('theme.json')) || exit(1);"`
3. Pattern files have Title + Slug headers

## Commit convention

Conventional Commits. Scopes: `theme`, `pattern`, `template`, `style`, `function`, `cpt`

## Brand system

Voyager brand rules live in the design system, pinned as the `design-system/`
submodule (voyager-marketing/voyager-design-system, currently v2.18.0). Its
tokens reach `theme.json` through `wp voyager-demo sync-tokens`. Use those
tokens for all colors, type, and spacing. Do not invent new values.

## Key contacts

- Design and showcase scope: the maintainers (see CONTRIBUTING or open an issue)
- Content and showcase authoring: the maintainers
