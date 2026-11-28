<?php
namespace app\home\controller;

use app\common\service\SystemConfigService;
use app\home\service\ArticleReadService;
use app\home\service\NavReadService;
use app\home\service\SoftwareReadService;
use app\home\service\SeoService;

/** 给搜索引擎和订阅器的：站点地图、robots.txt、RSS */
class Seo
{
    public function sitemap(): \think\Response
    {
        return response(SeoService::sitemapXml(), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): \think\Response
    {
        return response(SeoService::robotsTxt(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** RSS：最近 20 篇文章 */
    public function feed(): \think\Response
    {
        $base  = SeoService::base();
        $title = (string) SystemConfigService::get('site_title', '');
        $e     = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $items = '';
        foreach ((new ArticleReadService())->list(20) as $a) {
            $items .= '<item><title>' . $e($a['title']) . '</title><link>' . $e($base . $a['url']) . '</link><guid>' . $e($base . $a['url']) . '</guid>'
                . '<pubDate>' . date(DATE_RSS, strtotime($a['publish_time'])) . '</pubDate><description>' . $e($a['summary']) . '</description></item>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>' . $e($title) . '</title><link>' . $e($base . '/') . '</link>'
            . '<description>' . $e(SystemConfigService::get('site_desc', '')) . '</description>' . $items . '</channel></rss>';
        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=utf-8']);
    }

    /**
     * /llms.txt：给 AI 看的网站说明（Markdown）——我是谁、有哪些内容，每项一句摘要加链接
     */
    public function llms(): \think\Response
    {
        $base = SeoService::base();
        $cfg  = SystemConfigService::getAll();
        $line = fn($title, $url, $desc) => '- [' . $title . '](' . $base . $url . ')' . ($desc !== '' ? '：' . preg_replace('/\s+/u', ' ', $desc) : '');
        $md   = '# ' . ($cfg['site_title'] ?? '') . "\n\n";
        $md  .= '> ' . trim(($cfg['owner_name'] ?? '') . '，' . ($cfg['owner_role'] ?? '') . '。' . ($cfg['owner_bio'] ?? ''), '，。') . "\n\n";
        if ($desc = (string) ($cfg['site_desc'] ?? '')) {
            $md .= $desc . "\n\n";
        }
        $sections = [
            '文章'   => array_map(fn($a) => $line($a['title'], $a['url'], (string) $a['summary']), (new ArticleReadService())->list()),
            'DQ Store（软件下载）' => array_map(fn($x) => $line($x['name'] . ($x['version'] ? ' v' . $x['version'] : ''), $x['url'], (string) $x['summary']), (new SoftwareReadService())->list()),
            '网址导航' => array_map(fn($x) => $line($x['name'], $x['page'], (string) $x['summary']), (new NavReadService())->list()),
        ];
        foreach ($sections as $name => $items) {
            if ($items) {
                $md .= '## ' . $name . "\n\n" . implode("\n", $items) . "\n\n";
            }
        }
        $md .= "## 其他\n\n- [站点地图](" . $base . "/sitemap.xml)\n- [RSS 订阅](" . $base . "/feed.xml)\n";
        return response($md)->contentType('text/markdown');
    }
}
