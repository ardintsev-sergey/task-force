<?php

namespace taskforce\logic\actions;

class ResponseAction extends AbstractAction
{
    public function getLabel(): string
    {
        return 'Откликнуться';
    }

    public function getInternalName(): string
    {
        return 'act_response';
    }

    public function checkRights(?int $performerId, int $clientId, int $userId): bool
    {
        return $userId !== $clientId;
    }
}
