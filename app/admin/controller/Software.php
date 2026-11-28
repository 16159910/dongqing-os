<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\admin\service\SoftwareService;
use app\common\service\LogService;
use app\common\service\MarkdownService;
use app\common\service\UploadService;

/** 软件下载 */
class Software extends ContentController
{
    protected function service(): ContentService
    {
        return new SoftwareService();
    }

    protected function meta(): array
    {
        return ['软件下载', 'fa-solid fa-download', 'software'];
    }

    protected function extraVars(): array
    {
        return ['platforms' => SoftwareService::PLATFORMS, 'maxMb' => (int) floor(UploadService::maxUploadBytes() / 1048576)];
    }

    public function detail(): \think\Response
    {
        return $this->success($this->service()->find((int) input('get.id')));
    }

    public function preview(): \think\Response
    {
        return $this->success(['html' => MarkdownService::toHtml((string) input('post.content', ''))]);
    }

    /** 上传安装包 */
    public function uploadPackage(): \think\Response
    {
        try {
            $info = UploadService::package(request()->file('file'));
        } catch (\Throwable $e) {
            return $this->error($e instanceof \RuntimeException ? $e->getMessage() : '上传失败，可能超过了服务器允许的大小');
        }
        LogService::record('软件下载', '上传', '上传安装包：' . $info['name']);
        return $this->success($info);
    }
}
