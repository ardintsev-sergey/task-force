<?php /** @var bool $showNavigation */ ?>
<header class="page-header">
    <nav class="main-nav">
        <a href="<?= Yii::$app->homeUrl ?>" class="header-logo">
            <img class="logo-image" src="<?= Yii::getAlias('@web') ?>/img/logotype.png" width=227 height=60 alt="taskforce">
        </a>
        <?php if ($showNavigation): ?>
        <div class="nav-wrapper">
            <ul class="nav-list">
                <li class="list-item list-item--active">
                    <a href="<?= \yii\helpers\Url::to(['/tasks/index']) ?>" class="link link--nav">Новое</a>
                </li>
                <li class="list-item">
                    <a href="#" class="link link--nav" >Мои задания</a>
                </li>
                <li class="list-item">
                    <a href="#" class="link link--nav" >Создать задание</a>
                </li>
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
            <img class="user-photo" src="<?= Yii::getAlias('@web') ?>/img/man-glasses.png" width="55" height="55" alt="Аватар">
        </a>
        <div class="user-menu">
            <p class="user-name">Василий</p>
            <div class="popup-head">
                <ul class="popup-menu">
                    <li class="menu-item">
                        <a href="#" class="link">Настройки</a>
                    </li>
                    <li class="menu-item">
                        <a href="#" class="link">Связаться с нами</a>
                    </li>
                    <li class="menu-item">
                        <a href="#" class="link">Выход из системы</a>
                    </li>

                </ul>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>
