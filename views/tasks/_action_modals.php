<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var app\models\Task $task */
/** @var array $actions */
/** @var app\models\TaskResponseForm $responseForm */
/** @var app\models\TaskCompletionForm $completionForm */

$openResponse = $responseForm->hasErrors();
$openCompletion = $completionForm->hasErrors();
?>

<?php if (isset($actions['act_response'])): ?>
<section class="pop-up pop-up--act_response pop-up--<?= $openResponse ? 'open' : 'close' ?>" role="dialog" aria-labelledby="response-title">
    <div class="pop-up--wrapper">
        <h4 id="response-title">Добавление отклика к заданию</h4>
        <p class="pop-up-text">Укажите стоимость работы и добавьте комментарий.</p>
        <div class="addition-form pop-up--form regular-form">
            <?php $form = ActiveForm::begin([
                'id' => 'task-response-form',
                'action' => ['/tasks/respond', 'id' => $task->id],
                'enableAjaxValidation' => true,
                'validationUrl' => ['/tasks/validate-response', 'id' => $task->id],
            ]); ?>
            <?= $form->field($responseForm, 'message')->textarea() ?>
            <?= $form->field($responseForm, 'price')->textInput(['inputmode' => 'numeric']) ?>
            <?= Html::submitInput('Откликнуться', ['class' => 'button button--pop-up button--blue']) ?>
            <?php ActiveForm::end(); ?>
        </div>
        <div class="button-container"><button class="button--close" type="button">Закрыть окно</button></div>
    </div>
</section>
<?php endif; ?>

<?php if (isset($actions['act_complete'])): ?>
<section class="pop-up pop-up--completion pop-up--<?= $openCompletion ? 'open' : 'close' ?>" role="dialog" aria-labelledby="completion-title">
    <div class="pop-up--wrapper">
        <h4 id="completion-title">Завершение задания</h4>
        <p class="pop-up-text">Оставьте отзыв об исполнителе и оцените его работу.</p>
        <div class="completion-form pop-up--form regular-form">
            <?php $form = ActiveForm::begin([
                'id' => 'task-completion-form',
                'action' => ['/tasks/complete', 'id' => $task->id],
                'enableAjaxValidation' => true,
                'validationUrl' => ['/tasks/validate-completion', 'id' => $task->id],
            ]); ?>
            <?= $form->field($completionForm, 'comment')->textarea() ?>
            <?= $form->field($completionForm, 'rating')->hiddenInput()->label('Оценка работы') ?>
            <div class="stars-rating big active-stars" data-rating-input="#<?= Html::getInputId($completionForm, 'rating') ?>" role="group" aria-label="Оценка работы">
                <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                    <button type="button" class="rating-star" data-rating="<?= $rating ?>" aria-label="<?= $rating ?> из 5" aria-pressed="<?= (int) $completionForm->rating === $rating ? 'true' : 'false' ?>">
                        <span class="<?= (int) $completionForm->rating >= $rating ? 'fill-star' : '' ?>">&nbsp;</span>
                    </button>
                <?php endfor; ?>
            </div>
            <?= Html::submitInput('Завершить', ['class' => 'button button--pop-up button--blue']) ?>
            <?php ActiveForm::end(); ?>
        </div>
        <div class="button-container"><button class="button--close" type="button">Закрыть окно</button></div>
    </div>
</section>
<?php endif; ?>

<?php if (isset($actions['act_deny'])): ?>
<section class="pop-up pop-up--refusal pop-up--close" role="dialog" aria-labelledby="refusal-title">
    <div class="pop-up--wrapper">
        <h4 id="refusal-title">Отказ от задания</h4>
        <p class="pop-up-text">Вы собираетесь отказаться от выполнения этого задания. Задание будет отмечено как проваленное.</p>
        <?= Html::beginForm(['/tasks/deny', 'id' => $task->id], 'post') ?>
        <?= Html::submitInput('Отказаться', ['class' => 'button button--pop-up button--orange']) ?>
        <?= Html::endForm() ?>
        <div class="button-container"><button class="button--close" type="button">Закрыть окно</button></div>
    </div>
</section>
<?php endif; ?>

<div class="overlay<?= $openResponse || $openCompletion ? ' db' : '' ?>"></div>
