<?php
namespace app\admin\service;

use app\common\model\Doc;

class DocService extends ContentService
{
    protected function modelClass(): string
    {
        return Doc::class;
    }

    protected function deskType(): string
    {
        return 'doc';
    }

    protected function fields(): array
    {
        return [
            'title'  => ['text', 150, true, '标题'],
            'url'    => ['url', 500, true, '链接'],
            'tag'    => ['text', 20, false, '标签'],
            'source' => ['text', 20, false, '来源'],
            'sort'   => ['int', 0, false, '排序'],
            'status' => ['switch', 0, false, '状态'],
        ];
    }
}
