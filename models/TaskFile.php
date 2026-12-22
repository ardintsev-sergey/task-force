<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $task_id
 * @property string $name
 * @property string $path
 */
class TaskFile extends ActiveRecord
{
    public const STORAGE_DIRECTORY = '@app/uploads/task-files';

    public function getDownloadPath(): ?string
    {
        if (!preg_match('/\A[a-zA-Z0-9_-]{32}\z/', $this->path)) {
            return null;
        }
        $path = Yii::getAlias(self::STORAGE_DIRECTORY) . DIRECTORY_SEPARATOR . $this->path;
        return is_file($path) ? $path : null;
    }

    public static function tableName(): string
    {
        return 'task_files';
    }
}
