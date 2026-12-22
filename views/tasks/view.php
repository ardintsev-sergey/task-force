<?php

declare(strict_types=1);

use taskforce\logic\Task as TaskLogic;
use app\models\TaskResponse;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Task $task */
/** @var app\models\User $user */
/** @var app\models\TaskResponse[] $responses */
/** @var array $ratings */
/** @var array $actions */
/** @var app\models\TaskResponseForm $responseForm */
/** @var app\models\TaskCompletionForm $completionForm */

$this->title = $task->title . ' — Taskforce';
$formatter = Yii::$app->formatter;
?>

<div class="main-content container">
    <div class="left-column">
        <div class="head-wrapper">
            <h3 class="head-main"><?= Html::encode($task->title) ?></h3>
            <?php if ($task->budget !== null): ?>
                <p class="price price--big"><?= Html::encode($task->budget) ?> ₽</p>
            <?php endif; ?>
        </div>
        <p class="task-description"><?= nl2br(Html::encode($task->description)) ?></p>

        <?php foreach ($actions as $name => $action): ?>
            <?php if ($name === 'act_cancel'): ?>
                <?= Html::a('Отменить задание', ['/tasks/cancel', 'id' => $task->id], [
                    'class' => 'button button--orange', 'data-method' => 'post',
                ]) ?>
            <?php else: ?>
                <?php
                $modal = ['act_response' => 'act_response', 'act_deny' => 'refusal', 'act_complete' => 'completion'][$name];
                $color = ['act_response' => 'blue', 'act_deny' => 'orange', 'act_complete' => 'pink'][$name];
                $labels = ['act_response' => ' на задание', 'act_deny' => ' от задания', 'act_complete' => ' задание'];
                ?>
                <?= Html::a($action->getLabel() . $labels[$name], '#', [
                    'class' => 'button button--' . $color . ' action-btn', 'data-action' => $modal,
                ]) ?>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($task->files !== []): ?>
            <h4 class="head-regular">Файлы задания</h4>
            <ul>
                <?php foreach ($task->files as $file): ?>
                    <li>
                        <?php if ($file->getDownloadPath() !== null): ?>
                            <?= Html::a(Html::encode($file->name), ['/tasks/download', 'id' => $file->id], ['class' => 'link']) ?>
                        <?php else: ?>
                            <?= Html::encode($file->name) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($task->isCustomer($user) || $responses !== []): ?>
            <h4 class="head-regular">Отклики на задание</h4>
            <?php if ($responses === []): ?>
                <p class="info-text">У задания пока нет откликов.</p>
            <?php endif; ?>
            <?php foreach ($responses as $response): ?>
                <?php $performer = $response->performer; ?>
                <div class="response-card">
                    <?= Html::img($performer?->getAvatarUrl() ?? '@web/img/user-photo.png', [
                        'class' => 'customer-photo',
                        'width' => 146,
                        'height' => 156,
                        'alt' => 'Фото исполнителя',
                    ]) ?>
                    <div class="feedback-wrapper">
                        <?php if ($performer !== null): ?>
                            <?= Html::a(Html::encode($performer->name), ['/user/view', 'id' => $performer->id], [
                                'class' => 'link link--block link--big',
                            ]) ?>
                        <?php endif; ?>
                        <?php $rating = $ratings[$response->performer_id] ?? null; ?>
                        <?php if ($rating !== null): ?>
                            <div class="response-wrapper">
                                <div class="stars-rating small" aria-label="Оценка <?= Html::encode(round((float) $rating['rating'], 1)) ?> из 5">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <span class="<?= $star <= round((float) $rating['rating']) ? 'fill-star' : '' ?>">&nbsp;</span>
                                    <?php endfor; ?>
                                </div>
                                <p class="reviews"><?= Html::encode($rating['review_count']) ?> отзывов</p>
                            </div>
                        <?php endif; ?>
                        <p class="response-message"><?= nl2br(Html::encode($response->message)) ?></p>
                    </div>
                    <div class="feedback-wrapper">
                        <p class="info-text"><?= Html::encode($formatter->asRelativeTime($response->created_at)) ?></p>
                        <?php if ($response->price !== null): ?>
                            <p class="price price--small"><?= Html::encode($response->price) ?> ₽</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($task->canDecideResponse($user, $response)): ?>
                        <div class="button-popup">
                            <?= Html::a('Подтвердить', ['/tasks/accept-response', 'id' => $task->id, 'responseId' => $response->id], [
                                'class' => 'button button--blue button--small', 'data-method' => 'post',
                            ]) ?>
                            <?= Html::a('Отказать', ['/tasks/reject-response', 'id' => $task->id, 'responseId' => $response->id], [
                                'class' => 'button button--orange button--small', 'data-method' => 'post',
                            ]) ?>
                        </div>
                    <?php elseif ($response->status !== TaskResponse::STATUS_PENDING): ?>
                        <p class="info-text response-status"><?= $response->status === TaskResponse::STATUS_ACCEPTED ? 'Принят' : 'Отказано' ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($task->status === TaskLogic::STATUS_COMPLETE && $task->completion_rating !== null): ?>
            <h4 class="head-regular">Отзыв заказчика</h4>
            <p>Оценка: <?= Html::encode($task->completion_rating) ?> из 5</p>
            <p><?= nl2br(Html::encode($task->completion_comment)) ?></p>
        <?php endif; ?>
    </div>
    <div class="right-column">
        <div class="right-card black info-card">
            <h4 class="head-card">Информация о задании</h4>
            <dl class="black-list">
                <dt>Категория</dt>
                <dd><?= Html::encode($task->category->name) ?></dd>
                <dt>Дата публикации</dt>
                <dd><?= Html::encode($formatter->asRelativeTime($task->created_at)) ?></dd>
                <?php if ($task->deadline_at !== null): ?>
                    <dt>Срок выполнения</dt>
                    <dd><?= Html::encode($formatter->asDatetime($task->deadline_at, 'medium')) ?></dd>
                <?php endif; ?>
                <dt>Статус</dt>
                <dd><?= Html::encode(TaskLogic::STATUS_LABELS[$task->status] ?? $task->status) ?></dd>
                <?php if ($task->city !== null): ?>
                    <dt>Город</dt>
                    <dd><?= Html::encode($task->city->name) ?></dd>
                <?php endif; ?>
                <?php foreach (['Заказчик' => $task->customer, 'Исполнитель' => $task->performer] as $label => $profile): ?>
                    <?php if ($profile !== null): ?>
                        <dt><?= Html::encode($label) ?></dt>
                        <dd><?= Html::a(Html::encode($profile->name), ['/user/view', 'id' => $profile->id]) ?></dd>
                    <?php endif; ?>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>
</div>

<?= $this->render('_action_modals', [
    'task' => $task,
    'actions' => $actions,
    'responseForm' => $responseForm,
    'completionForm' => $completionForm,
]) ?>
