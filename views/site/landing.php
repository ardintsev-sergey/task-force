<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/** @var app\models\LoginForm $model */
/** @var bool $openLogin */
$this->title = 'Taskforce — Работа там, где ты!';
?>
    <main>
        <div class="landing-container">
           <div class="landing-top">
            <h1>Работа для всех.<br>
                Найди исполнителя на любую задачу.</h1>
               <p>Сломался кран на кухне? Надо отправить документы? Нет времени самому гулять с собакой?
                   У нас вы быстро найдёте исполнителя для любой жизненной ситуации?<br>
                   Быстро, безопасно и с гарантией. Просто, как раз, два, три. </p>
               <a class="button" href="<?= Url::to(['/registration/index']) ?>">Создать аккаунт</a>
           </div>
           <div class="landing-center">
               <div class="landing-instruction">
                    <div class="landing-instruction-step">
                        <div class="instruction-circle circle-request"></div>
                        <div class="instruction-description">
                            <h3>Публикация заявки</h3>
                            <p>Создайте новую заявку.</p>
                            <p>Опишите в ней все детали
                                и  стоимость работы.</p>
                        </div>
                    </div>
                   <div class="landing-instruction-step">
                       <div class="instruction-circle  circle-choice"></div>
                       <div class="instruction-description">
                           <h3>Выбор исполнителя</h3>
                           <p>Получайте отклики от мастеров.</p>
                           <p>Выберите подходящего<br>
                               вам исполнителя.</p>
                       </div>
                   </div>
                   <div class="landing-instruction-step">
                       <div class="instruction-circle  circle-discussion"></div>
                       <div class="instruction-description">
                           <h3>Обсуждение деталей</h3>
                           <p>Обсудите все детали работы<br>
                               в нашем внутреннем чате.</p>
                       </div>
                   </div>
                   <div class="landing-instruction-step">
                       <div class="instruction-circle circle-payment"></div>
                       <div class="instruction-description">
                           <h3>Оплата&nbsp;работы</h3>
                           <p>По завершении работы оплатите
                               услугу и закройте задание</p>
                       </div>
                   </div>
               </div>
               <div class="landing-notice">
                <div class="landing-notice-card card-executor">
                    <h3>Исполнителям</h3>
                    <ul class="notice-card-list">
                        <li>
                            Большой выбор заданий
                        </li>
                        <li>
                            Работайте где  удобно
                        </li>
                        <li>
                            Свободный график
                        </li>
                        <li>
                            Удалённая работа
                        </li>
                        <li>
                            Гарантия оплаты
                        </li>
                    </ul>
                </div>
                <div class="landing-notice-card card-customer">
                    <h3>Заказчикам</h3>
                    <ul class="notice-card-list">
                        <li>
                            Исполнители на любую задачу
                        </li>
                        <li>
                            Достоверные отзывы
                        </li>
                        <li>
                            Оплата по факту работы
                        </li>
                        <li>
                            Экономия времени и денег
                        </li>
                        <li>
                            Выгодные цены
                        </li>
                    </ul>
                </div>
               </div>
           </div>
        </div>
    </main>
    <section class="modal enter-form form-modal" id="enter-form" role="dialog" aria-labelledby="login-title" <?= $openLogin ? 'style="display: block"' : '' ?>>
        <h2 id="login-title">Вход на сайт</h2>
        <?php $form = ActiveForm::begin([
            'id' => 'login-form',
            'action' => ['/site/login'],
            'fieldConfig' => [
                'labelOptions' => ['class' => 'form-modal-description'],
                'inputOptions' => ['class' => 'enter-form-email input input-middle'],
            ],
        ]); ?>
        <?= $form->field($model, 'username')->input('email', ['autocomplete' => 'email']) ?>
        <?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'current-password', 'value' => '']) ?>
        <p id="login-request-error" role="alert" hidden></p>
        <?= Html::submitButton('Войти', ['class' => 'button']) ?>
        <?php ActiveForm::end(); ?>
        <button class="form-modal-close" type="button">Закрыть</button>
    </section>
