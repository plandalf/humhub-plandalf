<?php

namespace plandalf\checkout\controllers;

use humhub\modules\admin\components\Controller;
use humhub\modules\space\models\Space;
use plandalf\checkout\Options;
use Yii;
use yii\web\ForbiddenHttpException;

class ConfigController extends Controller
{
    public function actionIndex()
    {
        if (!Yii::$app->user->isAdmin()) {
            throw new ForbiddenHttpException();
        }
        $options = $this->module->options();
        $error = '';
        $request = Yii::$app->request;
        if ($request->isPost) {
            $posted = $request->post('plandalf');
            if (!is_array($posted) || !isset($posted['host'], $posted['mode'], $posted['slots']) || !is_array($posted['slots']) || count($posted['slots']) !== 3) {
                throw new \yii\web\BadRequestHttpException();
            }
            $options = Options::normalize($posted);
            foreach ($options['slots'] as &$row) {
                $row['pages'] = Options::pages($row['pages'], static fn($key) => (Space::findOne(['guid' => $key]) ?? Space::findOne(['url' => $key]))?->id);
            }
            unset($row);
            $error = Options::error($options);
            if ($error === '') {
                $this->module->settings->set('options', json_encode($options, JSON_THROW_ON_ERROR));
                $this->view->success('Plandalf settings saved.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('index', compact('options', 'error'));
    }
}
