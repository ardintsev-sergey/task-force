<?php

declare(strict_types=1);

namespace app\helpers;

use app\models\Task;
use yii\helpers\Html;

final class UIHelper
{
    public static function stars(float $rating, string $size = 'small'): string
    {
        $stars = [];
        for ($star = 1; $star <= 5; $star++) {
            $stars[] = Html::tag('span', '&nbsp;', ['class' => $star <= round($rating) ? 'fill-star' : '']);
        }
        return Html::tag('div', implode('', $stars), [
            'class' => 'stars-rating ' . $size,
            'aria-label' => 'Оценка ' . round($rating, 1) . ' из 5',
        ]);
    }

    public static function actionButtons(Task $task, array $actions): string
    {
        $buttons = [];
        $modalOptions = [
            'act_response' => ['act_response', 'blue', ' на задание'],
            'act_deny' => ['refusal', 'orange', ' от задания'],
            'act_complete' => ['completion', 'pink', ' задание'],
        ];
        foreach ($actions as $name => $action) {
            if ($name === 'act_cancel') {
                $buttons[] = Html::a('Отменить задание', ['/tasks/cancel', 'id' => $task->id], [
                    'class' => 'button button--orange', 'data-method' => 'post',
                ]);
                continue;
            }
            [$modal, $color, $suffix] = $modalOptions[$name];
            $buttons[] = Html::a($action->getLabel() . $suffix, '#', [
                'class' => 'button button--' . $color . ' action-btn', 'data-action' => $modal,
            ]);
        }
        return implode(' ', $buttons);
    }

    public static function reviewCount(int $count): string
    {
        $lastTwo = $count % 100;
        $last = $count % 10;
        if ($lastTwo >= 11 && $lastTwo <= 14) {
            $word = 'отзывов';
        } elseif ($last === 1) {
            $word = 'отзыв';
        } elseif ($last >= 2 && $last <= 4) {
            $word = 'отзыва';
        } else {
            $word = 'отзывов';
        }
        return $count . ' ' . $word;
    }
}
