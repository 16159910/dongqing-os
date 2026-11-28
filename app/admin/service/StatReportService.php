<?php
namespace app\admin\service;

use app\common\service\SysAppService;
use app\common\model\App;
use app\common\model\Article;
use app\common\model\Doc;
use app\common\model\Link;
use app\common\model\Nav;
use app\common\model\Software;
use app\common\model\Stat;
use app\common\model\Video;
use app\common\model\Work;
use app\common\service\StatService;

/** 后台访问统计报表 */
class StatReportService
{

    public function report(int $days): array
    {
        $days  = in_array($days, [7, 30, 90], true) ? $days : 30;
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $today = date('Y-m-d');

        // 每天的浏览 / 访客（首页 + 文章页合计），没数据的日子补 0
        $rows  = Stat::where('kind', 'page')->where('day', '>=', $start)->field('day, SUM(pv) AS pv, SUM(uv) AS uv')->group('day')->select()->toArray();
        $byDay = array_column($rows, null, 'day');
        $daily = [];
        for ($t = strtotime($start); $t <= strtotime($today); $t += 86400) {
            $d       = date('Y-m-d', $t);
            $daily[] = ['day' => $d, 'pv' => (int) ($byDay[$d]['pv'] ?? 0), 'uv' => (int) ($byDay[$d]['uv'] ?? 0)];
        }
        $sum = fn(string $k) => array_sum(array_column($daily, $k));

        return [
            'days'     => $days,
            'today'    => ['pv' => (int) ($byDay[$today]['pv'] ?? 0), 'uv' => (int) ($byDay[$today]['uv'] ?? 0)],
            'total'    => ['pv' => $sum('pv'), 'uv' => $sum('uv')],
            'daily'    => $daily,
            'sources'  => $this->group('src', $start, fn($k) => StatService::SOURCES[$k] ?? $k),
            'devices'  => $this->group('dev', $start, fn($k) => $k === 'ios' ? '手机' : '电脑'),
            'clicks'   => $this->group('click', $start, [$this, 'clickName'], 20),
            'articles' => $this->group('art', $start, fn($k) => (string) (Article::where('id', (int) $k)->value('title') ?: '（已删除）'), 10),
        ];
    }

    /** 某类统计按 item 汇总，按次数从多到少 */
    private function group(string $kind, string $start, callable $name, int $limit = 0): array
    {
        $q = Stat::where('kind', $kind)->where('day', '>=', $start)->field('item, SUM(pv) AS pv, SUM(uv) AS uv')->group('item')->order('pv', 'desc');
        if ($limit) {
            $q->limit($limit);
        }
        return array_map(fn($r) => ['key' => $r['item'], 'name' => $name($r['item']), 'pv' => (int) $r['pv'], 'uv' => (int) $r['uv']], $q->select()->toArray());
    }

    /** click 的 item 形如 app:3，换成能看懂的名字 */
    public function clickName(string $item): string
    {
        [$type, $id] = array_pad(explode(':', $item, 2), 2, '');
        $map = [
            'app'   => ['桌面应用', fn() => App::where('id', (int) $id)->value('name')],
            'link'  => ['Dock 链接', fn() => Link::where('id', (int) $id)->value('name')],
            'video' => ['视频', fn() => Video::where('id', (int) $id)->value('title')],
            'doc'   => ['文档', fn() => Doc::where('id', (int) $id)->value('title')],
            'work'  => ['作品', fn() => Work::where('id', (int) $id)->value('title')],
            'sys'   => ['系统', fn() => SysAppService::windows()[$id] ?? $id],
            'soft'  => ['软件下载', fn() => Software::where('id', (int) $id)->value('name')],
            'nav'   => ['导航跳转', fn() => Nav::where('id', (int) $id)->value('name')],
            'search' => ['终端搜索结果', fn() => \app\home\service\SearchService::TYPE_NAMES[$id] ?? $id],
        ];
        if (!isset($map[$type])) {
            return $item;
        }
        return $map[$type][0] . ' · ' . ($map[$type][1]() ?: '（已删除）');
    }
}
