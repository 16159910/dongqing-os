<?php
namespace app\home\service;

use app\common\model\Nav;
use app\common\service\CategoryService;
use app\common\service\RichTextService;
use app\common\service\StatService;

/** 前台网址导航：列表、介绍页、跳转计数 */
class NavReadService
{
    /**
     * 后加的字段给个默认值：服务器上的表结构缓存（runtime/cache）如果还是加字段之前的，
     * 查出来会缺这几个字段，页面照常显示，不至于报错（清掉 runtime/cache 后就完整了）
     */
    private const DEFAULTS = ['type' => 'link', 'qrcode' => ''];

    public static function url(array $n): string
    {
        return '/nav/' . ($n['slug'] !== '' ? $n['slug'] : $n['id']);
    }

    public function list(): array
    {
        $rows = CategoryService::sortRows('nav', Nav::where('status', 1)->withoutField('content')->order('sort', 'asc')->order('id', 'asc')->select()->toArray(), 'category');
        return array_map(fn($n) => $n + self::DEFAULTS + ['page' => self::url($n), 'go' => '/go/' . $n['id'], 'host' => (string) parse_url($n['url'], PHP_URL_HOST)], $rows);
    }

    public function categories(array $list): array
    {
        return array_values(array_unique(array_filter(array_column($list, 'category'))));
    }

    public function find(string $key): ?array
    {
        $q   = Nav::where('status', 1);
        $row = ctype_digit($key) ? $q->where('id', (int) $key)->find() : $q->where('slug', $key)->find();
        if (!$row) {
            return null;
        }
        $n         = $row->toArray() + self::DEFAULTS;
        $n['page'] = self::url($n);
        $n['go']   = '/go/' . $n['id'];
        $n['host'] = (string) parse_url($n['url'], PHP_URL_HOST);
        $n['html'] = RichTextService::render((string) $n['content']);
        $n['desc'] = $n['summary'] !== '' ? $n['summary'] : ($n['name'] . ' - ' . $n['host']);
        return $n;
    }

    /** 跳转：记点击后返回目标网址 */
    public function go(int $id): ?string
    {
        $url = Nav::where('id', $id)->where('status', 1)->value('url');
        if (!$url) {
            return null;
        }
        Nav::where('id', $id)->inc('clicks')->update();
        StatService::hit('click', 'nav:' . $id);
        return (string) $url;
    }
}
