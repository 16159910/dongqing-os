<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\admin\service\NavService;
use app\common\service\CategoryService;

/** 网址导航 */
class Nav extends ContentController
{
    protected function service(): ContentService
    {
        return new NavService();
    }

    protected function meta(): array
    {
        return ['网址导航', 'fa-solid fa-compass', 'nav'];
    }

    protected function extraVars(): array
    {
        return ['categories' => CategoryService::names('nav')];
    }

    public function detail(): \think\Response
    {
        return $this->success($this->service()->find((int) input('get.id')));
    }
}
