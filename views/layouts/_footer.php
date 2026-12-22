<footer class="page-footer">
        <div class="main-container page-footer__container">
            <div class="page-footer__info">
                <p class="page-footer__info-copyright">
                    © 2021, ООО «ТаскФорс»
                    Все права защищены
                </p>
                <p class="page-footer__info-use">
                    «TaskForce» — это сервис для поиска исполнителей на разовые задачи.
                    mail@taskforce.com
                </p>
            </div>
            <div class="page-footer__links">
                <ul class="links__list">
                    <li class="links__item">
                        <a href="<?= \yii\helpers\Url::to(['/tasks/index']) ?>">Задания</a>
                    </li>
                    <li class="links__item">
                        <a href="">Мой профиль</a>
                    </li>
                    <li class="links__item">
                        <a href="">Исполнители</a>
                    </li>
                    <li class="links__item">
                        <a href="<?= \yii\helpers\Url::to(['/registration/index']) ?>">Регистрация</a>
                    </li>
                    <?php if (Yii::$app->user->identity?->isCustomer): ?>
                    <li class="links__item">
                        <?= \yii\helpers\Html::a('Создать задание', ['/tasks/create']) ?>
                    </li>
                    <?php endif; ?>
                    <li class="links__item">
                        <a href="">Справка</a>
                    </li>
                </ul>
            </div>
            <div class="page-footer__copyright">
                <a href="https://htmlacademy.ru">
                    <img class="copyright-logo"
                         src="<?= Yii::getAlias('@web') ?>/img/academy-logo.png"
                         width="185" height="63"
                         alt="Логотип HTML Academy">
                </a>
            </div>
        </div>
    </footer>
