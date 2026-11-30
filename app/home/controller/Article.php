<?php
namespace app\home\controller;

use app\common\service\SystemConfigService;
use app\home\service\ArticleReadService;
use app\home\service\SeoService;
use app\home\service\SiteService;
use think\exception\HttpException;
use think\facade\View;

/**
 * 文章网址 /article、/article/{短网址或ID}：
 *   电脑访问 → 进入桌面，直接打开「文章」窗口并显示这篇（正文由服务端写进页面，搜索引擎能读到）
 *   手机访问 → 独立的阅读页
 *   ?part=1  → 只返回正文片段（桌面窗口里切换文章用）
 */
class Article
{
    private function common(): array
    {
        return (new SiteService())->readerVars();
    }

    public function index(): \think\Response
    {
        $list = (new ArticleReadService())->list();
        $seo  = SeoService::build(['title' => '文章 - ' . SystemConfigService::get('site_title', ''), 'path' => '/article']);
        $site = new SiteService();
        if ($site->useDesktop()) {
            // 桌面：打开「文章」窗口；列表链接写进页面给搜索引擎
            $links = implode('', array_map(fn($a) => '<li><a href="' . $a['url'] . '">' . htmlspecialchars($a['title']) . '</a></li>', $list));
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'notes'],
                'preload' => '<nav data-preload="list"><h1>文章</h1><ul>' . $links . '</ul></nav>',
            ]));
        }
        return view('article/index', $this->common() + ['list' => $list, 'seo' => $seo]);
    }

    public function show(string $key): \think\Response
    {
        $service = new ArticleReadService();
        $a       = $service->find($key);
        if (!$a) {
            throw new HttpException(404, '文章不存在');
        }
        $part = input('get.part') === '1';
        // 用 ID 访问了有短网址的文章，301 到短网址，避免同一篇文章两个网址
        if (!$part && ctype_digit($key) && $a['slug'] !== '') {
            return redirect($a['url'], 301);
        }
        $common  = $this->common();
        $vars    = $common + ['a' => $a, 'nb' => $service->neighbors($a)];
        $docTitle = $a['title'] . ' - ' . $common['owner'];
        if ($part) {
            return json(['code' => 0, 'msg' => 'ok', 'data' => [
                'id' => $a['id'], 'title' => $a['title'], 'docTitle' => $docTitle, 'url' => $a['url'],
                'html' => View::fetch('article/_content', $vars),
            ]]);
        }
        $seo = SeoService::build([
            'title'  => $docTitle,
            'desc'   => $a['desc'],
            'path'   => $a['url'],
            'image'  => $a['cover'],
            'type'   => 'article',
            'jsonld' => [
                '@context'      => 'https://schema.org',
                '@type'         => 'BlogPosting',
                'headline'      => $a['title'],
                'description'   => $a['desc'],
                'image'         => $a['cover'] !== '' ? SeoService::abs($a['cover']) : null,
                'datePublished' => date('c', strtotime($a['publish_time'])),
                'dateModified'  => date('c', strtotime((string) $a['update_time'])),
                'author'        => SeoService::person(),
                'mainEntityOfPage' => SeoService::abs($a['url']),
            ],
        ]);
        $site = new SiteService();
        // ?read=1：在单独的阅读页打开（桌面窗口里的「在新页面打开」）；规范网址仍是原文章网址
        $read = input('get.read') === '1';
        if ($site->useDesktop() && !$read) {
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'notes', 'article' => $a['id'], 'url' => $a['url']],
                'preload' => '<div data-preload="article" data-id="' . $a['id'] . '">' . View::fetch('article/_content', $vars) . '</div>',
            ]));
        }
        // 封面只在单独阅读页显示，桌面窗口里不显示
        return view('article/show', $vars + ['seo' => $seo, 'readMode' => $read ? '1' : '0', 'showCover' => true]);
    }
}
