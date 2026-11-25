<?php

namespace taskforce\logic\actions;

abstract class AbstractAction
{
    abstract public function getLabel(): string;

    abstract public function getInternalName(): string;

    abstract public function checkRights(?int $performerId, int $clientId, int $userId): bool;
}
