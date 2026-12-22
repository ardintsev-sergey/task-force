<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;

class TaskCompletionForm extends Model
{
    public mixed $comment = '';
    public mixed $rating = '';

    public function rules(): array
    {
        return [
            ['comment', 'trim', 'skipOnArray' => true],
            [['comment', 'rating'], 'required'],
            ['comment', 'string', 'max' => 10000],
            ['rating', 'integer', 'min' => 1, 'max' => 5],
        ];
    }

    public function attributeLabels(): array
    {
        return ['comment' => 'Ваш комментарий', 'rating' => 'Оценка работы'];
    }
}
