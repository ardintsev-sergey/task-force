<?php

namespace taskforce\logic\actions;

class CompleteAction extends AbstractAction
{
    public function getLabel(): string
    {
        return 'Завершить';
    }

    public function getInternalName(): string
    {
        return 'act_complete';
    }

    public function checkRights(?int $performerId, int $clientId, int $userId): bool
    {
        return $userId === $performerId;
    }
}
