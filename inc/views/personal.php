<?php
/**
 * View: Personalized page. Printed by the voyager-demo/view block (inc/suite.php).
 *
 * @package VoyagerDemo
 */

declare(strict_types=1);

$vd_visitor = voyager_demo_visitor();
$vd_line    = static fn (string $source, array $args): string => do_blocks(voyager_demo_bound_paragraph($source, $args));
$vd_open    = ['rule' => 'hours', 'value' => '9-17', 'content' => 'We are open now. Call and someone answers.', 'else' => 'We are closed for the night. Leave a note and we call you back.'];
$vd_day     = ['rule' => 'days', 'value' => 'weekday', 'content' => 'Same-day visits this week.', 'else' => 'Weekend visits by appointment.'];
$vd_signed  = ['rule' => 'logged_in', 'value' => 'yes', 'content' => 'Welcome back.', 'else' => 'New here? Start with a short call.'];
$vd_why     = [
    ['Headline', 'voyager/ab-test', 'One of three. You keep the same one each visit, so a test stays fair.'],
    ['Opening hours', 'voyager/conditional', 'Changes at 9 AM and 5 PM, on the site\'s clock.'],
    ['This week', 'voyager/conditional', 'Changes at the weekend.'],
    ['Greeting', 'voyager/conditional', 'Changes when someone is signed in.'],
    ['Button', 'voyager/ab-test', 'A second test, drawn on its own.'],
];
?>
<div class="vd-wrap alignfull">
<header class="vd-intro"><h1>One page, many versions</h1><p class="vd-lead">The server picks each line before the page is sent. No outside testing tool runs in the browser.</p></header>
<div class="vd-persona">
<div class="vd-persona__page" aria-label="<?php esc_attr_e('Example page', 'voyager-demo'); ?>">
<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- core renders and escapes each bound paragraph.
echo '<div class="vd-persona__greeting">' . $vd_line('voyager/conditional', $vd_signed) . '</div>';
echo '<div class="vd-persona__headline">' . $vd_line('voyager/ab-test', ['variants' => 'A roof that lasts the winter|Storm damage, fixed this week|Know the price before we start', 'test_id' => 'demo-headline']) . '</div>';
echo $vd_line('voyager/conditional', $vd_open);
echo $vd_line('voyager/conditional', $vd_day);
echo '<div class="vd-persona__button">' . $vd_line('voyager/ab-test', ['variants' => 'Get a quote|Book a visit|Ask a question', 'test_id' => 'demo-button']) . '</div>';
// phpcs:enable
?>
</div>
<div class="vd-persona__why">
<h2>Why you see this</h2>
<ul class="vd-links">
<?php foreach ($vd_why as [$vd_name, $vd_source, $vd_text]) : ?>
<li data-part="blocks"><b><?php echo esc_html($vd_name); ?></b><?php echo esc_html($vd_text); ?> <code><?php echo esc_html($vd_source); ?></code></li>
<?php endforeach; ?>
</ul>
<p class="vd-after"><a href="<?php echo esc_url(add_query_arg('visitor', $vd_visitor + 1, home_url('/personalization-demo/'))); ?>">Show what another visitor gets</a><?php if ($vd_visitor) : ?><br><a href="<?php echo esc_url(home_url('/personalization-demo/')); ?>">Back to my version</a><?php endif; ?></p>
</div>
</div>
<p class="vd-section"><a href="<?php echo esc_url(home_url('/block-bindings/')); ?>">See every source a line can come from</a></p>
</div>
