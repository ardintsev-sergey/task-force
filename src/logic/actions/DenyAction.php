<?php

namespace taskforce\logic\actions;

class DenyAction extends AbstractAction
{
    public function getLabel(): string
    {
        return 'Отказаться';
    }

    public function getInternalName(): string
    {
        return 'act_deny';
    }

    public function checkRights(?int $performerId, int $clientId, int $userId): bool
    {
        return $userId === $performerId;
    }
}
