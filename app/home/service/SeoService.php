<?php
namespace app\home\service;

use app\common\service\SystemConfigService;

/**
 * 页面的搜索引擎 / 分享信息：标题、描述、关键词、规范网址、分享图、结构化数据。
 * 网址和图片要用完整地址（带域名），后台没填域名时用当前访问的域名。
 */
class SeoService
{
    public static function base(): string
    {
        $url = (string) SystemConfigService::get('site_url', '');
        return $url !== '' ? $url : request()->domain();
    }

    public static function abs(string $path): string
    {
        if ($path === '' || preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return self::base() . '/' . ltrim($path, '/');
    }

    /** 站长这个人：名字、身份、头像、各平台主页（sameAs），帮 AI 和搜索引擎把内容和人对应起来 */
    public static function person(): array
    {
        $cfg   = SystemConfigService::getAll();
        // 个人主页链接（结构化数据 sameAs）：每个页面都要用，按数据版本缓存
        [$links, $apps] = \think\facade\Cache::remember('dq_sameas_' . \app\common\service\DataVersionService::get(), fn() => [
            \app\common\model\Link::where('status', 1)->where('type', 'link')->column('url'),
            \app\common\model\App::where('status', 1)->where('mode', 'link')->column('url'),
        ], 3600);
        $same  = array_values(array_unique(array_filter(array_merge($links, $apps), fn($u) => preg_match('#^https?://#i', $u))));
        return array_filter([
            '@type'       => 'Person',
            '@id'         => self::base() . '/#me',
            'name'        => (string) ($cfg['owner_name'] ?? ''),
            'jobTitle'    => (string) ($cfg['owner_role'] ?? '') ?: null,
            'description' => (string) ($cfg['owner_bio'] ?? '') ?: null,
            'image'       => ($cfg['avatar'] ?? '') !== '' ? self::abs((string) $cfg['avatar']) : null,
            'url'         => self::base() . '/',
            'sameAs'      => $same ?: null,
        ]);
    }

    /** $page: title / desc / path / image / type(website|article) / jsonld(数组) */
    public static function build(array $page): array
    {
        $cfg   = SystemConfigService::getAll();
        $site  = (string) (($cfg['site_title'] ?? '') ?: ($cfg['site_name'] ?? ''));
        $image = $page['image'] ?? '';
        $image = $image !== '' ? $image : (string) (($cfg['share_image'] ?? '') ?: ($cfg['avatar'] ?? ''));
        $seo   = [
            'title'    => (string) ($page['title'] ?? $site),
            'site'     => $site,
            'desc'     => mb_substr(trim((string) ($page['desc'] ?? ($cfg['site_desc'] ?? ''))), 0, 200),
            'keywords' => (string) ($page['keywords'] ?? ($cfg['seo_keywords'] ?? '')),
            'url'      => self::abs((string) ($page['path'] ?? '/')),
            'image'    => self::abs($image),
            'type'     => (string) ($page['type'] ?? 'website'),
        ];
        $seo['jsonld'] = json_encode($page['jsonld'] ?? [
            '@context' => 'https://schema.org',
            '@graph'   => [
                ['@type' => 'WebSite', '@id' => self::base() . '/#site', 'name' => $site, 'url' => self::base() . '/', 'description' => $seo['desc'], 'author' => ['@id' => self::base() . '/#me']],
                self::person(),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        return $seo;
    }

    /**
     * 站点地图：首页、文章、软件、网址的列表页和每个详情页。
     * lastmod 用内容真实的更新日期（列表页取里面最新的一条），不每天都写今天，搜索引擎才会信；
     * 有封面 / 图标的附上图片，方便图片搜索收录
     */
    public static function sitemapXml(): string
    {
        $day  = fn(array $x) => substr((string) (($x['update_time'] ?? '') ?: ($x['publish_time'] ?? '') ?: ($x['create_time'] ?? '') ?: date('Y-m-d')), 0, 10);
        $urls = [];
        $add  = function (string $path, string $lastmod, string $image = '') use (&$urls) {
            $urls[] = ['loc' => self::abs($path), 'lastmod' => $lastmod, 'image' => $image !== '' ? self::abs($image) : ''];
        };
        $groups = [
            '/article'  => [(new ArticleReadService())->list(), 'url', 'cover'],
            '/software' => [(new SoftwareReadService())->list(), 'url', 'icon'],
            '/nav'      => [(new NavReadService())->list(), 'page', 'icon'],
        ];
        $newest = '';
        $items  = [];
        foreach ($groups as $list => [$rows, $urlKey, $imgKey]) {
            $latest = $rows ? max(array_map($day, $rows)) : '';
            $newest = max($newest, $latest);
            $items[] = [$list, $latest ?: date('Y-m-d'), $rows, $urlKey, $imgKey];
        }
        $add('/', $newest ?: date('Y-m-d'));
        foreach ($items as [$list, $latest, $rows, $urlKey, $imgKey]) {
            $add($list, $latest);
            foreach ($rows as $x) {
                $add((string) $x[$urlKey], $day($x), (string) ($x[$imgKey] ?? ''));
            }
        }
        $e   = fn($v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . $e($u['loc']) . '</loc><lastmod>' . $u['lastmod'] . '</lastmod>'
                . ($u['image'] !== '' ? '<image:image><image:loc>' . $e($u['image']) . '</image:loc></image:image>' : '') . "</url>\n";
        }
        return $xml . "</urlset>\n";
    }

    /** robots.txt：后台和接口类地址不让抓，省下抓取次数给内容页 */
    public static function robotsTxt(): string
    {
        return "User-agent: *\nDisallow: /admin\nDisallow: /go/\nDisallow: /search\nDisallow: /t$\nDisallow: /os-data\nAllow: /\n\nSitemap: " . self::base() . "/sitemap.xml\n";
    }
}
