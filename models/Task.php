<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $status
 * @property string $created_at
 * @property int|null $budget
 * @property int $category_id
 * @property int|null $city_id
 * @property int|null $performer_id
 * @property int|null $customer_id
 * @property string|null $deadline_at
 * @property Category $category
 * @property City|null $city
 * @property UserProfile|null $customer
 * @property UserProfile|null $performer
 * @property TaskFile[] $files
 * @property TaskResponse[] $responses
 */
class Task extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'tasks';
    }

    public function getCategory(): ActiveQuery
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    public function getCity(): ActiveQuery
    {
        return $this->hasOne(City::class, ['id' => 'city_id']);
    }

    public function getCustomer(): ActiveQuery
    {
        return $this->hasOne(UserProfile::class, ['id' => 'customer_id']);
    }

    public function getPerformer(): ActiveQuery
    {
        return $this->hasOne(UserProfile::class, ['id' => 'performer_id']);
    }

    public function getFiles(): ActiveQuery
    {
        return $this->hasMany(TaskFile::class, ['task_id' => 'id']);
    }

    public function getResponses(): ActiveQuery
    {
        return $this->hasMany(TaskResponse::class, ['task_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }
}
