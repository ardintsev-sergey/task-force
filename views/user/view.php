<?php

declare(strict_types=1);

use app\helpers\UIHelper;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UserProfile $profile */
/** @var int $completedCount */
/** @var int $inProgressCount */
/** @var int $failedCount */
/** @var array|null $rating */
/** @var int|null $ratingPosition */
/** @var app\models\Task[] $reviews */

$this->title = $profile->name . ' — Taskforce';
?>

<div class="main-content container">
    <div class="left-column">
        <h3 class="head-main"><?= Html::encode($profile->name) ?></h3>
        <div class="user-card">
            <div class="photo-rate">
                <?= Html::img($profile->getAvatarUrl(), [
                    'class' => 'card-photo',
                    'width' => 191,
                    'height' => 190,
                    'alt' => 'Фото пользователя',
                ]) ?>
                <?php if ($rating !== null): ?>
                    <div class="card-rate">
                        <?= UIHelper::stars((float) $rating['rating'], 'big') ?>
                        <span class="current-rate"><?= Html::encode(round((float) $rating['rating'], 1)) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($profile->about !== null): ?>
                <p class="user-description"><?= nl2br(Html::encode($profile->about)) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($profile->city !== null): ?>
            <div class="specialization-bio">
                <div class="bio">
                    <p class="head-info">Город</p>
                    <p class="bio-info"><?= Html::encode($profile->city->name) ?></p>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($reviews !== []): ?>
            <h4 class="head-regular">Отзывы заказчиков</h4>
            <?php foreach ($reviews as $review): ?>
                <div class="response-card">
                    <?= Html::img($review->customer?->getAvatarUrl() ?? '@web/img/user-photo.png', [
                        'class' => 'customer-photo', 'width' => 120, 'height' => 127, 'alt' => 'Фото заказчика',
                    ]) ?>
                    <div class="feedback-wrapper">
                        <?php if ($review->customer !== null): ?>
                            <?= Html::a(Html::encode($review->customer->name), ['/user/view', 'id' => $review->customer->id], ['class' => 'link link--block link--big']) ?>
                        <?php endif; ?>
                        <p class="feedback">«<?= nl2br(Html::encode($review->completion_comment)) ?>»</p>
                        <p class="task">Задание <?= Html::a(Html::encode($review->title), ['/tasks/view', 'id' => $review->id], ['class' => 'link link--small']) ?> выполнено</p>
                    </div>
                    <div class="feedback-wrapper">
                        <?= UIHelper::stars((float) $review->completion_rating) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="right-column">
        <div class="right-card black">
            <h4 class="head-card">Статистика исполнителя</h4>
            <dl class="black-list">
                <dt>Выполнено заданий</dt>
                <dd><?= $completedCount ?></dd>
                <dt>Заданий в работе</dt>
                <dd><?= $inProgressCount ?></dd>
                <dt>Провалено заданий</dt>
                <dd><?= $failedCount ?></dd>
                <?php if ($ratingPosition !== null): ?>
                    <dt>Место в рейтинге</dt>
                    <dd><?= $ratingPosition ?> место</dd>
                    <dt>Отзывы</dt>
                    <dd><?= Html::encode(UIHelper::reviewCount((int) $rating['review_count'])) ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>
</div>
