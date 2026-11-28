<?php
namespace app\admin\service;

use app\common\model\Video;

class VideoService extends ContentService
{
    protected function modelClass(): string
    {
        return Video::class;
    }

    protected function fields(): array
    {
        return [
            'title'    => ['text', 100, true, '标题'],
            'cover'    => ['image', 255, false, '封面'],
            'url'      => ['url', 500, true, '视频链接'],
            'embed'    => ['url', 500, false, '站内播放地址'],
            'platform' => ['text', 20, false, '平台'],
            'sort'     => ['int', 0, false, '排序'],
            'status'   => ['switch', 0, false, '状态'],
        ];
    }
}
