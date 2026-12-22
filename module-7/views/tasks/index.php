<?php
/**
 * @var Task[] $models
 * @var Task $task
 * @var View $this
 * @var Category[] $categories
 */

use app\models\Category;
use app\models\Task;
use yii\helpers\BaseStringHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

$this->title = 'Просмотр новых заданий';
?>

<div class="left-column">
    <h3 class="head-main head-task">Новые задания</h3>
    <?php foreach ($models as $model): ?>
    <div class="task-card">
        <div class="header-task">
            <a href="<?=Url::toRoute(['tasks/view', 'id' => $model->id]); ?>" class="link link--block link--big">
                <?=Html::encode($model->name); ?>
            </a>
            <p class="price price--task"><?=$model->budget;?> ₽</p>
        </div>
        <p class="info-text"><?=Yii::$app->formatter->asRelativeTime($model->dt_add); ?></p>
        <p class="task-text"><?=Html::encode(BaseStringHelper::truncate($model->description, 200)); ?>
        </p>
        <div class="footer-task">
            <?php if ($model->location): ?>
                <p class="info-text town-text"><?= $model->location; ?></p>
            <?php endif ?>
            <p class="info-text category-text"><?=$model->category->name; ?></p>
            <a href="<?=Url::toRoute(['tasks/view', 'id' => $model->id]); ?>" class="button button--black">Смотреть Задание</a>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="pagination-wrapper">
        <ul class="pagination-list">
            <li class="pagination-item mark">
                <a href="#" class="link link--page"></a>
            </li>
            <li class="pagination-item">
                <a href="#" class="link link--page">1</a>
            </li>
            <li class="pagination-item pagination-item--active">
                <a href="#" class="link link--page">2</a>
            </li>
            <li class="pagination-item">
                <a href="#" class="link link--page">3</a>
            </li>
            <li class="pagination-item mark">
                <a href="#" class="link link--page"></a>
            </li>
        </ul>
    </div>
</div>
<div class="right-column">
    <div class="right-card black">
        <div class="search-form">
            <?php $form = ActiveForm::begin(); ?>
                <h4 class="head-card">Категории</h4>
                <div class="checkbox-wrapper">
                    <?=Html::activeCheckboxList($task, 'category_id', array_column($categories, 'name', 'id'),
                        ['tag' => null, 'itemOptions' => ['labelOptions' => ['class' => 'control-label']]]); ?>
                </div>
                <h4 class="head-card">Дополнительно</h4>
            <div class="checkbox-wrapper">
                    <?=$form->field($task, 'noResponses')->checkbox(['labelOptions' => ['class' => 'control-label']]); ?>
            </div>
            <div class="checkbox-wrapper">
                <?=$form->field($task, 'noLocation')->checkbox(['labelOptions' => ['class' => 'control-label']]); ?></div>
                <h4 class="head-card">Период</h4>
                    <?=$form->field($task, 'filterPeriod', ['template' => '{input}'])->dropDownList([
                        '3600' => 'За последний час', '86400' => 'За сутки', '604800' => 'За неделю'
                    ], ['prompt' => 'Выбрать']); ?>
                <input type="submit" class="button button--blue" value="Искать">
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>