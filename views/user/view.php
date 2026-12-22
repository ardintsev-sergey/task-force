<?php

declare(strict_types=1);

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UserProfile $profile */
/** @var int $completedCount */
/** @var int $inProgressCount */
/** @var int $failedCount */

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
            </dl>
        </div>
    </div>
</div>
