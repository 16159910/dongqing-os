<?php
namespace app\admin\controller;

use app\common\service\DataVersionService;
use app\common\service\DeskLayoutService;
use app\common\service\LogService;

/** 桌面布局：电脑桌面、电脑 Dock、手机主屏、手机 Dock 各放哪些图标、什么顺序 */
class Desk extends BaseAdmin
{
    public function index(): \think\Response
    {
        $this->setPageConfig('桌面布局', 'fa-solid fa-table-cells-large', 'desk');
        $service = new DeskLayoutService();
        $catalog = $service->catalog();
        $data    = ['catalog' => $catalog, 'layout' => $service->resolve($catalog), 'types' => DeskLayoutService::TYPES, 'zones' => DeskLayoutService::ZONES];
        return $this->view('desk/index', ['deskJson' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)]);
    }

    public function save(): \think\Response
    {
        $service = new DeskLayoutService();
        if (input('post.reset')) {
            $service->reset();
            DataVersionService::touch();
            LogService::record('桌面布局', '恢复默认', '电脑 / 手机的桌面和 Dock 恢复成默认摆法');
            return $this->success();
        }
        $lists = [];
        foreach (array_keys(DeskLayoutService::ZONES) as $zone) {
            $lists[$zone] = (array) input('post.' . $zone . '/a', []);
        }
        try {
            $service->save($lists);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }
        DataVersionService::touch();
        LogService::record('桌面布局', '保存', '调整了电脑 / 手机的桌面和 Dock 摆放');
        return $this->success();
    }
}
