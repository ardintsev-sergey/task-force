<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var app\models\TaskCreateForm $model */
/** @var array<int, string> $categories */
$this->title = 'Публикация нового задания — Taskforce';
?>

<div class="main-content main-content--center container">
    <div class="add-task-form regular-form">
        <?php $form = ActiveForm::begin([
            'id' => 'create-task-form',
            'options' => ['enctype' => 'multipart/form-data'],
            'fieldConfig' => ['labelOptions' => ['class' => 'control-label']],
        ]); ?>
        <h3 class="head-main">Публикация нового задания</h3>
        <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'description')->textarea() ?>
        <?= $form->field($model, 'categoryId')->dropDownList($categories, ['prompt' => 'Выберите категорию']) ?>
        <div class="form-group">
            <?= Html::label('Локация', 'location', ['class' => 'control-label']) ?>
            <?= Html::textInput('location', '', ['id' => 'location', 'class' => 'location-icon']) ?>
        </div>
        <div class="half-wrapper">
            <?= $form->field($model, 'budget')->textInput(['class' => 'budget-icon', 'inputmode' => 'numeric']) ?>
            <?= $form->field($model, 'deadline')->input('date', ['min' => date('Y-m-d', strtotime('tomorrow'))]) ?>
        </div>
        <?= $form->field($model, 'files[]')->fileInput(['multiple' => true, 'class' => 'new-file']) ?>
        <?= Html::submitInput('Опубликовать', ['class' => 'button button--blue']) ?>
        <?php ActiveForm::end(); ?>
    </div>
</div>
