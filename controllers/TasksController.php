<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Task;
use app\models\TaskFilterForm;
use app\models\TaskCreateForm;
use app\models\TaskFile;
use app\models\TaskResponseForm;
use app\models\TaskCompletionForm;
use app\models\TaskWorkflow;
use app\models\User;
use yii\filters\VerbFilter;
use yii\base\Model;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use Yii;
use taskforce\logic\Task as TaskLogic;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class TasksController extends BaseController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        array_unshift($behaviors['access']['rules'], [
            'actions' => ['create'],
            'allow' => false,
            'roles' => ['@'],
            'matchCallback' => static fn (): bool => !Yii::$app->user->identity->isCustomer,
            'denyCallback' => static function (): void {
                throw new ForbiddenHttpException('Публиковать задания могут только заказчики.');
            },
        ]);
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => array_fill_keys(['respond', 'complete', 'cancel', 'deny', 'accept-response', 'reject-response', 'validate-response', 'validate-completion'], ['POST']),
        ];
        return $behaviors;
    }

    public function actionCreate(): Response|string
    {
        $model = new TaskCreateForm();
        if ($this->request->isPost) {
            $model->load($this->request->post());
            $model->files = UploadedFile::getInstances($model, 'files');
            $task = $model->publish((int) Yii::$app->user->id);
            if ($task !== null) {
                return $this->redirect(['/tasks/view', 'id' => $task->id]);
            }
            foreach (['title', 'description', 'categoryId', 'budget', 'deadline'] as $attribute) {
                if (!is_scalar($model->$attribute)) {
                    $model->$attribute = '';
                }
            }
        }

        $categories = Category::find()->orderBy(['name' => SORT_ASC])->all();
        return $this->render('create', [
            'model' => $model,
            'categories' => ArrayHelper::map($categories, 'id', 'name'),
        ]);
    }

    public function actionDownload(int $id): Response
    {
        $file = TaskFile::findOne($id);
        $path = $file?->getDownloadPath();
        if ($path === null) {
            throw new NotFoundHttpException('Файл не найден.');
        }
        return $this->response->sendFile($path, $file->name, ['mimeType' => 'application/octet-stream']);
    }

    public function actionView(mixed $id = null): string
    {
        return $this->renderTask($id);
    }

    public function actionRespond(int $id): Response|string
    {
        $form = new TaskResponseForm();
        $form->load($this->request->post());
        if ((new TaskWorkflow())->respond($id, Yii::$app->user->identity, $form)) {
            return $this->redirect(['/tasks/view', 'id' => $id]);
        }
        foreach (['message', 'price'] as $attribute) {
            if (!is_scalar($form->$attribute)) {
                $form->$attribute = '';
            }
        }
        return $this->renderTask($id, $form);
    }

    public function actionComplete(int $id): Response|string
    {
        $form = new TaskCompletionForm();
        $form->load($this->request->post());
        if ((new TaskWorkflow())->complete($id, Yii::$app->user->identity, $form)) {
            return $this->redirect(['/tasks/view', 'id' => $id]);
        }
        foreach (['comment', 'rating'] as $attribute) {
            if (!is_scalar($form->$attribute)) {
                $form->$attribute = '';
            }
        }
        return $this->renderTask($id, null, $form);
    }

    public function actionValidateResponse(int $id): Response
    {
        return $this->validateActionForm($id, new TaskResponseForm(), 'act_response', 'message');
    }

    public function actionValidateCompletion(int $id): Response
    {
        return $this->validateActionForm($id, new TaskCompletionForm(), 'act_complete', 'comment');
    }

    private function validateActionForm(int $id, Model $form, string $action, string $errorAttribute): Response
    {
        $task = Task::findOne($id);
        if ($task === null) {
            throw new NotFoundHttpException('Задание не найдено.');
        }
        if (!isset($task->availableActions(Yii::$app->user->identity)[$action])) {
            return $this->asJson([
                Html::getInputId($form, $errorAttribute) => ['Действие недоступно для этого задания.'],
            ]);
        }
        $form->load($this->request->post());
        return $this->asJson(ActiveForm::validate($form));
    }

    public function actionCancel(int $id): Response
    {
        (new TaskWorkflow())->cancel($id, Yii::$app->user->identity);
        return $this->redirect(['/tasks/view', 'id' => $id]);
    }

    public function actionDeny(int $id): Response
    {
        (new TaskWorkflow())->deny($id, Yii::$app->user->identity);
        return $this->redirect(['/tasks/view', 'id' => $id]);
    }

    public function actionAcceptResponse(int $id, int $responseId): Response
    {
        (new TaskWorkflow())->decide($id, $responseId, Yii::$app->user->identity, true);
        return $this->redirect(['/tasks/view', 'id' => $id]);
    }

    public function actionRejectResponse(int $id, int $responseId): Response
    {
        (new TaskWorkflow())->decide($id, $responseId, Yii::$app->user->identity, false);
        return $this->redirect(['/tasks/view', 'id' => $id]);
    }

    private function renderTask(
        mixed $id,
        ?TaskResponseForm $responseForm = null,
        ?TaskCompletionForm $completionForm = null,
    ): string {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $task = $id === false ? null : Task::find()
            ->where(['id' => $id])
            ->with(['category', 'city', 'customer', 'performer', 'files'])
            ->one();
        if ($task === null) {
            throw new NotFoundHttpException('Задание не найдено.');
        }

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $query = $task->getResponses()->with('performer');
        if (!$task->isCustomer($user)) {
            $query->andWhere(['performer_id' => $user->id]);
        }
        $responses = $query->all();
        $ratings = Task::ratingQuery()->andWhere(['performer_id' => array_column($responses, 'performer_id')])
            ->indexBy('performer_id')->asArray()->all();

        return $this->render('view', [
            'task' => $task,
            'user' => $user,
            'responses' => $responses,
            'ratings' => $ratings,
            'actions' => $task->availableActions($user),
            'responseForm' => $responseForm ?? new TaskResponseForm(),
            'completionForm' => $completionForm ?? new TaskCompletionForm(),
        ]);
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
