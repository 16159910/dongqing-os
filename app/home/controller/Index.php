<?php
namespace app\home\controller;

use app\common\service\DataVersionService;
use app\common\service\StatService;
use app\home\service\SiteService;

class Index
{
    /** 首页：同一个网址，电脑显示 macOS 桌面版，手机显示 iOS 主屏版 */
    public function index(): \think\Response
    {
        $service = new SiteService();
        // 搜索引擎爬虫：给一个内容完整、直接可见的介绍页（访客看到的桌面内容是同一份）
        if ($service->currentIsBot()) {
            return view('index/bot', $service->readerVars() + $service->botHome());
        }
        $mobile = $service->currentIsMobile();
        return view($mobile ? 'index/ios' : 'index/mac', $service->pageVars($mobile));
    }

    /**
     * 桌面数据包：window.DQ_DATA = {...}。
     * 带的版本号和当前一致就让浏览器缓存一年（内容一变版本号就变），否则不缓存。
     */
    public function data(): \think\Response
    {
        $hit = input('get.v') === DataVersionService::get();
        return response((new SiteService())->payloadScript())
            ->contentType('application/javascript')
            ->header(['Cache-Control' => $hit ? 'public, max-age=31536000, immutable' : 'no-cache']);
    }

    /** 统计上报（页面浏览 / 点击），立即返回空响应 */
    public function track(): \think\Response
    {
        try {
            StatService::record(input('get.'), (string) request()->header('user-agent'), request()->host(true));
        } catch (\Throwable $e) {
            // 统计失败不影响访客
        }
        return response('', 204);
    }
}
