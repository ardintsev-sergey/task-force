<?php

declare(strict_types=1);

namespace app\components;

use yii\web\UrlManager as YiiUrlManager;

class UrlManager extends YiiUrlManager
{
    public function parseRequest($request)
    {
        if ($request->getPathInfo() === '') {
            $route = $request->getQueryParam($this->routeParam);
            if (is_string($route) && $route !== '') {
                return [$route, []];
            }
        }

        return parent::parseRequest($request);
    }
}
