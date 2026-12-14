<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $about
 * @property string|null $avatar
 * @property int|null $city_id
 * @property City|null $city
 */
class UserProfile extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'user_profiles';
    }

    public function getCity(): ActiveQuery
    {
        return $this->hasOne(City::class, ['id' => 'city_id']);
    }

    public function getAssignedTasks(): ActiveQuery
    {
        return $this->hasMany(Task::class, ['performer_id' => 'id']);
    }

    public function getAvatarUrl(): string
    {
        return '@web/img/' . ($this->avatar ?: 'user-photo.png');
    }
}
