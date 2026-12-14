<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $task_id
 * @property int $performer_id
 * @property string $message
 * @property int|null $price
 * @property string $created_at
 * @property UserProfile|null $performer
 */
class TaskResponse extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'task_responses';
    }

    public function getPerformer(): ActiveQuery
    {
        return $this->hasOne(UserProfile::class, ['id' => 'performer_id']);
    }
}
