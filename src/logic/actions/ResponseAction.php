<?php

namespace taskforce\lodic\actions;

class ResponseAction extends AbstractAction
{
  public static function getLabel()
  {
    return 'Подтвердить';
  }

  public static function getInternalName()
  {
    return 'act_response';
  }

  public static function checkRights($userId, $performerId, $clientId)
  {
    return $userId == $clientId;
  }
}
