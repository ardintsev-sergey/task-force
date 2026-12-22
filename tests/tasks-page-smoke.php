<?php

declare(strict_types=1);

// Run with php tests/tasks-page-smoke.php; the real database is never used.
require __DIR__ . '/_bootstrap.php';

$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/index.php?r=tasks';
$_GET = ['r' => 'tasks'];

$config = require __DIR__ . '/../config/web.php';
$config['components']['db'] = ['class' => yii\db\Connection::class, 'dsn' => 'sqlite::memory:'];
$app = new yii\web\Application($config);
$db = $app->db;
$db->createCommand('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, icon TEXT)')->execute();
$db->createCommand('CREATE TABLE cities (id INTEGER PRIMARY KEY, name TEXT)')->execute();
$db->createCommand('CREATE TABLE tasks (
    id INTEGER PRIMARY KEY, title TEXT, description TEXT, status TEXT,
    created_at TEXT, budget INTEGER, category_id INTEGER, city_id INTEGER
)')->execute();

$db->createCommand()->insert('categories', ['id' => 1, 'name' => 'Уборка', 'icon' => 'clean'])->execute();
$db->createCommand()->insert('cities', ['id' => 1, 'name' => 'Абакан'])->execute();
$db->createCommand()->batchInsert('tasks', [
    'id', 'title', 'description', 'status', 'created_at', 'budget', 'category_id', 'city_id',
], [
    [1, 'Старое новое задание', 'Описание', 'new', '2025-01-01 10:00:00', 100, 1, 1],
    [2, 'Самое новое задание', '<b>Описание</b>', 'new', '2025-01-02 12:00:00', 200, 1, null],
    [3, 'Скрытое выполненное задание', 'Описание', 'complete', '2025-01-03 12:00:00', 300, 1, 1],
    [4, 'Скрытое отменённое задание', 'Описание', 'cancel', '2025-01-04 12:00:00', 400, 1, 1],
])->execute();

require __DIR__ . '/../migrations/m261214_000000_add_performer_id_to_tasks.php';
$migration = new m261214_000000_add_performer_id_to_tasks(['db' => $db]);
if ($migration->up() === false) {
    throw new RuntimeException('Could not migrate the existing tasks table.');
}

require __DIR__ . '/../migrations/m261214_010000_add_task_view_data.php';
$migration = new m261214_010000_add_task_view_data(['db' => $db]);
if ($migration->up() === false) {
    throw new RuntimeException('Could not add task details to the existing tasks table.');
}

require __DIR__ . '/../migrations/m261222_000000_add_task_workflow.php';
$migration = new m261222_000000_add_task_workflow(['db' => $db]);
if ($migration->up() === false) {
    throw new RuntimeException('Could not migrate task workflow.');
}

$app->user->enableSession = false;
$app->user->login(app\models\AccountIdentity::findIdentity(100));

$response = $app->handleRequest($app->request);
$html = $response->data;
$newest = strpos($html, 'Самое новое задание');
$older = strpos($html, 'Старое новое задание');

if (
    $response->statusCode !== 200
    || substr_count($html, 'class="task-card"') !== 2
    || $newest === false || $older === false || $newest >= $older
    || str_contains($html, 'Скрытое выполненное задание')
    || str_contains($html, 'Скрытое отменённое задание')
    || !str_contains($html, '&lt;b&gt;Описание&lt;/b&gt;')
    || !str_contains($html, '200 ₽')
    || !str_contains($html, 'Абакан')
    || !str_contains($html, 'Уборка')
    || substr_count($html, 'href="/tasks/view/2"') !== 2
) {
    throw new RuntimeException('Tasks page did not render the expected new tasks in descending date order.');
}

$db->createCommand()->batchInsert('categories', ['id', 'name', 'icon'], [
    [2, 'Переводы', 'translation'],
    [3, 'Переезды', 'moving'],
])->execute();
$now = time();
$recent = gmdate('Y-m-d H:i:s', $now - 15 * 60);
$twoHoursAgo = gmdate('Y-m-d H:i:s', $now - 2 * 3600);
$db->createCommand()->batchInsert('tasks', [
    'id', 'title', 'description', 'status', 'created_at', 'category_id', 'performer_id',
], [
    [5, 'Свежая уборка', 'Описание', 'new', $recent, 1, null],
    [6, 'Свежий перевод', 'Описание', 'new', $recent, 2, null],
    [7, 'Перевод с исполнителем', 'Описание', 'new', $recent, 2, 1],
    [8, 'Свежий переезд', 'Описание', 'new', $recent, 3, null],
    [9, 'Перевод двухчасовой давности', 'Описание', 'new', $twoHoursAgo, 2, null],
    [10, 'Выполненный перевод', 'Описание', 'complete', $recent, 2, null],
])->execute();

