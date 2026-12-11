<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Task;
use taskforce\logic\Task as TaskLogic;
use yii\web\Controller;

class TasksController extends Controller
{
    public function actionIndex(): string
    {
        $tasks = Task::find()
            ->where(['status' => TaskLogic::STATUS_NEW])
            ->with(['category', 'city'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $categories = Category::find()->orderBy(['id' => SORT_ASC])->all();

        return $this->render('index', [
            'tasks' => $tasks,
            'categories' => $categories,
        ]);
    }
}
