<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UserProfile;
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

        return $this->render('view', [
            'profile' => $profile,
            'completedCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_COMPLETE])->count(),
            'inProgressCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_IN_PROGRESS])->count(),
            'failedCount' => (int) (clone $tasks)->andWhere(['status' => TaskLogic::STATUS_FAILED])->count(),
        ]);
    }
}