$filter = ['categoryIds' => ['1', '2']];
$renderFiltered = static function (array $filter, int $expectedCount) use ($app): string {
    $app->request->setPathInfo('tasks');
    $app->request->setQueryParams(['TaskFilterForm' => $filter]);
    $response = $app->handleRequest($app->request);
    if ($response->statusCode !== 200 || substr_count($response->data, 'class="task-card"') !== $expectedCount) {
        throw new RuntimeException('Unexpected result for task filters: ' . json_encode($filter));
    }

    return $response->data;
};

$html = $renderFiltered($filter, 6);
if (
    !str_contains($html, 'Свежая уборка')
    || !str_contains($html, 'Свежий перевод')
    || str_contains($html, 'Свежий переезд')
    || str_contains($html, 'Выполненный перевод')
) {
    throw new RuntimeException('The category filter did not use both selected categories.');
}

$filter['period'] = '1';
$renderFiltered($filter, 3);
$filter['withoutPerformer'] = '1';
$html = $renderFiltered($filter, 2);
if (
    !str_contains($html, 'Свежая уборка')
    || !str_contains($html, 'Свежий перевод')
    || !str_contains($html, 'action="/tasks"')
    || substr_count($html, ' checked') !== 3
    || !str_contains($html, '<option value="1" selected>')
) {
    throw new RuntimeException('The combined filters or the rendered form did not preserve the selection.');
}

$filter['period'] = '12';
$renderFiltered($filter, 3);
$filter['period'] = '24';
$renderFiltered($filter, 3);
$renderFiltered(['withoutPerformer' => '1'], 6);
$renderFiltered(['categoryIds' => ['999']], 0);
$renderFiltered([], 7);

$db->createCommand()->update('tasks', [
    'customer_id' => 100,
    'deadline_at' => '2025-01-03 15:00:00',
], ['id' => 2])->execute();
$db->createCommand()->update('tasks', ['performer_id' => 101, 'customer_id' => 100], ['id' => 3])->execute();
$db->createCommand()->insert('task_responses', [
    'task_id' => 2,
    'performer_id' => 101,
    'message' => '<b>Готов выполнить</b>',
    'price' => 150,
    'created_at' => $recent,
])->execute();
$db->createCommand()->insert('task_files', [
    'task_id' => 2,
    'name' => 'example.txt',
    'path' => 'example.txt',
])->execute();

$requestPage = static function (string $path, array $params = []) use ($app): string {
    $app->request->setPathInfo($path);
    $app->request->setQueryParams($params);
    $response = $app->handleRequest($app->request);
    if ($response->statusCode !== 200) {
        throw new RuntimeException('Unexpected response status for ' . $path);
    }

    return $response->data;
};

$html = $requestPage('tasks/view/2');
if (
    !str_contains($html, 'Самое новое задание')
    || !str_contains($html, '&lt;b&gt;Описание&lt;/b&gt;')
    || !str_contains($html, 'Уборка')
    || !str_contains($html, 'Срок выполнения')
    || !str_contains($html, '200 ₽')
    || !str_contains($html, 'href="/user/view/100"')
    || !str_contains($html, 'href="/user/view/101"')
    || !str_contains($html, '&lt;b&gt;Готов выполнить&lt;/b&gt;')
    || !str_contains($html, '150 ₽')
) {
    throw new RuntimeException('Task details or the response links did not render.');
}

$task = app\models\Task::findOne(2);
if ($task === null || $task->files[0]->name !== 'example.txt') {
    throw new RuntimeException('The task file relation did not return the attachment.');
}

$html = $requestPage('user/view/101');
if (
    !str_contains($html, 'Дмитриев Андрей')
    || !str_contains($html, 'Выполняю поручения')
    || !str_contains($html, '/img/man-sweater.png')
    || !str_contains($html, '<dd>1</dd>')
) {
    throw new RuntimeException('The performer profile did not render its details and task count.');
}

