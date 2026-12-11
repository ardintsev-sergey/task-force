<?php

declare(strict_types=1);

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Task[] $tasks */
/** @var app\models\Category[] $categories */

$this->title = 'Новые задания — Taskforce';
?>

<div class="main-content container">
    <div class="left-column">
        <h3 class="head-main head-task">Новые задания</h3>

        <?php foreach ($tasks as $task): ?>
            <div class="task-card">
                <div class="header-task">
                    <a href="#" class="link link--block link--big"><?= Html::encode($task->title) ?></a>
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
                    <a href="#" class="button button--black">Смотреть Задание</a>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($tasks === []): ?>
            <p class="info-text">Пока нет новых заданий.</p>
        <?php endif; ?>
    </div>

    <div class="right-column">
        <div class="right-card black">
            <div class="search-form">
                <form action="#">
                    <h4 class="head-card">Категории</h4>
                    <div class="form-group">
                        <div class="checkbox-wrapper">
                            <?php foreach ($categories as $category): ?>
                                <label class="control-label" for="category-<?= $category->id ?>">
                                    <input type="checkbox" id="category-<?= $category->id ?>">
                                    <?= Html::encode($category->name) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <h4 class="head-card">Дополнительно</h4>
                    <div class="form-group">
                        <label class="control-label" for="without-performer">
                            <input id="without-performer" type="checkbox">
                            Без исполнителя
                        </label>
                    </div>
                    <h4 class="head-card">Период</h4>
                    <div class="form-group">
                        <label for="period-value"></label>
                        <select id="period-value">
                            <option>1 час</option>
                            <option>12 часов</option>
                            <option>24 часа</option>
                        </select>
                    </div>
                    <input type="button" class="button button--blue" value="Искать">
                </form>
            </div>
        </div>
    </div>
</div>
