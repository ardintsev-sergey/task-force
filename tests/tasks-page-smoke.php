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
) {
    throw new RuntimeException('Tasks page did not render the expected new tasks in descending date order.');
}

echo "Tasks page smoke test passed.\n";
