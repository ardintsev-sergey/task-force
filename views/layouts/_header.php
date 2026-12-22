<?php
/** @var bool $showNavigation */
use app\models\UserProfile;
use yii\helpers\Html;
use yii\helpers\Url;

$profile = Yii::$app->user->isGuest ? null : UserProfile::findOne(Yii::$app->user->id);
?>
<header class="page-header">
    <nav class="main-nav">
        <a href="<?= Yii::$app->homeUrl ?>" class="header-logo">
            <img class="logo-image" src="<?= Yii::getAlias('@web') ?>/img/logotype.png" width=227 height=60 alt="taskforce">
        </a>
        <?php if ($showNavigation): ?>
        <div class="nav-wrapper">
            <ul class="nav-list">
                <li class="list-item<?= Yii::$app->controller->route === 'tasks/index' ? ' list-item--active' : '' ?>">
                    <a href="<?= \yii\helpers\Url::to(['/tasks/index']) ?>" class="link link--nav">Новое</a>
                </li>
                <li class="list-item">
                    <a href="#" class="link link--nav" >Мои задания</a>
                </li>
                <?php if (Yii::$app->user->identity?->isCustomer): ?>
                <li class="list-item<?= Yii::$app->controller->route === 'tasks/create' ? ' list-item--active' : '' ?>">
                    <?= Html::a('Создать задание', ['/tasks/create'], ['class' => 'link link--nav']) ?>
                </li>
                <?php endif; ?>
                <li class="list-item">
                    <a href="#" class="link link--nav" >Настройки</a>
                </li>
            </ul>
        </div>
        <?php endif; ?>
    </nav>
    <?php if ($showNavigation): ?>
    <div class="user-block">
        <a href="#">
            <img class="user-photo" src="<?= Html::encode(Url::to($profile?->getAvatarUrl() ?? '@web/img/user-photo.png')) ?>" width="55" height="55" alt="Аватар">
        </a>
        <div class="user-menu">
            <p class="user-name"><?= Html::encode($profile?->name ?? Yii::$app->user->identity?->username ?? '') ?></p>
            <div class="popup-head">
                <ul class="popup-menu">
                    <li class="menu-item">
                        <a href="#" class="link">Настройки</a>
                    </li>
                    <li class="menu-item">
                        <a href="#" class="link">Связаться с нами</a>
                    </li>
                    <li class="menu-item">
                        <?= Html::a('Выход из системы', ['/site/logout'], ['class' => 'link', 'data-method' => 'post']) ?>
                    </li>

                </ul>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>
