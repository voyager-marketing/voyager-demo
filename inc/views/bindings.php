<?php
/**
 * View: Block bindings. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

$vd_live = [
    ['The company line', 'voyager/site-data', ['key' => 'company']],
    ['The phone number', 'voyager/site-data', ['key' => 'phone']],
    ['How many patterns this site has', 'voyager/pulse', ['key' => 'pattern_count']],
    ['When something was last published', 'voyager/pulse', ['key' => 'newest_post_date']],
    ['A line that depends on the hour', 'voyager/conditional', ['rule' => 'hours', 'value' => '9-17', 'content' => 'The office is open now.', 'else' => 'The office is closed. Leave a message.']],
    ['A line that depends on the day', 'voyager/conditional', ['rule' => 'days', 'value' => 'weekday', 'content' => 'It is a weekday.', 'else' => 'It is the weekend.']],
    ['One of three headlines, kept for you', 'voyager/ab-test', ['variants' => 'Marketing that shows its work|A site that keeps itself current|One system for the whole job', 'test_id' => 'playground-headline']],
];
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>Ordinary text, live values</h1><p class="vd-lead">A block binding fills a plain heading, paragraph or button from a live source. Change the source and every page that uses it follows.</p></header>

<section class="vd-section"><h2>Plain paragraphs, no custom blocks</h2><p class="vd-lead">Each value is a core paragraph. Open one to see the markup that fills it.</p>
<ul class="vd-types vd-live">
<?php
foreach ($vd_live as [$vd_label, $vd_source, $vd_args]) :
    if (! \WP_Block_Bindings_Registry::get_instance()->is_registered($vd_source)) {
        continue;
    }
    $vd_markup = voyager_demo_bound_paragraph($vd_source, $vd_args);
    $vd_value  = do_blocks($vd_markup);
    if ('' === trim(wp_strip_all_tags($vd_value))) {
        continue; // Nothing set for this one on this site.
    }
    ?>
<li data-part="blocks"><h3><?php echo esc_html($vd_label); ?></h3><div class="vd-live__value"><?php echo $vd_value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core renders and escapes the bound paragraph. ?></div>
<details><summary><?php echo esc_html($vd_source); ?></summary><pre><code><?php echo esc_html($vd_markup); ?></code></pre></details></li>
<?php endforeach; ?>
</ul></section>

<section class="vd-section"><h2>Every source on this site</h2><p class="vd-lead">Read from the registry as this page loads. A source can be ready here, or waiting for its account to be connected.</p>
<ul class="vd-types">
<?php foreach (voyager_demo_binding_inventory() as $vd_source) : ?>
<li data-part="blocks"><h3><?php echo esc_html($vd_source['label']); ?> <code><?php echo esc_html($vd_source['name']); ?></code></h3>
<p><?php echo $vd_source['ready'] ? 'Ready' : 'Not set up here'; ?></p>
<div><p><?php echo esc_html($vd_source['text']); ?></p>
<?php if ($vd_source['fields']) : ?>
<details><summary><?php echo esc_html(sprintf(_n('%d field', '%d fields', count($vd_source['fields']), 'voyager-demo'), count($vd_source['fields']))); ?></summary><ul>
<?php foreach ($vd_source['fields'] as $vd_key => $vd_field) : ?>
<li><b><?php echo esc_html($vd_field); ?></b> <code><?php echo esc_html((string) $vd_key); ?></code></li>
<?php endforeach; ?>
</ul></details>
<?php endif; ?>
</div></li>
<?php endforeach; ?>
</ul></section>

<section class="vd-section"><h2>See them together</h2>
<ul class="vd-links vd-links--wide">
<li data-part="blocks"><b><a href="<?php echo esc_url(home_url('/personalization-demo/')); ?>">Personalized page</a></b>One page that changes with the visitor, the hour and the visit.</li>
<li data-part="orbit"><b><a href="<?php echo esc_url(home_url('/showcase/pulse/')); ?>">Pulse</a></b>A source this theme adds itself, with every number on one page.</li>
<li data-part="blocks"><b><a href="<?php echo esc_url(home_url('/workflows/#notion')); ?>">Notion to WordPress</a></b>How a database row becomes a page.</li>
</ul></section>
</div>
