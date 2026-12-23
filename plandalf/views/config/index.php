<?php

use humhub\helpers\Html;
use plandalf\checkout\Markup;
use plandalf\checkout\Options;

$field = static function (string $name, string $label, string $value, ?array $items = null, string $help = '') {
    $id = str_replace(['[', ']'], ['-', ''], $name);
    echo '<div class="mb-3">' . Html::label($label, $id, ['class' => 'form-label']);
    echo $items === null
        ? Html::textInput($name, $value, ['id' => $id, 'class' => 'form-control'])
        : Html::dropDownList($name, $value, $items, ['id' => $id, 'class' => 'form-select']);
    if ($help !== '') {
        echo Html::tag('div', Html::encode($help), ['class' => 'form-text']);
    }
    echo '</div>';
};
?>
<div class="panel panel-default">
    <div class="panel-heading">Plandalf</div>
    <div class="panel-body">
        <?= Html::beginForm(['index'], 'post') ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= Html::encode($error) ?></div>
        <?php endif; ?>
        <fieldset>
            <legend>Site settings</legend>
            <?php
            $field('plandalf[host]', 'Plandalf host', $options['host'], null, Markup::HELP);
            $field('plandalf[mode]', 'Default mode', $options['mode'], Markup::MODES, Markup::TEST);
            $field('plandalf[always]', 'Load on every page', $options['always'], ['0' => 'No', '1' => 'Yes']);
            ?>
        </fieldset>
        <?php foreach ($options['slots'] as $i => $row): ?>
            <fieldset>
                <legend>Placement <?= $i + 1 ?></legend>
                <?php
                $prefix = "plandalf[slots][$i]";
                $field($prefix.'[type]', 'Element type', $row['type'], Options::TYPES);
                $field($prefix.'[link]', 'Checkout link', $row['link'], null, 'Paste a link or enter the Checkout slug.');
                $field($prefix.'[timer]', 'Timer slug', $row['timer'], null, Markup::HELP.' Optional on a Buy button.');
                $field($prefix.'[label]', 'Button text', $row['label']);
                $field($prefix.'[open]', 'Opens as', $row['open'], Markup::OPEN);
                $field($prefix.'[show]', 'Shows as', $row['show'], Markup::SHOW);
                $field($prefix.'[size]', 'Checkout size', $row['size'], Markup::SIZE);
                $field($prefix.'[align]', 'Alignment', $row['align'], Markup::ALIGN);
                $field($prefix.'[class]', 'CSS class', $row['class']);
                $field($prefix.'[mode]', 'Mode', $row['mode'], ['' => 'Site default'] + Markup::MODES, Markup::TEST);
                $field($prefix.'[pages]', 'Pages', $row['pages'], null, 'Type dashboard, or open a space and paste its address. Separate pages with commas.');
                $field($prefix.'[position]', 'Position', $row['position'], Options::LOCATIONS);
                ?>
            </fieldset>
        <?php endforeach; ?>
        <?= Html::submitButton('Save', ['class' => 'btn btn-primary']) ?>
        <?= Html::endForm() ?>
    </div>
</div>
