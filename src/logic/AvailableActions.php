<?php

namespace taskforce\logic;

use DateTime;
use taskforce\logic\actions\AbstractAction;

class AvailableActions
{
    public const STATUS_NEW = Task::STATUS_NEW;
    public const STATUS_IN_PROGRESS = Task::STATUS_IN_PROGRESS;
    public const STATUS_CANCEL = Task::STATUS_CANCEL;
    public const STATUS_COMPLETE = Task::STATUS_COMPLETE;
    public const STATUS_EXPIRED = Task::STATUS_EXPIRED;

    public const ROLE_PERFORMER = 'performer';
    public const ROLE_CLIENT = 'customer';

    private Task $task;
    private ?DateTime $finishDate = null;

    public function __construct(string $status, ?int $performerId, int $clientId)
    {
        $this->task = new Task($status, $performerId, $clientId);
    }

    public function setFinishDate(DateTime $dt): void
    {
        if ($dt > new DateTime()) {
            $this->finishDate = $dt;
        }
    }

    /** @return list<AbstractAction> */
    public function getAvailableActions(string $role, int $id): array
    {
        if (!in_array($role, [self::ROLE_CLIENT, self::ROLE_PERFORMER], true)) {
            throw new \InvalidArgumentException('Неизвестная роль пользователя');
        }

        return $this->task->getAvailableActions($this->task->getStatus(), $id, $role === self::ROLE_PERFORMER);
    }

    public function getNextStatus(AbstractAction|string $action): ?string
    {
        return $this->task->getNextStatus($action);
    }

    public function setStatus(string $status): void
    {
        if (array_key_exists($status, $this->task->getStatusMap())) {
            $this->task = new Task($status, $this->task->getPerformerId(), $this->task->getClientId());
        }
    }
}
