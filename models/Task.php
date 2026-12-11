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
 * @property Category $category
 * @property City|null $city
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
}
