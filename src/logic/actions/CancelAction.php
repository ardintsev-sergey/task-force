<?php

namespace taskforce\logic\actions;

class CancelAction extends AbstractAction
{
    public function getLabel(): string
    {
        return 'Отменить';
    }

    public function getInternalName(): string
    {
        return 'act_cancel';
    }

    public function checkRights(?int $performerId, int $clientId, int $userId): bool
    {
        return $userId === $clientId;
    }
}
