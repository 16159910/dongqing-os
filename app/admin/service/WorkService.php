<?php
namespace app\admin\service;

use app\common\model\Work;

class WorkService extends ContentService
{
    protected function modelClass(): string
    {
        return Work::class;
    }

    protected function fields(): array
    {
        return [
            'grp'    => ['text', 20, true, '分组'],
            'title'  => ['text', 100, true, '标题'],
            'cover'  => ['image', 255, false, '封面'],
            'url'    => ['url', 500, true, '链接'],
            'open_mode' => ['enum:window,link', 10, true, '打开方式'],
            'sort'   => ['int', 0, false, '排序'],
            'status' => ['switch', 0, false, '状态'],
        ];
    }
}
