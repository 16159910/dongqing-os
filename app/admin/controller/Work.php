<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\common\service\CategoryService;
use app\admin\service\WorkService;

/** 作品案例 */
class Work extends ContentController
{
    protected function service(): ContentService
    {
        return new WorkService();
    }

    protected function meta(): array
    {
        return ['作品案例', 'fa-solid fa-compass', 'work'];
    }

    protected function extraVars(): array
    {
        return ['groups' => CategoryService::names('work')];
    }
}
