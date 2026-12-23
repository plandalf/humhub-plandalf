<?php

use humhub\components\View;
use humhub\modules\dashboard\widgets\Sidebar as Dashboard;
use humhub\modules\space\widgets\Sidebar as Space;
use humhub\modules\stream\widgets\StreamViewer;
use plandalf\checkout\Events;

return [
    'id' => 'plandalf',
    'class' => plandalf\checkout\Module::class,
    'namespace' => 'plandalf\\checkout',
    'events' => [
        [Dashboard::class, Dashboard::EVENT_INIT, [Events::class, 'sidebar']],
        [Space::class, Space::EVENT_INIT, [Events::class, 'sidebar']],
        [StreamViewer::class, StreamViewer::EVENT_BEFORE_RUN, [Events::class, 'feed']],
        [View::class, View::EVENT_BEGIN_BODY, [Events::class, 'sitewide']],
    ],
];
