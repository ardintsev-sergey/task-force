<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\City;
use app\models\RegistrationForm;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\Response;

class RegistrationController extends BaseController
{
    protected array $publicActions = ['index'];

    public function actionIndex(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new RegistrationForm();
        if ($this->request->isPost && $model->load($this->request->post()) && $model->register()) {
            return $this->goHome();
        }

        $cities = City::find()->select(['id', 'name'])->orderBy(['name' => SORT_ASC])->asArray()->all();

        return $this->render('index', [
            'model' => $model,
            'cities' => ArrayHelper::map($cities, 'id', 'name'),
        ]);
    }
}
