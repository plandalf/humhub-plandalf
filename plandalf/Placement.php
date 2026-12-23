<?php

namespace plandalf\checkout;

class Placement extends \humhub\components\Widget
{
    public string $page;

    public function run()
    {
        return Events::content($this->page, 'sidebar');
    }
}