$html = $requestPage('tasks/view/3');
if (
    !str_contains($html, 'Выполнено')
    || !str_contains($html, 'href="/user/view/101"')
    || !str_contains($html, 'У задания пока нет откликов.')
) {
    throw new RuntimeException('The page for a completed task did not render its performer and empty response list.');
}

foreach (['tasks/view', 'tasks/view/999', 'user/view', 'user/view/999', 'tasks/view/no-id', 'user/view/0'] as $path) {
    try {
        $requestPage($path);
    } catch (yii\web\NotFoundHttpException) {
        continue;
    }

    throw new RuntimeException('Expected a 404 for ' . $path);
}

$html = $requestPage('tasks/create');
if (!str_contains($html, 'id="create-task-form"') || !str_contains($html, 'multipart/form-data')
    || !str_contains($html, 'href="/tasks/create"') || !str_contains($html, 'Уборка')) {
    throw new RuntimeException('The task creation form or the customer navigation was missing.');
}

$requestCreate = static function (array $data) use ($app): yii\web\Response {
    $app->request->setPathInfo('tasks/create');
    $app->request->setQueryParams([]);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $app->request->enableCsrfValidation = false;
    $app->request->setBodyParams(['TaskCreateForm' => $data, 'location' => 'ignored']);
    $app->response->clear();
    return $app->handleRequest($app->request);
};

$before = app\models\Task::find()->count();
$response = $requestCreate([
    'title' => 'Коротко', 'description' => 'Мало', 'categoryId' => '999',
    'budget' => '-5', 'deadline' => '2000-01-01',
]);
if ($response->statusCode !== 200 || substr_count($response->data, 'has-error') < 5
    || app\models\Task::find()->count() !== $before) {
    throw new RuntimeException('Invalid task data was accepted or errors were missing.');
}

$valid = [
    'title' => 'Помочь с уборкой квартиры',
    'description' => 'Подробное описание уборки квартиры и всех необходимых работ.',
    'categoryId' => '1', 'budget' => '1200', 'deadline' => date('Y-m-d', strtotime('+2 days')),
    'city_id' => 999, 'customer_id' => 101, 'status' => 'complete',
];
$response = $requestCreate($valid);
$task = app\models\Task::findOne(['title' => $valid['title']]);
if ($response->statusCode !== 302 || $task === null
    || !str_ends_with($response->headers->get('Location'), '/tasks/view/' . $task->id)
    || (int) $task->customer_id !== 100 || $task->status !== 'new' || $task->city_id !== null
    || (int) $task->budget !== 1200 || $task->deadline_at !== $valid['deadline'] . ' 00:00:00') {
    throw new RuntimeException('The created task or the redirect was incorrect.');
}

$response = $requestCreate(array_replace($valid, ['title' => 'Задание без бюджета', 'budget' => '', 'deadline' => '']));
$task = app\models\Task::findOne(['title' => 'Задание без бюджета']);
if ($response->statusCode !== 302 || $task === null || $task->budget !== null || $task->deadline_at !== null) {
    throw new RuntimeException('Optional fields were not saved correctly.');
}

$stream = fopen('php://temp', 'w+b');
fwrite($stream, 'Example attachment');
rewind($stream);
$_FILES = ['TaskCreateForm' => [
    'name' => ['files' => ['example.txt']],
    'tmp_name' => ['files' => ['']],
    'tmp_resource' => ['files' => [$stream]],
    'type' => ['files' => ['text/plain']],
    'size' => ['files' => [18]],
    'error' => ['files' => [UPLOAD_ERR_OK]],
]];
yii\web\UploadedFile::reset();
$response = $requestCreate(array_replace($valid, ['title' => 'Задание с приложением']));
$task = app\models\Task::findOne(['title' => 'Задание с приложением']);
$file = $task?->files[0] ?? null;
if ($response->statusCode !== 302 || $file === null || $file->name !== 'example.txt') {
    throw new RuntimeException('The task attachment was not saved.');
}
$path = Yii::getAlias(app\models\TaskFile::STORAGE_DIRECTORY) . DIRECTORY_SEPARATOR . $file->path;
try {
    if (file_get_contents($path) !== 'Example attachment') {
        throw new RuntimeException('Incorrect task attachment contents.');
    }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $app->request->setPathInfo('tasks/download');
    $app->request->setQueryParams(['id' => $file->id]);
    $app->response->clear();
    $response = $app->handleRequest($app->request);
    if ($response->statusCode !== 200 || !str_contains($response->headers->get('Content-Disposition'), 'example.txt')) {
        throw new RuntimeException('The attachment was not downloadable.');
    }
    if (is_resource($response->stream[0])) {
        fclose($response->stream[0]);
    }
} finally {
    unlink($path);
    $_FILES = [];
    yii\web\UploadedFile::reset();
}

