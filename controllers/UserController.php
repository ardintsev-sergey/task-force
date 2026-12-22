<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UserProfile;
use app\models\Task;
use yii\db\Query;
use taskforce\logic\Task as TaskLogic;
use yii\web\NotFoundHttpException;

class UserController extends BaseController
{
    public function actionView(mixed $id = null): string
    {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $profile = $id === false ? null : UserProfile::findOne($id);
        if ($profile === null) {
            throw new NotFoundHttpException('Пользователь не найден.');
        }

        $tasks = $profile->getAssignedTasks();

        $rating = Task::ratingQuery()->andWhere(['performer_id' => $profile->id])->asArray()->one();
        $position = null;
        if ($rating !== null) {
            // Profiles with equal ratings share the same position.
            $position = 1 + (int) (new Query())
                ->from(['ratings' => Task::ratingQuery()])
                ->innerJoin(
                    ['current_rating' => Task::ratingQuery()->andWhere(['performer_id' => $profile->id])],
                    '[[ratings]].[[rating]] > [[current_rating]].[[rating]]',
                )->count();
        }
        $reviews = (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_COMPLETE])
            ->andWhere(['not', ['completion_rating' => null]])->with('customer')->orderBy(['id' => SORT_DESC])->all();

        return $this->render('view', [
            'profile' => $profile,
            'rating' => $rating,
            'ratingPosition' => $position,
            'reviews' => $reviews,
            'completedCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_COMPLETE])->count(),
            'inProgressCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_IN_PROGRESS])->count(),
            'failedCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_FAILED])->count(),
        ]);
    }
}
