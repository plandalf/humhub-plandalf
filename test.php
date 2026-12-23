<?php

use plandalf\checkout\Events;
use plandalf\checkout\Markup;
use plandalf\checkout\Options;

foreach (['Markup', 'Options', 'Events'] as $class) {
    require __DIR__ . "/plandalf/$class.php";
}
function check(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Failed at line ' . debug_backtrace()[0]['line']);
    }
}

$host = 'webflow-review-studio.plandalf.dev';
$link = 'https://example.org/c/photography-course-bundle-ZJqYbR5lP36/?a=b';
$settings = Options::normalize(['host' => $host, 'slots' => [
    ['type' => 'checkout', 'link' => $link, 'label' => 'Join now', 'pages' => 'dashboard'],
    ['type' => 'embed', 'link' => $link, 'pages' => 'space:12'],
    ['type' => 'timer', 'timer' => 'spring', 'pages' => 'space:13', 'position' => 'sidebar', 'show' => 'bar'],
]]);
check(Options::error($settings) === '');
check(Options::normalize($settings) === $settings);
foreach (['dashboard' => 'present', 'space:12' => 'mount', 'space:13' => 'promo'] as $page => $key) {
    $html = Options::render($settings, $page, $key === 'promo' ? 'sidebar' : 'feed');
    check(substr_count($html, "data-plandalf-$key=") === 1);
    echo $html . "\n";
}
check(!Options::render($settings, 'space:14', 'feed'));
check(!Options::render($settings, 'space:13', 'feed'));
check(!Options::render(Options::normalize([]), 'dashboard', 'feed'));
foreach (['a".plandalf.dev', 'plandalf.dev', 'a.plandalf.dev.bad', '-a.plandalf.dev', '', []] as $bad) {
    $invalid = Options::normalize(['host' => $bad] + $settings);
    check(Options::error($invalid) !== '' && !Options::render($invalid, 'dashboard', 'feed'));
}
foreach (['link' => '../bad', 'timer' => 'bad!', 'pages' => 'space:0', 'type' => 'other'] as $k => $v) {
    $invalid = $settings;
    $invalid['slots'][0][$k] = $v;
    check(Options::error($invalid) !== '');
}
$find = static fn($key) => ['students' => 12, 'a1-b2' => 13][$key] ?? null;
check(Options::pages('dashboard, https://example.org/s/students/, http://x/index.php?r=space%2Fspace&cguid=a1-b2', $find) === 'dashboard, space:12, space:13');
check(Options::pages('https://example.org/s/missing/', $find) === 'https://example.org/s/missing/');
$bad = Markup::render('checkout', ['link' => 'x', 'class' => '" onmouseover="', 'label' => '<img>', 'timer' => 'end', 'frame' => 'bad'], 'test');
foreach (['&quot; onmouseover=&quot;', '&lt;img&gt;', 'mode="test"', 'frame="modal"', 'apply-promo="end"'] as $needle) {
    check(str_contains($bad, $needle));
}
$policy = Events::extend("default-src 'self'; script-src 'nonce-example'; frame-src 'none'; object-src 'none';", $host);
check(str_contains($policy, "object-src 'none'") && str_contains($policy, "script-src-elem 'nonce-example'"));
check(Events::extend($policy, $host) === $policy);
foreach (Markup::policy($host) as $key => $values) {
    check(preg_match("/(?:^|; )$key ([^;]+)/", $policy, $match) === 1);
    check(!array_diff($values, explode(' ', $match[1])));
}
foreach (['js.stripe.com', 'hooks.stripe.com', 'api.stripe.com', '*.paypal.com', '*.paypalobjects.com', 'fonts.googleapis.com', 'fonts.gstatic.com', 'countdown.plandalf.dev', '*.r2.cloudflarestorage.com', 'data:', "'unsafe-inline'"] as $source) {
    check(str_contains($policy, $source));
}
echo "Routing, escaping, settings and policy passed\n";

if (is_file(__DIR__ . '/.sandbox/www/protected/vendor/autoload.php')) {
    require __DIR__ . '/framework-test.php';
}
