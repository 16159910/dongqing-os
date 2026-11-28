<?php
namespace app\common\service;

use app\common\model\Article;
use app\common\model\Stat;

/**
 * 访问统计：前台页面脚本上报，按天累计到 dq_stat。
 * 爬虫一般不运行脚本，再按 UA 过滤一遍；「人数」由浏览器本地记录当天是否来过，不用 Cookie。
 */
class StatService
{
    public const SOURCES = [
        'wechat' => '微信', 'qq' => 'QQ', 'bilibili' => 'B站', 'douyin' => '抖音', 'xhs' => '小红书', 'weibo' => '微博',
        'zhihu' => '知乎', 'x' => 'X', 'search' => '搜索引擎', 'direct' => '直接访问', 'other' => '其他网站',
    ];

    /** 某天某项 +1（$uv 为 1 时人数也 +1） */
    public static function hit(string $kind, string $item, int $uv = 0, ?string $day = null): void
    {
        $day = $day ?? date('Y-m-d');
        $w   = ['day' => $day, 'kind' => $kind, 'item' => $item];
        if (Stat::where($w)->inc('pv')->inc('uv', $uv)->update()) {
            return;
        }
        try {
            Stat::create($w + ['pv' => 1, 'uv' => $uv]);
        } catch (\Throwable $e) {
            // 两个请求同时插入撞了唯一键，改为累加
            Stat::where($w)->inc('pv')->inc('uv', $uv)->update();
        }
    }

    /**
     * 处理一次上报。参数：
     *   e=pv    p=home|article:ID  u=这一页今天第一次看  v=今天第一次来  l=这次进站的第一页  r=来源网址的域名
     *   e=click i=app:3 / link:2 / video:5 ...
     */
    public static function record(array $q, string $ua, string $host): void
    {
        if ($ua === '' || preg_match('/bot|spider|crawl|slurp|headless|lighthouse|curl|wget|python/i', $ua)) {
            return;
        }
        $e = (string) ($q['e'] ?? '');
        if ($e === 'click') {
            $item = (string) ($q['i'] ?? '');
            // 只认前台真实会上报的格式，防止有人乱刷造出无数条统计记录
            if (preg_match('/^((app|link|video|doc|work|soft|nav):\d{1,9}|sys:(term|doc|nav|notes|store|fx|team|videos)|search:(article|software|nav|app|video|doc|work))$/', $item)) {
                self::hit('click', $item);
            }
            return;
        }
        if ($e !== 'pv') {
            return;
        }
        $page = (string) ($q['p'] ?? '');
        $u    = empty($q['u']) ? 0 : 1;
        $v    = empty($q['v']) ? 0 : 1;
        if ($page === 'home') {
            self::hit('page', 'home', $u);
        } elseif (preg_match('/^article:(\d{1,9})$/', $page, $m)) {
            if (!Article::where('id', (int) $m[1])->where('status', 1)->count()) {
                return;
            }
            self::hit('page', 'article', $u);
            self::hit('art', $m[1], $u);
            Article::where('id', (int) $m[1])->inc('views')->update();
        } else {
            return;
        }
        if (!empty($q['l'])) {
            self::hit('src', self::source(strtolower((string) ($q['r'] ?? '')), $ua, $host), $v);
            self::hit('dev', preg_match('/iPhone|iPod|Android.*Mobile|HarmonyOS.*Mobile|Windows Phone/i', $ua) ? 'ios' : 'mac', $v);
        }
    }

    /** 来源分类：微信 / QQ 看 UA，其他看来源网址的域名 */
    public static function source(string $ref, string $ua, string $host): string
    {
        if (stripos($ua, 'MicroMessenger') !== false) {
            return 'wechat';
        }
        if (preg_match('/ QQ\//', $ua)) {
            return 'qq';
        }
        if ($ref === '' || $ref === strtolower($host)) {
            return 'direct';
        }
        $map = [
            'bilibili' => '/bilibili\.com|b23\.tv/', 'douyin' => '/douyin\.com|iesdouyin/', 'xhs' => '/xiaohongshu\.com|xhslink/',
            'weibo' => '/weibo\.(com|cn)/', 'zhihu' => '/zhihu\.com/', 'x' => '/(^|\.)x\.com$|t\.co$|twitter\.com/', 'wechat' => '/weixin|qq\.com$/',
            'search' => '/baidu\.|google\.|bing\.|sogou\.|so\.com|sm\.cn|yandex\.|duckduckgo\./',
        ];
        foreach ($map as $key => $re) {
            if (preg_match($re, $ref)) {
                return $key;
            }
        }
        return 'other';
    }
}
