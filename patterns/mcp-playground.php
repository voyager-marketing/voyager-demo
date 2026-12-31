<?php
/**
 * Title: MCP Playground (live tool calls)
 * Slug: voyager-demo/mcp-playground
 * Categories: voyager-demo
 * Keywords: mcp, playground, tools, api, agents, json, interactive, live
 * Block Types: core/group
 *
 * The tool console and the three-step sequence. PHP renders the picker, the
 * requests and the fields. The Interactivity API module takes over selection
 * and the calls. The logic is in inc/mcp-playground.php.
 *
 * First-paint attributes (hidden, aria-selected, is-selected) are written here
 * on purpose: see the note at the top of assets/js/mcp-playground.js.
 *
 * The page always says whether its answers are live or recorded. A visitor may
 * change arguments in live mode only, because a recording answers one request.
 */

declare(strict_types=1);

$vd_tools = voyager_demo_mcp_tools();
$vd_mode  = voyager_demo_mcp_mode();
$vd_unread = $vd_tools && null === $vd_tools[0]['published'];

if ($vd_unread && ! headers_sent()) {
    // Keep a page that could not read the tool list out of the page cache.
    nocache_headers();
}

if ($vd_tools) {
    voyager_demo_mcp_playground_boot($vd_tools);
}

$vd_hints = [
    'readOnlyHint'    => __('Only reads', 'voyager-demo'),
    'destructiveHint' => __('Can delete or overwrite', 'voyager-demo'),
    'idempotentHint'  => __('Safe to repeat', 'voyager-demo'),
    'openWorldHint'   => __('Calls a site over the network', 'voyager-demo'),
];
?>
<!-- wp:group {"align":"full","backgroundColor":"bg-canvas","textColor":"fg-1","style":{"spacing":{"padding":{"top":"var:preset|spacing|8","bottom":"var:preset|spacing|9","left":"var:preset|spacing|5","right":"var:preset|spacing|5"}}},"layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull has-bg-canvas-background-color has-fg-1-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--8);padding-right:var(--wp--preset--spacing--5);padding-bottom:var(--wp--preset--spacing--9);padding-left:var(--wp--preset--spacing--5)">

<div class="vd-mcp" data-wp-interactive="voyager-demo/mcp-playground">

    <?php if ('recorded' === $vd_mode) : ?>
        <p class="vd-mcp__mode vd-mcp__mode--recorded">
            <span class="vd-mcp__badge"><?php esc_html_e('Recorded', 'voyager-demo'); ?></span>
            <?php
            echo esc_html(sprintf(
                /* translators: %s: capture date. */
                __('Each answer below is a real one from this demo site, recorded on %s. Run fetches the recording. It does not call the tool again.', 'voyager-demo'),
                VOYAGER_DEMO_MCP_RECORDED_AT
            ));
            ?>
        </p>
    <?php else : ?>
        <p class="vd-mcp__mode vd-mcp__mode--live">
            <span class="vd-mcp__badge"><?php esc_html_e('Live', 'voyager-demo'); ?></span>
            <?php esc_html_e('Run makes a real call and shows what came back. The tools only read, and they can only reach this demo site.', 'voyager-demo'); ?>
        </p>
    <?php endif; ?>

    <?php if ($vd_unread) : ?>
        <p class="vd-mcp__error"><?php esc_html_e('The endpoint did not answer when this page asked for its tool list, so the notes on each tool are missing. A call may fail too.', 'voyager-demo'); ?></p>
    <?php endif; ?>

    <?php if (! $vd_tools) : ?>
        <p class="vd-mcp__error"><?php esc_html_e('The endpoint offers none of this page\'s tools right now.', 'voyager-demo'); ?></p>
    <?php else : ?>

    <div class="vd-mcp__layout">

        <div class="vd-mcp__tools" role="tablist" aria-label="<?php esc_attr_e('Tools', 'voyager-demo'); ?>">
            <?php foreach ($vd_tools as $vd_index => $vd_tool) :
                $vd_slug = $vd_tool['slug'];
                ?>
                <button
                    type="button"
                    role="tab"
                    id="vd-mcp-tab-<?php echo esc_attr($vd_slug); ?>"
                    class="vd-mcp__tool<?php echo 0 === $vd_index ? ' is-selected' : ''; ?>"
                    aria-controls="vd-mcp-panel-<?php echo esc_attr($vd_slug); ?>"
                    aria-selected="<?php echo 0 === $vd_index ? 'true' : 'false'; ?>"
                    data-wp-context='<?php echo esc_attr((string) wp_json_encode(['tool' => $vd_slug])); ?>'
                    data-wp-on--click="actions.select"
                    data-wp-bind--aria-selected="state.isSelected"
                    data-wp-class--is-selected="state.isSelected"
                >
                    <span class="vd-mcp__tool-slug"><?php echo esc_html($vd_slug); ?></span>
                    <span class="vd-mcp__tool-family"><?php echo esc_html((string) ($vd_tool['published']['title'] ?? '')); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="vd-mcp__detail">

            <?php foreach ($vd_tools as $vd_index => $vd_tool) :
                $vd_slug    = $vd_tool['slug'];
                $vd_request = [
                    'jsonrpc' => '2.0',
                    'id'      => 1,
                    'method'  => 'tools/call',
                    'params'  => voyager_demo_mcp_params($vd_slug, $vd_tool['arguments']),
                ];
                ?>
                <div
                    class="vd-mcp__panel"
                    role="tabpanel"
                    id="vd-mcp-panel-<?php echo esc_attr($vd_slug); ?>"
                    aria-labelledby="vd-mcp-tab-<?php echo esc_attr($vd_slug); ?>"
                    data-wp-context='<?php echo esc_attr((string) wp_json_encode(['tool' => $vd_slug])); ?>'
                    data-wp-bind--hidden="state.isNotSelected"
                    <?php echo 0 === $vd_index ? '' : 'hidden'; ?>
                >
                    <p class="vd-mcp__summary"><?php echo esc_html($vd_tool['summary']); ?></p>
                    <p class="vd-mcp__prose"><?php echo esc_html($vd_tool['why']); ?></p>

                    <?php if (null !== $vd_tool['published']) : ?>
                        <ul class="vd-mcp__hints" aria-label="<?php esc_attr_e('What the tool says about itself', 'voyager-demo'); ?>">
                            <?php foreach ($vd_hints as $vd_hint => $vd_label) :
                                if (! is_bool($vd_tool['published']['annotations'][$vd_hint] ?? null)) {
                                    continue;
                                }
                                ?>
                                <li title="<?php echo esc_attr($vd_hint); ?>">
                                    <?php echo esc_html($vd_label); ?>
                                    <strong><?php echo esc_html($vd_tool['published']['annotations'][$vd_hint] ? __('yes', 'voyager-demo') : __('no', 'voyager-demo')); ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <h3 class="vd-mcp__label"><?php esc_html_e('What it reads', 'voyager-demo'); ?></h3>
                    <p class="vd-mcp__prose"><?php echo esc_html($vd_tool['reads']); ?></p>

                    <?php if ('live' === $vd_mode && $vd_tool['fields']) : ?>
                        <h3 class="vd-mcp__label"><?php esc_html_e('Change the request', 'voyager-demo'); ?></h3>
                        <div class="vd-mcp__fields">
                            <?php foreach ($vd_tool['fields'] as $vd_name => $vd_field) :
                                $vd_id    = 'vd-mcp-' . $vd_slug . '-' . $vd_name;
                                $vd_value = $vd_tool['arguments'][$vd_name];
                                $vd_wires = sprintf(
                                    'id="%1$s" data-wp-context="%2$s" data-wp-bind--disabled="state.isCalling" data-wp-bind--value="state.fieldValue"',
                                    esc_attr($vd_id),
                                    esc_attr((string) wp_json_encode(['tool' => $vd_slug, 'field' => $vd_name]))
                                );
                                ?>
                                <p class="vd-mcp__field<?php echo empty($vd_field['multiline']) ? '' : ' vd-mcp__field--wide'; ?>">
                                    <label for="<?php echo esc_attr($vd_id); ?>"><?php echo esc_html($vd_field['label']); ?></label>
                                    <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $vd_wires is escaped as it is built. ?>
                                    <?php if (isset($vd_field['options'])) : ?>
                                        <select <?php echo $vd_wires; ?> data-wp-on--change="actions.setField">
                                            <?php foreach ($vd_field['options'] as $vd_option => $vd_text) : ?>
                                                <option value="<?php echo esc_attr((string) $vd_option); ?>"<?php selected($vd_option, $vd_value); ?>><?php echo esc_html($vd_text); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif (! empty($vd_field['multiline'])) : ?>
                                        <textarea <?php echo $vd_wires; ?> rows="5" maxlength="<?php echo (int) $vd_field['max']; ?>" data-wp-on--input="actions.setField"><?php echo esc_textarea($vd_value); ?></textarea>
                                    <?php else : ?>
                                        <input type="text" <?php echo $vd_wires; ?> maxlength="<?php echo (int) $vd_field['max']; ?>" value="<?php echo esc_attr($vd_value); ?>" data-wp-on--input="actions.setField">
                                    <?php endif; ?>
                                    <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <h3 class="vd-mcp__label"><?php esc_html_e('The request', 'voyager-demo'); ?></h3>
                    <pre class="vd-mcp__code"><code data-wp-text="state.requestPreview"><?php echo esc_html((string) wp_json_encode($vd_request, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?></code></pre>
                </div>
            <?php endforeach; ?>

            <div class="vd-mcp__runner">
                <button
                    type="button"
                    class="vd-mcp__run"
                    data-wp-on--click="actions.run"
                    data-wp-bind--disabled="state.isCalling"
                    data-wp-text="state.buttonLabel"
                ><?php esc_html_e('Run this call', 'voyager-demo'); ?></button>

                <p class="vd-mcp__latency" role="status" data-wp-text="state.latency"></p>
            </div>

            <p class="vd-mcp__idle" data-wp-bind--hidden="state.hasResponseOrError">
                <?php esc_html_e('The answer appears here.', 'voyager-demo'); ?>
            </p>

            <p class="vd-mcp__error" role="alert" data-wp-text="state.error" data-wp-bind--hidden="state.hasNoError" hidden></p>

            <div data-wp-bind--hidden="state.hasNoResponse" hidden>
                <dl class="vd-mcp__highlights">
                    <template data-wp-each--row="state.highlights" data-wp-each-key="context.row.label">
                        <div>
                            <dt data-wp-text="context.row.label"></dt>
                            <dd data-wp-text="context.row.value"></dd>
                        </div>
                    </template>
                </dl>
                <h3 class="vd-mcp__label"><?php esc_html_e('The whole answer', 'voyager-demo'); ?></h3>
                <pre class="vd-mcp__code vd-mcp__response" tabindex="0"><code data-wp-text="state.response"></code></pre>
            </div>

        </div>
    </div>

    <section class="vd-mcp__sequence">
        <h2 class="vd-mcp__title"><?php esc_html_e('Check one answer against another', 'voyager-demo'); ?></h2>
        <p class="vd-mcp__prose"><?php esc_html_e('One call can be wrong and still look right. This runs two, then looks for both in the log this site keeps of everything an agent does here.', 'voyager-demo'); ?></p>

        <div class="vd-mcp__runner">
            <button
                type="button"
                class="vd-mcp__run"
                data-wp-on--click="actions.runSequence"
                data-wp-bind--disabled="state.isSequenceCalling"
                data-wp-text="state.sequenceButtonLabel"
            ><?php esc_html_e('Run all three steps', 'voyager-demo'); ?></button>
        </div>

        <p class="vd-mcp__error" role="alert" data-wp-text="state.sequenceError" data-wp-bind--hidden="!state.sequenceError" hidden></p>

        <div data-wp-bind--hidden="!state.sequenceVerdict" hidden>
            <p class="vd-mcp__summary" role="status" data-wp-text="state.sequenceVerdict"></p>
            <ol class="vd-mcp__steps">
                <template data-wp-each--step="state.sequenceSteps" data-wp-each-key="context.step.title">
                    <li>
                        <strong data-wp-text="context.step.title"></strong>
                        <span class="vd-mcp__tool-family" data-wp-text="context.step.source"></span>
                        <span data-wp-text="context.step.found"></span>
                        <details>
                            <summary><?php esc_html_e('The whole answer', 'voyager-demo'); ?></summary>
                            <pre class="vd-mcp__code vd-mcp__response" tabindex="0"><code data-wp-text="context.step.raw"></code></pre>
                        </details>
                    </li>
                </template>
            </ol>
        </div>
    </section>

    <?php endif; ?>

    <noscript>
        <p class="vd-mcp__mode">
            <?php esc_html_e('Running a call needs JavaScript. The abilities page lists everything an agent can do on this site, and works without it.', 'voyager-demo'); ?>
        </p>
    </noscript>

</div>

</div>
<!-- /wp:group -->
