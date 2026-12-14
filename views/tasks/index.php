<?php

declare(strict_types=1);

use app\models\TaskFilterForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Task[] $tasks */
/** @var array<int, string> $categories */
/** @var TaskFilterForm $filter */

$this->title = 'Новые задания — Taskforce';
?>

<div class="main-content container">
    <div class="left-column">
        <h3 class="head-main head-task">Новые задания</h3>

        <?php foreach ($tasks as $task): ?>
            <?php $taskUrl = ['/tasks/view', 'id' => $task->id]; ?>
            <div class="task-card">
                <div class="header-task">
                    <?= Html::a(Html::encode($task->title), $taskUrl, ['class' => 'link link--block link--big']) ?>
                    <?php if ($task->budget !== null): ?>
                        <p class="price price--task"><?= Html::encode($task->budget) ?> ₽</p>
                    <?php endif; ?>
                </div>
                <p class="info-text"><span class="current-time"><?= Html::encode(Yii::$app->formatter->asRelativeTime($task->created_at)) ?></span></p>
                <p class="task-text"><?= Html::encode($task->description) ?></p>
                <div class="footer-task">
                    <?php if ($task->city !== null): ?>
                        <p class="info-text town-text"><?= Html::encode($task->city->name) ?></p>
                    <?php endif; ?>
                    <p class="info-text category-text"><?= Html::encode($task->category->name) ?></p>
                    <?= Html::a('Смотреть Задание', $taskUrl, ['class' => 'button button--black']) ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($tasks === []): ?>
            <p class="info-text">Новые задания не найдены.</p>
        <?php endif; ?>
    </div>

    <div class="right-column">
        <div class="right-card black">
            <div class="search-form">
                <?= Html::beginForm(['/tasks/index'], 'get') ?>
                    <h4 class="head-card">Категории</h4>
                    <div class="form-group">
                        <?= Html::activeCheckboxList($filter, 'categoryIds', $categories, [
                            'class' => 'checkbox-wrapper',
                            'unselect' => null,
                            'itemOptions' => ['labelOptions' => ['class' => 'control-label']],
                        ]) ?>
                    </div>
                    <h4 class="head-card">Дополнительно</h4>
                    <div class="form-group">
                        <?= Html::activeCheckbox($filter, 'withoutPerformer', [
                            'label' => 'Без исполнителя',
                            'labelOptions' => ['class' => 'control-label'],
                            'uncheck' => null,
                        ]) ?>
                    </div>
                    <h4 class="head-card">Период</h4>
                    <div class="form-group">
                        <?= Html::activeDropDownList($filter, 'period', TaskFilterForm::PERIODS, [
                            'aria-label' => 'Период',
                        ]) ?>
                    </div>
                    <?= Html::submitInput('Искать', ['class' => 'button button--blue']) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
