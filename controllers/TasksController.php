<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Task;
use app\models\TaskFilterForm;
use taskforce\logic\Task as TaskLogic;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class TasksController extends Controller
{
    public function actionView(mixed $id = null): string
    {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $task = $id === false ? null : Task::find()
            ->where(['id' => $id])
            ->with(['category', 'city', 'customer', 'performer', 'responses.performer'])
            ->one();

        if ($task === null) {
            throw new NotFoundHttpException('Задание не найдено.');
        }

        return $this->render('view', ['task' => $task]);
    }

    public function actionIndex(): string
    {
        $filter = new TaskFilterForm();
        $filter->loadFilters($this->request->getQueryParams());

        $query = Task::find()
            ->where(['status' => TaskLogic::STATUS_NEW])
            ->with(['category', 'city'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        $filter->applyTo($query);

        $categories = Category::find()->orderBy(['id' => SORT_ASC])->all();

        return $this->render('index', [
            'tasks' => $query->all(),
            'categories' => ArrayHelper::map($categories, 'id', 'name'),
            'filter' => $filter,
        ]);
    }
}
