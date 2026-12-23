<?php

namespace plandalf\checkout;

final class Options
{
    public const TYPES = [
        '' => 'Off',
        'checkout' => 'Buy button (opens a Checkout)',
        'embed' => 'Inline Checkout (pay on this page)',
        'timer' => 'Deadline timer (show time remaining)',
    ];
    public const LOCATIONS = ['feed' => 'Above the feed', 'sidebar' => 'Sidebar (desktop)'];
    public const DEFAULTS = [
        'type' => '', 'link' => '', 'timer' => '', 'label' => 'Buy now',
        'open' => 'modal', 'show' => 'inline', 'size' => 'standard', 'align' => 'left',
        'class' => 'btn btn-primary', 'mode' => '', 'pages' => '', 'position' => 'feed',
    ];

    public static function normalize(array $data): array
    {
        $values = array_filter($data, 'is_string');
        $result = [
            'host' => trim($values['host'] ?? (array_key_exists('host', $data) ? '' : 'admin.plandalf.dev')),
            'mode' => ($values['mode'] ?? '') === 'test' ? 'test' : 'live',
            'always' => ($values['always'] ?? '') === '1' ? '1' : '0',
        ];
        for ($i = 0; $i < 3; $i++) {
            $row = $data['slots'][$i] ?? [];
            $row = is_array($row) ? array_map('trim', array_filter($row, 'is_string')) : [];
            $result['slots'][] = array_intersect_key($row, self::DEFAULTS) + self::DEFAULTS;
        }
        return $result;
    }

    // Turn pasted space addresses into space IDs. Anything not recognised stays as typed, so error() can report it.
    public static function pages(string $pages, callable $find): string
    {
        return implode(', ', array_map(static function ($page) use ($find) {
            $page = trim($page);
            if (preg_match('~[?&]cguid=([\w-]+)~', $page, $match) || preg_match('~/s/([^/?#]+)~', $page, $match)) {
                $id = $find(rawurldecode($match[1]));
                return $id ? 'space:' . (int)$id : $page;
            }
            return $page;
        }, explode(',', $pages)));
    }

    public static function html(array $row, string $mode = 'live'): string
    {
        if (!$row['type'] || !isset(self::TYPES[$row['type']])) {
            return '';
        }
        $row['frame'] = $row['type'] === 'timer' ? $row['show'] : $row['open'];
        return Markup::render($row['type'], $row, $mode);
    }

    public static function error(array $options): string
    {
        if (!Markup::host($options['host'])) {
            return 'Enter a valid Plandalf host.';
        }
        foreach ($options['slots'] as $i => $row) {
            if ($row['type'] === '') {
                continue;
            }
            if (!self::html($row) || !isset(self::LOCATIONS[$row['position']])
                || !preg_match('/^(dashboard|space:[1-9][0-9]*)(?: *, *(dashboard|space:[1-9][0-9]*))*$/D', $row['pages'])) {
                return 'Nothing was saved yet. Check the Checkout link or Timer slug and the pages in placement ' . ($i + 1) . '.';
            }
        }
        return '';
    }

    public static function render(array $options, string $page, string $position): string
    {
        if (!Markup::host($options['host'])) {
            return '';
        }
        $html = '';
        foreach ($options['slots'] as $row) {
            if ($row['position'] === $position && in_array($page, array_map('trim', explode(',', $row['pages'])), true)) {
                $html .= self::html($row, $options['mode']);
            }
        }
        return $html;
    }
}
