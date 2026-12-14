<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\RegistrationForm $model */
/** @var array<int, string> $cities */

$this->title = 'Регистрация нового пользователя — Taskforce';
?>

<div class="container container--registration">
    <div class="center-block">
        <div class="registration-form regular-form">
            <?php $form = ActiveForm::begin([
                'id' => 'registration-form',
                'action' => ['/registration/index'],
                'fieldConfig' => [
                    'options' => ['class' => 'form-group'],
                    'labelOptions' => ['class' => 'control-label'],
                ],
            ]); ?>

            <h3 class="head-main head-task">Регистрация нового пользователя</h3>
            <?= $form->field($model, 'name')->textInput(['autocomplete' => 'name', 'maxlength' => true]) ?>

            <div class="half-wrapper">
                <?= $form->field($model, 'email')->input('email', [
                    'autocomplete' => 'email',
                    'maxlength' => true,
                ]) ?>
                <?= $form->field($model, 'cityId')->dropDownList($cities, ['prompt' => 'Выберите город']) ?>
            </div>

            <div class="half-wrapper">
                <?= $form->field($model, 'password')->passwordInput([
                    'autocomplete' => 'new-password',
                    'value' => '',
                ]) ?>
            </div>
            <div class="half-wrapper">
                <?= $form->field($model, 'passwordRepeat')->passwordInput([
                    'autocomplete' => 'new-password',
                    'value' => '',
                ]) ?>
            </div>

            <?= $form->field($model, 'isPerformer')->checkbox([
                'labelOptions' => ['class' => 'control-label checkbox-label'],
            ]) ?>
            <?= Html::submitInput('Создать аккаунт', ['class' => 'button button--blue']) ?>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
