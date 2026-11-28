<?php
namespace app\admin\controller;

use app\admin\service\AppService;
use app\admin\service\ContentService;

/** 桌面应用 */
class App extends ContentController
{
    protected function service(): ContentService
    {
        return new AppService();
    }

    protected function meta(): array
    {
        return ['桌面应用', 'fa-solid fa-table-cells-large', 'app'];
    }

    protected function extraVars(): array
    {
        return ['icons' => AppService::ICONS, 'modes' => AppService::MODES, 'places' => AppService::PLACES, 'mobiles' => AppService::MOBILE];
    }
}
