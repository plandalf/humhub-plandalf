<?php

namespace plandalf\checkout;

use humhub\modules\dashboard\widgets\Sidebar;
use Yii;

final class Events
{
    public static function sidebar($event): void
    {
        $sidebar = $event->sender;
        $page = $sidebar instanceof Sidebar ? 'dashboard' : 'space:' . (int)$sidebar->space->id;
        $sidebar->addWidget(Placement::class, ['page' => $page], ['sortOrder' => 1]);
    }

    public static function feed($event): void
    {
        $stream = $event->sender;
        $page = match (ltrim((string)$stream->streamAction, '/')) {
            'dashboard/dashboard/stream' => 'dashboard',
            'space/space/stream' => 'space:' . (int)$stream->contentContainer->id,
            default => '',
        };
        if ($page !== '') {
            echo self::content($page, 'feed');
        }
    }

    public static function content(string $page, string $position): string
    {
        $options = Yii::$app->getModule('plandalf')->options();
        $html = Options::render($options, $page, $position);
        if ($html !== '') {
            self::load($options['host']);
        }
        // HumHub drops its side margins on phones, so keep the button off the screen edge.
        return $html === '' ? '' : '<div class="px-3 px-md-0">' . $html . '</div>';
    }

    public static function sitewide(): void
    {
        $options = Yii::$app->getModule('plandalf')->options();
        if ($options['always'] === '1' && Markup::host($options['host'])) {
            self::load($options['host']);
        }
    }

    private static function load(string $host): void
    {
        $headers = Yii::$app->response->headers;
        $key = 'Content-Security-Policy';
        $policies = $headers->get($key, [], false);
        if ($policies) {
            $headers->set($key, array_map(static fn($policy) => self::extend($policy, $host), $policies));
        }
        Yii::$app->view->registerJsFile("https://$host/js/plandalf-sdk.js", ['async' => true], 'plandalf-sdk');
    }

    // Extend only restricted fetch directives, retaining the site's nonce and fallback rules.
    public static function extend(string $policy, string $host): string
    {
        $rules = [];
        foreach (explode(';', $policy) as $rule) {
            $parts = preg_split('/\s+/', trim($rule));
            $key = strtolower(array_shift($parts));
            if ($key !== '') {
                $rules[$key] ??= $parts;
            }
        }
        $sources = Markup::policy($host);
        $sources['style-src-attr'] = ["'unsafe-inline'"];
        foreach ($sources as $key => $values) {
            $parent = match ($key) {
                'script-src-elem' => 'script-src',
                'style-src-elem', 'style-src-attr' => 'style-src',
                'frame-src' => 'child-src',
                default => 'default-src',
            };
            $base = $rules[$key] ?? $rules[$parent] ?? $rules['default-src'] ?? null;
            if ($base !== null) {
                $rules[$key] = array_unique(array_merge(array_diff($base, ["'none'"]), $values));
            }
        }
        $out = [];
        foreach ($rules as $key => $words) {
            $out[] = trim($key . ' ' . implode(' ', $words));
        }
        return implode('; ', $out);
    }
}
