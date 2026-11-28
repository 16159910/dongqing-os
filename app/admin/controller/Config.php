<?php
namespace app\admin\controller;

use app\admin\service\SiteConfigService;
use app\common\service\DataVersionService;
use app\common\service\LogService;
use app\common\service\SysAppService;
use app\common\service\UploadService;

/** 网站设置：分成几个页面，保存走同一个接口 */
class Config extends BaseAdmin
{
    /** 设置页：按分区显示（基本信息 / 外观与壁纸 / 系统应用 / 锁屏与启动 / SEO 与分享 / 右键与防护） */
    public function site(string $section = 'basic'): \think\Response
    {
        $section = isset(SiteConfigService::SECTIONS[$section]) ? $section : 'basic';
        [$title, $icon] = SiteConfigService::SECTIONS[$section];
        $this->setPageConfig($title, $icon, 'config-' . $section);
        $service = new SiteConfigService();
        return $this->view('config/site', ['section' => $section, 'config' => $service->get(), 'openOptions' => $service->openOptions(), 'sysIcons' => SysAppService::labels(), 'sysNames' => SysAppService::names()]);
    }

    public function saveSite(): \think\Response
    {
        try {
            (new SiteConfigService())->save(input('post.'));
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }
        DataVersionService::touch();
        LogService::record('网站配置', '保存', '修改了网站配置');
        return $this->success();
    }

    public function upload(): \think\Response
    {
        try {
            return $this->success(['url' => UploadService::image(request()->file('file'), input('get.keep') !== '1')]);
        } catch (\Throwable $e) {
            return $this->error($e instanceof \RuntimeException ? $e->getMessage() : '上传失败：' . $e->getMessage());
        }
    }
}
