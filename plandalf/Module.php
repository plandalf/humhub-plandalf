<?php

namespace plandalf\checkout;

use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public function getConfigUrl()
    {
        return Url::to(['/plandalf/config/index']);
    }

    public function options(): array
    {
        $data = json_decode((string)$this->settings->get('options', '{}'), true);
        return Options::normalize(is_array($data) ? $data : []);
    }
}
