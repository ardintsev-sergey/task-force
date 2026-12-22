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
$db->createCommand()->update('tasks', ['performer_id' => 101], ['id' => 3])->execute();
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

echo "Tasks page smoke test passed.\n";
