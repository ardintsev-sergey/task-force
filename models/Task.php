<?php

declare(strict_types=1);

namespace app\models;

use taskforce\logic\Task as TaskLogic;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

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
 * @property string|null $completion_comment
 * @property int|null $completion_rating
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

    public static function ratingQuery(): ActiveQuery
    {
        return self::find()->select([
            'performer_id',
            'rating' => new Expression('1.0 * COALESCE(SUM(completion_rating), 0) / COUNT(*)'),
            'review_count' => new Expression('COUNT(completion_rating)'),
        ])->where(['not', ['performer_id' => null]])
            ->andWhere(['or',
                ['status' => TaskLogic::STATUS_FAILED],
                ['and', ['status' => TaskLogic::STATUS_COMPLETE], ['not', ['completion_rating' => null]]],
            ])->groupBy('performer_id');
    }

    public function getLogic(): TaskLogic
    {
        return new TaskLogic(
            $this->status,
            $this->performer_id === null ? null : (int) $this->performer_id,
            (int) $this->customer_id,
        );
    }

    public function isCustomer(User $user): bool
    {
        return $this->customer_id !== null && (int) $this->customer_id === (int) $user->id;
    }

    public function availableActions(User $user): array
    {
        $actions = [];
        foreach ($this->getLogic()->getAvailableActions($this->status, (int) $user->id, $user->isPerformer) as $action) {
            $name = $action->getInternalName();
            if ($name === 'act_response' && $this->getResponses()->andWhere(['performer_id' => $user->id])->exists()) {
                continue;
            }
            $actions[$name] = $action;
        }
        return $actions;
    }

    public function canDecideResponse(User $user, TaskResponse $response): bool
    {
        return $user->isCustomer && $this->isCustomer($user) && $this->status === TaskLogic::STATUS_NEW
            && (int) $response->task_id === (int) $this->id && $response->status === TaskResponse::STATUS_PENDING;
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