$app->user->login(app\models\AccountIdentity::findIdentity(101));
$before = app\models\Task::find()->count();
try {
    $requestCreate($valid);
    throw new RuntimeException('The performer was allowed to create tasks.');
} catch (yii\web\ForbiddenHttpException) {
    if (app\models\Task::find()->count() !== $before) {
        throw new RuntimeException('A performer created a task.');
    }
}
$app->user->logout();
$response = $requestCreate($valid);
if ($response->statusCode !== 302 || !str_ends_with($response->headers->get('Location'), '/')
    || app\models\Task::find()->count() !== $before) {
    throw new RuntimeException('A guest could access task creation.');
}

// Verify task actions through the same HTTP routes used by the forms and links.
$db->createCommand()->batchInsert('user_profiles', ['id', 'name'], [
    [102, 'Второй исполнитель'], [103, 'Третий исполнитель'],
])->execute();
$customer = app\models\AccountIdentity::findIdentity(100);
$firstPerformer = app\models\AccountIdentity::findIdentity(101);
$secondPerformer = new app\models\AccountIdentity(['id' => 102, 'username' => 'second', 'isPerformer' => true]);
$thirdPerformer = new app\models\AccountIdentity(['id' => 103, 'username' => 'third', 'isPerformer' => true]);

$requestWorkflow = static function (string $action, array $params = [], ?array $data = null) use ($app): yii\web\Response {
    $app->request->setPathInfo('tasks/' . $action);
    $app->request->setQueryParams($params);
    $_SERVER['REQUEST_METHOD'] = $data === null ? 'GET' : 'POST';
    $app->request->setBodyParams($data ?? []);
    $app->response->clear();
    return $app->handleRequest($app->request);
};
$expectForbidden = static function (callable $request): void {
    try {
        $request();
    } catch (yii\web\ForbiddenHttpException) {
        return;
    }
    throw new RuntimeException('An unavailable workflow action was allowed.');
};
$taskId = 2;
$firstResponse = app\models\TaskResponse::findOne(['task_id' => $taskId, 'performer_id' => 101]);
$app->user->login($firstPerformer);
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (!str_contains($html, '&lt;b&gt;Готов выполнить&lt;/b&gt;') || str_contains($html, 'data-action="act_response"')
    || str_contains($html, 'Подтвердить')) {
    throw new RuntimeException('The first performer could not see only their own response.');
}
$expectForbidden(fn () => $requestWorkflow('respond', ['id' => $taskId], ['TaskResponseForm' => ['price' => '100']]));
$expectForbidden(fn () => $requestWorkflow('accept-response', ['id' => $taskId, 'responseId' => $firstResponse->id], []));

