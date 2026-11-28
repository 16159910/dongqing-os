<?php
namespace app\admin\controller;

use app\admin\service\StatReportService;

/** 访问统计 */
class Stat extends BaseAdmin
{
    public function index(): \think\Response
    {
        $this->setPageConfig('访问统计', 'fa-solid fa-chart-line', 'stat');
        return $this->view('stat/index');
    }

    public function data(): \think\Response
    {
        return $this->success((new StatReportService())->report((int) input('get.days', 30)));
    }
}
