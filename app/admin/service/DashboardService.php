<?php
namespace app\admin\service;

use app\common\model\App;
use app\common\model\Article;
use app\common\model\Contact;
use app\common\model\Doc;
use app\common\model\Link;
use app\common\model\Nav;
use app\common\model\Software;
use app\common\model\Log;
use app\common\model\Video;
use app\common\model\Work;

class DashboardService
{
    public function stats(): array
    {
        return [
            'article' => Article::count(),
            'software' => Software::count(),
            'nav'     => Nav::count(),
            'app'     => App::count(),
            'video'   => Video::count(),
            'doc'     => Doc::count(),
            'work'    => Work::count(),
            'contact' => Contact::count(),
            'link'    => Link::count(),
        ];
    }

    public function recentLogs(int $limit = 10): array
    {
        return Log::order('id', 'desc')->limit($limit)->select()->toArray();
    }
}
