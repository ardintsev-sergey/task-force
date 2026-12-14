<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $task_id
 * @property string $name
 * @property string $path
 */
class TaskFile extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'task_files';
    }
}
