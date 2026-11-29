<?php
namespace app\admin\controller;

use app\admin\service\AppService;
use app\admin\service\ContentService;
use app\common\service\LogService;
use app\common\service\UploadService;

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

    /** 上传 HTML 文件包（html + css + js） */
    public function uploadBundle(): \think\Response
    {
        try {
            $files = request()->file('files');
            $info  = UploadService::htmlBundle(is_array($files) ? $files : [$files]);
        } catch (\Throwable $e) {
            return $this->error($e instanceof \RuntimeException ? $e->getMessage() : '上传失败，可能超过了服务器允许的大小');
        }
        LogService::record('桌面应用', '上传', '上传 HTML 文件：' . implode('、', $info['files']));
        return $this->success($info);
    }
}
