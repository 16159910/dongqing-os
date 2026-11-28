<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\admin\service\VideoService;

/** 桌面视频 */
class Video extends ContentController
{
    protected function service(): ContentService
    {
        return new VideoService();
    }

    protected function meta(): array
    {
        return ['桌面视频', 'fa-solid fa-film', 'video'];
    }
}
