<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use taskforce\exceptions\InvalidTaskArgumentException;
use taskforce\logic\actions\AbstractAction;
use taskforce\logic\actions\CancelAction;
use taskforce\logic\actions\CompleteAction;
use taskforce\logic\actions\DenyAction;
use taskforce\logic\actions\ResponseAction;
use taskforce\logic\AvailableActions;
use taskforce\logic\Task;

function checkSame(mixed $expected, mixed $actual, string $description): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $description . PHP_EOL
            . 'Ожидалось ' . var_export($expected, true) . PHP_EOL
            . 'Получено ' . var_export($actual, true)
        );
    }
}

function checkInvalidArgument(callable $operation, string $description): void
{
    try {
        $operation();
    } catch (InvalidTaskArgumentException) {
        return;
    }

    throw new RuntimeException($description . ' — ожидалось исключение InvalidTaskArgumentException');
}

$cases = [
    'Новое задание, автор' => [Task::STATUS_NEW, null, 1, false, [CancelAction::class]],
    'Новое задание, исполнитель' => [Task::STATUS_NEW, null, 2, true, [ResponseAction::class]],
    'Новое задание, другой заказчик' => [Task::STATUS_NEW, null, 2, false, []],
    'Новое задание, автор с ролью исполнителя' => [Task::STATUS_NEW, null, 1, true, [CancelAction::class]],
    'Задание в работе, назначенный исполнитель' => [
        Task::STATUS_IN_PROGRESS, 3, 3, true, [DenyAction::class, CompleteAction::class],
    ],
    'Задание в работе, заказчик' => [Task::STATUS_IN_PROGRESS, 3, 1, false, []],
    'Задание в работе, другой исполнитель' => [Task::STATUS_IN_PROGRESS, 3, 2, true, []],
    'Выполненное задание, исполнитель' => [Task::STATUS_COMPLETE, 3, 3, true, []],
    'Отменённое задание, заказчик' => [Task::STATUS_CANCEL, 3, 1, false, []],
    'Просроченное задание, исполнитель' => [Task::STATUS_EXPIRED, 3, 3, true, []],
];

foreach ($cases as $description => [$status, $performerId, $userId, $isPerformer, $expected]) {
    $task = new Task($status, $performerId, 1);
    $actions = $task->getAvailableActions($status, $userId, $isPerformer);
    checkSame(
        $expected,
        array_map(static fn (AbstractAction $action): string => get_class($action), $actions),
        $description
    );
}

$availableActions = new AvailableActions(Task::STATUS_NEW, 3, 1);
checkSame([ResponseAction::class], array_map('get_class', $availableActions->getAvailableActions(
    AvailableActions::ROLE_PERFORMER,
    2
)), 'Доступные действия по роли');

$availableActions->setStatus(Task::STATUS_IN_PROGRESS);
checkSame([DenyAction::class, CompleteAction::class], array_map('get_class', $availableActions->getAvailableActions(
    AvailableActions::ROLE_PERFORMER,
    3
)), 'Доступные действия после смены статуса');

$task = new Task(Task::STATUS_NEW, null, 1);
checkSame([
    'act_cancel' => 'Отменить',
    'act_response' => 'Откликнуться',
    'act_deny' => 'Отказаться',
    'act_complete' => 'Завершить',
], $task->getActionMap(), 'Названия и внутренние имена действий');

checkSame(Task::STATUS_CANCEL, $task->getNextStatus(new CancelAction()), 'Переход после отмены');
checkSame(Task::STATUS_CANCEL, $task->getNextStatus(new DenyAction()), 'Переход после отказа');
checkSame(Task::STATUS_COMPLETE, $task->getNextStatus(new CompleteAction()), 'Переход после завершения');
checkSame(null, $task->getNextStatus(new ResponseAction()), 'Статус после отклика');
checkSame(Task::STATUS_CANCEL, $task->getNextStatus('action_cancel'), 'Переход по прежнему имени действия');

checkInvalidArgument(static fn (): Task => new Task('unknown', null, 1), 'Статус при создании задания');
checkInvalidArgument(
    static fn (): AvailableActions => new AvailableActions('unknown', null, 1),
    'Статус при создании списка действий'
);
checkInvalidArgument(
    static fn (): array => $task->getAvailableActions('unknown', 1, false),
    'Статус при определении доступных действий'
);
checkInvalidArgument(
    static fn (): array => $availableActions->getAvailableActions('unknown', 3),
    'Роль при определении доступных действий'
);
checkInvalidArgument(static fn (): ?string => $task->getNextStatus('unknown'), 'Неизвестное действие');
checkInvalidArgument(
    static function () use ($availableActions): void {
        $availableActions->setFinishDate(new DateTime('yesterday'));
    },
    'Срок выполнения в прошлом'
);
checkInvalidArgument(
    static function () use ($availableActions): void {
        $availableActions->setStatus('unknown');
    },
    'Недопустимая смена статуса'
);
checkSame([DenyAction::class, CompleteAction::class], array_map('get_class', $availableActions->getAvailableActions(
    AvailableActions::ROLE_PERFORMER,
    3
)), 'Доступные действия после недопустимой смены статуса');

echo 'Все проверки пройдены, в том числе ' . count($cases) . ' сочетаний статуса и пользователя.' . PHP_EOL;