$app->user->login($secondPerformer);
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (str_contains($html, 'Отклики на задание') || !str_contains($html, 'data-action="act_response"')) {
    throw new RuntimeException('Responses were leaked to an unrelated performer or the reply button was missing.');
}
if (!str_contains($html, 'validate-response') || !str_contains($html, 'task-response-form')) {
    throw new RuntimeException('AJAX response validation was not configured in the form.');
}
$response = $requestWorkflow('validate-response', ['id' => $taskId], ['TaskResponseForm' => ['price' => '-1']]);
if ($response->format !== yii\web\Response::FORMAT_JSON || empty($response->data['taskresponseform-price'])
    || empty($response->data['taskresponseform-message'])) {
    throw new RuntimeException('AJAX validation did not return response field errors.');
}
$response = $requestWorkflow('validate-response', ['id' => $taskId], ['TaskResponseForm' => ['price' => '750', 'message' => 'Второй отклик']]);
if ($response->data !== [] || app\models\TaskResponse::findOne(['task_id' => $taskId, 'performer_id' => 102]) !== null) {
    throw new RuntimeException('AJAX validation created a response or rejected valid data.');
}
$response = $requestWorkflow('respond', ['id' => $taskId], ['TaskResponseForm' => ['price' => '-1']]);
if ($response->statusCode !== 200 || !str_contains($response->data, 'pop-up--act_response pop-up--open')
    || !str_contains($response->data, 'has-error')) {
    throw new RuntimeException('Invalid response did not reopen its form.');
}
$response = $requestWorkflow('respond', ['id' => $taskId], ['TaskResponseForm' => ['price' => '750', 'message' => 'Второй отклик']]);
$secondResponse = app\models\TaskResponse::findOne(['task_id' => $taskId, 'performer_id' => 102]);
if ($response->statusCode !== 302 || $secondResponse === null || (int) $secondResponse->price !== 750) {
    throw new RuntimeException('The response was not saved.');
}
$response = $requestWorkflow('validate-response', ['id' => $taskId], ['TaskResponseForm' => ['price' => '750', 'message' => 'Повтор']]);
if (empty($response->data['taskresponseform-message'])) {
    throw new RuntimeException('AJAX validation allowed another response.');
}
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (!str_contains($html, 'Второй отклик') || str_contains($html, 'Готов выполнить') || str_contains($html, 'Подтвердить')) {
    throw new RuntimeException('The performer saw another performer’s response.');
}

$app->user->login($customer);
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (substr_count($html, 'class="response-card"') !== 2 || substr_count($html, 'Подтвердить') !== 2
    || !str_contains($html, 'Отменить задание')) {
    throw new RuntimeException('The customer did not see both pending responses and task actions.');
}
try {
    $requestWorkflow('reject-response', ['id' => $taskId, 'responseId' => $firstResponse->id]);
    throw new RuntimeException('A GET request changed a response.');
} catch (yii\web\MethodNotAllowedHttpException) {
    // State-changing routes only accept POST.
}
$response = $requestWorkflow('reject-response', ['id' => $taskId, 'responseId' => $firstResponse->id], []);
$firstResponse->refresh();
if ($response->statusCode !== 302 || $firstResponse->status !== app\models\TaskResponse::STATUS_REJECTED) {
    throw new RuntimeException('Rejecting a response did not change its status.');
}
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (substr_count($html, 'Подтвердить') !== 1 || !str_contains($html, 'Отказано')) {
    throw new RuntimeException('A rejected response still had decision buttons.');
}
$expectForbidden(fn () => $requestWorkflow('accept-response', ['id' => $taskId, 'responseId' => $firstResponse->id], []));
$response = $requestWorkflow('accept-response', ['id' => $taskId, 'responseId' => $secondResponse->id], []);
$assignedTask = app\models\Task::findOne($taskId);
$secondResponse->refresh();
if ($response->statusCode !== 302 || $assignedTask->status !== 'proceed' || (int) $assignedTask->performer_id !== 102
    || $secondResponse->status !== app\models\TaskResponse::STATUS_ACCEPTED) {
    throw new RuntimeException('Accepting a response did not assign the performer.');
}
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (str_contains($html, 'Подтвердить') || !str_contains($html, 'data-action="completion"')
    || str_contains($html, 'Отменить задание')) {
    throw new RuntimeException('The customer had incorrect actions after assignment.');
}
$expectForbidden(fn () => $requestWorkflow('cancel', ['id' => $taskId], []));
$app->user->login($thirdPerformer);
$expectForbidden(fn () => $requestWorkflow('deny', ['id' => $taskId], []));
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (str_contains($html, 'Отклики на задание') || str_contains($html, 'data-action=')) {
    throw new RuntimeException('An unrelated performer saw private content or actions.');
}
$app->user->login($secondPerformer);
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (!str_contains($html, 'data-action="refusal"') || str_contains($html, 'data-action="completion"')) {
    throw new RuntimeException('The assigned performer had incorrect actions.');
}
$expectForbidden(fn () => $requestWorkflow('complete', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => 'Отлично', 'rating' => 5]]));
$app->user->login($customer);
$response = $requestWorkflow('validate-completion', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => '', 'rating' => '6']]);
if ($response->format !== yii\web\Response::FORMAT_JSON || empty($response->data['taskcompletionform-comment'])
    || empty($response->data['taskcompletionform-rating'])) {
    throw new RuntimeException('AJAX validation did not return completion field errors.');
}
$response = $requestWorkflow('validate-completion', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => 'Отличная работа', 'rating' => '5']]);
$assignedTask->refresh();
if ($response->data !== [] || $assignedTask->status !== 'proceed' || $assignedTask->completion_rating !== null) {
    throw new RuntimeException('AJAX completion validation modified the task.');
}
$response = $requestWorkflow('complete', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => '', 'rating' => '6']]);
if ($response->statusCode !== 200 || !str_contains($response->data, 'pop-up--completion pop-up--open')
    || !str_contains($response->data, 'has-error')) {
    throw new RuntimeException('Invalid completion did not reopen its form.');
}
$response = $requestWorkflow('complete', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => 'Отличная работа', 'rating' => '5']]);
$assignedTask->refresh();
if ($response->statusCode !== 302 || $assignedTask->status !== 'complete' || (int) $assignedTask->completion_rating !== 5
    || $assignedTask->completion_comment !== 'Отличная работа') {
    throw new RuntimeException('Completing the task did not save its review and rating.');
}
$expectForbidden(fn () => $requestWorkflow('complete', ['id' => $taskId], ['TaskCompletionForm' => ['comment' => 'Повтор', 'rating' => '1']]));

