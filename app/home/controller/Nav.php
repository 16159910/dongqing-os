<?php
namespace app\home\controller;

use app\common\service\SystemConfigService;
use app\home\service\NavReadService;
use app\home\service\SeoService;
use app\home\service\SiteService;
use think\exception\HttpException;
use think\facade\View;

/** 网址导航：/nav 列表，/nav/{短网址或ID} 介绍页，/go/{id} 计数后跳转到目标网站 */
class Nav
{
    public function index(): \think\Response
    {
        $service = new NavReadService();
        $list    = $service->list();
        $seo     = SeoService::build(['title' => '网址导航 - ' . SystemConfigService::get('site_title', ''), 'path' => '/nav']);
        $site    = new SiteService();
        if ($site->useDesktop()) {
            $links = implode('', array_map(fn($n) => '<li><a href="' . $n['page'] . '">' . htmlspecialchars($n['name']) . '</a> ' . htmlspecialchars($n['summary']) . '</li>', $list));
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'nav'],
                'preload' => '<nav data-preload="list"><h1>网址导航</h1><ul>' . $links . '</ul></nav>',
            ]));
        }
        $cats = $service->categories($list);
        if (in_array('', array_column($list, 'category'), true)) {
            $cats[] = '';   // 没分类的放最后
        }
        return view('nav/index', $site->readerVars() + ['list' => $list, 'cats' => $cats, 'seo' => $seo]);
    }

    public function show(string $key): \think\Response
    {
        $n = (new NavReadService())->find($key);
        if (!$n) {
            throw new HttpException(404, '网址不存在');
        }
        $part = input('get.part') === '1';
        if (!$part && ctype_digit($key) && $n['slug'] !== '') {
            return redirect($n['page'], 301);
        }
        $site     = new SiteService();
        $vars     = $site->readerVars() + ['n' => $n];
        $docTitle = $n['name'] . ($n['summary'] ? ' - ' . mb_substr($n['summary'], 0, 30) : '') . ' | ' . $vars['owner'] . '的网址导航';
        if ($part) {
            return json(['code' => 0, 'msg' => 'ok', 'data' => ['id' => $n['id'], 'docTitle' => $docTitle, 'url' => $n['page'], 'html' => View::fetch('nav/_content', $vars)]]);
        }
        $seo = SeoService::build([
            'title'  => $docTitle,
            'desc'   => $n['desc'],
            'path'   => $n['page'],
            'image'  => $n['icon'],
            'jsonld' => ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $n['name'], 'description' => $n['desc'], 'url' => SeoService::abs($n['page']),
                'about' => ['@type' => 'WebSite', 'name' => $n['name'], 'url' => $n['url']]],
        ]);
        if ($site->useDesktop()) {
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'nav', 'url' => $n['page']],
                'preload' => '<div data-preload="detail">' . View::fetch('nav/_content', $vars) . '</div>',
            ]));
        }
        return view('nav/show', $vars + ['seo' => $seo]);
    }

    public function go(int $id): \think\Response
    {
        $url = (new NavReadService())->go($id);
        if (!$url) {
            throw new HttpException(404, '网址不存在');
        }
        return redirect($url, 302);
    }
}
