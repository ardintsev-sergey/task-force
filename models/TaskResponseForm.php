<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;

class TaskResponseForm extends Model
{
    public mixed $message = '';
    public mixed $price = '';

    public function rules(): array
    {
        return [
            ['message', 'trim', 'skipOnArray' => true],
            [['message', 'price'], 'required'],
            ['message', 'string', 'max' => 255],
            ['price', 'integer', 'min' => 1, 'max' => 4294967295],
        ];
    }

    public function attributeLabels(): array
    {
        return ['message' => 'Ваш комментарий', 'price' => 'Стоимость'];
    }
}
