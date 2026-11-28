<?php
namespace app\admin\controller;

use app\admin\service\DashboardService;

class Index extends BaseAdmin
{
    public function index(): \think\Response
    {
        $this->setPageConfig('仪表板', 'fa-solid fa-gauge-high', 'dashboard');
        $service = new DashboardService();
        return $this->view('index/index', ['stats' => $service->stats(), 'logs' => $service->recentLogs()]);
    }
}
