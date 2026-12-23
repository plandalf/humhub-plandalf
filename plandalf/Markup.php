<?php

namespace plandalf\checkout;

final class Markup
{
    public const HELP = "Deadline timers need your shop's own Plandalf host.";
    public const TEST = "Add your site's address in Plandalf under Settings > Advanced > Test domains and connect "
        . "a Stripe test account. Without both the checkout is live even when you choose Test.";
    public const MODES = ['live' => 'Live', 'test' => 'Test'];
    public const OPEN = [
        'modal' => 'Centred box', 'slideout' => 'Panel from the side',
        'bottom' => 'Sheet from the bottom', 'fullscreen' => 'Full screen',
    ];
    public const SHOW = [
        'inline' => 'In the page', 'bar' => 'Floating bar', 'banner' => 'Strip at the top of the page',
    ];
    public const SIZE = [
        'standard' => 'Standard', 'compact' => 'Compact', 'wide' => 'Wide', 'fullscreen' => 'Full screen',
    ];
    public const ALIGN = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public static function host(?string $host): bool
    {
        return strlen($host ?? '') <= 253 && str_ends_with(strtolower($host ?? ''), '.plandalf.dev')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private static function slug(string $input): string
    {
        return preg_match('/^[a-zA-Z0-9_-]+$/D', $input) ? $input : '';
    }

    public static function render(string $kind, array $args, ?string $default = null): string
    {
        $args = array_filter($args, "is_string");
        $mode = $args['mode'] ?? '';
        $mode = isset(self::MODES[$mode]) ? $mode : ($default === 'test' ? 'test' : 'live');
        $link = trim($args['link'] ?? '');
        if (preg_match('~^https?://~i', $link)) {
            $link = filter_var($link, FILTER_VALIDATE_URL) && parse_url($link, PHP_URL_USER) === null ? basename((string)parse_url($link, PHP_URL_PATH)) : '';
        }
        $slug = self::slug($link);
        $timer = self::slug(trim($args['timer'] ?? ''));
        $frame = $args['frame'] ?? '';
        if ($kind === 'timer') {
            $frame = isset(self::SHOW[$frame]) ? $frame : 'inline';
            return $timer !== '' ? "<div data-plandalf-promo=\"$timer\" data-plandalf-frame=\"$frame\"></div>" : '';
        }
        if ($slug === '' || ($kind === 'checkout' && $timer === '' && !empty($args['timer']))) {
            return '';
        }
        if ($kind === 'embed') {
            return "<div style=\"margin:1em 0; isolation: isolate; width: 100%\" data-plandalf-mount=\"$slug\""
                . " data-plandalf-mode=\"$mode\"></div>";
        }
        $frame = isset(self::OPEN[$frame]) ? $frame : 'modal';
        $size = $args['size'] ?? '';
        $size = isset(self::SIZE[$size]) ? $size : 'standard';
        $align = $args['align'] ?? '';
        $align = isset(self::ALIGN[$align]) ? $align : 'left';
        $class = htmlspecialchars(trim($args['class'] ?? 'btn btn-primary'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(trim($args['label'] ?? '') ?: 'Buy now', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return "<div style=\"margin:1em 0; text-align: $align\"><button type=\"button\""
            . ($class !== '' ? " class=\"$class\"" : '')
            . ' style="float:none;width:auto;background:#12645d;color:white;padding:.7em 1.3em;border:0;'
            . 'border-radius:4px;cursor:pointer"'
            . " data-plandalf-present=\"$slug\" data-plandalf-mode=\"$mode\" data-plandalf-frame=\"$frame\""
            . " data-plandalf-size=\"$size\"" . ($timer !== '' ? " data-plandalf-apply-promo=\"$timer\"" : '')
            . ">$label</button></div>";
    }

    public static function policy(string $host): array
    {
        $origin = 'https://' . $host;

        return [
            'script-src-elem' => [$origin, 'https://js.stripe.com', 'https://*.js.stripe.com', 'https://*.paypal.com', 'https://*.paypalobjects.com'],
            'frame-src' => [$origin, 'https://js.stripe.com', 'https://*.js.stripe.com', 'https://hooks.stripe.com', 'https://*.paypal.com'],
            'connect-src' => [
                $origin,
                'https://countdown.plandalf.dev',
                'https://api.stripe.com',
                'https://*.paypal.com',
                'https://fonts.googleapis.com',
                'https://fonts.gstatic.com',
            ],
            'style-src-elem' => ["'unsafe-inline'", 'https://fonts.googleapis.com'],
            'font-src' => ['data:', 'https://fonts.gstatic.com'],
            'img-src' => ['data:', $origin, 'https://plandalf.dev', 'https://*.r2.cloudflarestorage.com', 'https://*.paypalobjects.com'],
        ];
    }
}