$cancelTask = app\models\Task::findOne(['title' => 'Задание без бюджета']);
$response = $requestWorkflow('cancel', ['id' => $cancelTask->id], []);
$cancelTask->refresh();
if ($response->statusCode !== 302 || $cancelTask->status !== 'cancel') {
    throw new RuntimeException('The customer could not cancel a new task.');
}

$refusalTask = app\models\Task::findOne(['title' => 'Задание с приложением']);
$app->user->login($secondPerformer);
$requestWorkflow('respond', ['id' => $refusalTask->id], ['TaskResponseForm' => ['price' => '900', 'message' => 'Готов выполнить работу']]);
$refusalResponse = app\models\TaskResponse::findOne(['task_id' => $refusalTask->id, 'performer_id' => 102]);
$app->user->login($customer);
$requestWorkflow('accept-response', ['id' => $refusalTask->id, 'responseId' => $refusalResponse->id], []);
$expectForbidden(fn () => $requestWorkflow('deny', ['id' => $refusalTask->id], []));
$app->user->login($secondPerformer);
$response = $requestWorkflow('deny', ['id' => $refusalTask->id], []);
$refusalTask->refresh();
if ($response->statusCode !== 302 || $refusalTask->status !== 'failed') {
    throw new RuntimeException('The assigned performer could not refuse the task.');
}
$expectForbidden(fn () => $requestWorkflow('deny', ['id' => $refusalTask->id], []));
$app->user->login($customer);
$html = $requestWorkflow('view', ['id' => $taskId])->data;
if (!str_contains($html, 'Оценка 2.5 из 5')) {
    throw new RuntimeException('The refused task did not affect the performer rating.');
}

// A second rated performer ranks above the performer whose failed task lowers their rating.
$db->createCommand()->update('tasks', ['completion_comment' => 'Чужой отзыв', 'completion_rating' => 4], ['id' => 3])->execute();
$html = $requestPage('user/view/102');
if (!str_contains($html, 'Оценка 2.5 из 5') || !str_contains($html, '2 место')
    || !str_contains($html, 'Отличная работа') || !str_contains($html, 'Отзывы заказчиков')
    || !str_contains($html, '1 отзыв') || str_contains($html, 'Чужой отзыв')) {
    throw new RuntimeException('The performer profile did not show the correct rating, rank or reviews.');
}
$html = $requestPage('user/view/101');
if (!str_contains($html, 'Оценка 4 из 5') || !str_contains($html, '1 место')
    || !str_contains($html, 'Чужой отзыв') || str_contains($html, 'Отличная работа')) {
    throw new RuntimeException('The other performer profile has an incorrect rating, rank or reviews.');
}
$html = $requestPage('user/view/103');
if (str_contains($html, 'Место в рейтинге') || str_contains($html, 'Отзывы заказчиков')) {
    throw new RuntimeException('An unrated performer was included in the ranking or review list.');
}

echo "Tasks page, creation and workflow smoke test passed.\n";
