<?php

namespace taskforce\lodic\actions;

class DenyAction extends AbstractAction
{
  public static function getLabel()
  {
    return 'Отвергнуть';
  }

  public static function getInternalName()
  {
    return 'act_deny';
  }

  public static function checkRights($userId, $performerId, $clientId)
  {
    return $userId == $clientId;
  }
}
