<?php

namespace taskforce\logic;

use taskforce\exceptions\InvalidTaskArgumentException;
use taskforce\logic\actions\AbstractAction;
use taskforce\logic\actions\CancelAction;
use taskforce\logic\actions\CompleteAction;
use taskforce\logic\actions\DenyAction;
use taskforce\logic\actions\ResponseAction;

class Task
{
    public const STATUS_NEW = 'new';
    public const STATUS_IN_PROGRESS = 'proceed';
    public const STATUS_CANCEL = 'cancel';
    public const STATUS_COMPLETE = 'complete';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'Новое',
        self::STATUS_IN_PROGRESS => 'В работе',
        self::STATUS_CANCEL => 'Отменено',
        self::STATUS_COMPLETE => 'Выполнено',
        self::STATUS_EXPIRED => 'Просрочено',
        self::STATUS_FAILED => 'Провалено',
    ];

    private string $status;
    private ?int $performerId;
    private int $clientId;

    public function __construct(string $status, ?int $performerId, int $clientId)
    {
        $this->validateStatus($status);
        $this->status = $status;
        $this->performerId = $performerId;
        $this->clientId = $clientId;
    }

    public function getStatusMap(): array
    {
        return self::STATUS_LABELS;
    }

    public function getActionMap(): array
    {
        $map = [];
        foreach ($this->getActionDefinitions() as [$action]) {
            $map[$action->getInternalName()] = $action->getLabel();
        }

        return $map;
    }

    public function getNextStatus(AbstractAction|string $action): ?string
    {
        $name = $action instanceof AbstractAction ? $action->getInternalName() : $action;
        if (str_starts_with($name, 'action_')) {
            $name = 'act_' . substr($name, strlen('action_'));
        }

        foreach ($this->getActionDefinitions() as [$candidate, , $nextStatus]) {
            if ($candidate->getInternalName() === $name) {
                return $nextStatus;
            }
        }

        throw new InvalidTaskArgumentException('Неизвестное действие');
    }

    /** @return list<AbstractAction> */
    public function getAvailableActions(string $status, int $userId, bool $isPerformer): array
    {
        $this->validateStatus($status);

        $availableActions = [];
        foreach ($this->getActionDefinitions() as [$action, $allowedStatus]) {
            $performerAction = $action instanceof ResponseAction || $action instanceof DenyAction;
            if ($allowedStatus !== $status || $performerAction !== $isPerformer) {
                continue;
            }

            if ($action->checkRights($this->performerId, $this->clientId, $userId)) {
                $availableActions[] = $action;
            }
        }

        return $availableActions;
    }

    private function validateStatus(string $status): void
    {
        if (!array_key_exists($status, $this->getStatusMap())) {
            throw new InvalidTaskArgumentException('Неизвестный статус задания');
        }
    }

    /** @return list<array{AbstractAction, string, ?string}> */
    private function getActionDefinitions(): array
    {
        return [
            [new CancelAction(), self::STATUS_NEW, self::STATUS_CANCEL],
            [new ResponseAction(), self::STATUS_NEW, null],
            [new DenyAction(), self::STATUS_IN_PROGRESS, self::STATUS_FAILED],
            [new CompleteAction(), self::STATUS_IN_PROGRESS, self::STATUS_COMPLETE],
        ];
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getPerformerId(): ?int
    {
        return $this->performerId;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }
}
