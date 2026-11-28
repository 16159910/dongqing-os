<?php
namespace app\home\controller;

use app\common\service\SystemConfigService;
use app\home\service\SeoService;
use app\home\service\SiteService;
use app\home\service\SoftwareReadService;
use think\exception\HttpException;
use think\facade\View;

/** 软件：/software 列表，/software/{短网址或ID} 介绍页，/software/{key}/download/{n} 下载（计数后跳转） */
class Software
{
    public function index(): \think\Response
    {
        $list = (new SoftwareReadService())->list();
        $seo  = SeoService::build(['title' => 'DQ Store · 软件下载 - ' . SystemConfigService::get('site_title', ''), 'path' => '/software']);
        $site = new SiteService();
        if ($site->useDesktop()) {
            $links = implode('', array_map(fn($s) => '<li><a href="' . $s['url'] . '">' . htmlspecialchars($s['name']) . '</a> ' . htmlspecialchars($s['summary']) . '</li>', $list));
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'store'],
                'preload' => '<nav data-preload="list"><h1>DQ Store · 软件下载</h1><ul>' . $links . '</ul></nav>',
            ]));
        }
        return view('software/index', $site->readerVars() + ['list' => $list, 'seo' => $seo]);
    }

    public function show(string $key): \think\Response
    {
        $s = (new SoftwareReadService())->find($key);
        if (!$s) {
            throw new HttpException(404, '软件不存在');
        }
        $part = input('get.part') === '1';
        if (!$part && ctype_digit($key) && $s['slug'] !== '') {
            return redirect($s['url'], 301);
        }
        $site     = new SiteService();
        $vars     = $site->readerVars() + ['s' => $s];
        $docTitle = $s['name'] . ($s['version'] ? ' ' . $s['version'] : '') . ' 下载 - ' . $vars['owner'];
        if ($part) {
            return json(['code' => 0, 'msg' => 'ok', 'data' => ['id' => $s['id'], 'docTitle' => $docTitle, 'url' => $s['url'], 'html' => View::fetch('software/_content', $vars)]]);
        }
        $seo = SeoService::build([
            'title'  => $docTitle,
            'desc'   => $s['desc'],
            'path'   => $s['url'],
            'image'  => $s['icon'],
            'jsonld' => [
                '@context'            => 'https://schema.org',
                '@type'               => 'SoftwareApplication',
                'name'                => $s['name'],
                'description'         => $s['desc'],
                'softwareVersion'     => $s['version'] ?: null,
                'operatingSystem'     => implode(', ', $s['plats']) ?: null,
                'applicationCategory' => 'UtilitiesApplication',
                'url'                 => SeoService::abs($s['url']),
                'image'               => $s['icon'] !== '' ? SeoService::abs($s['icon']) : null,
                'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'CNY'],
                'author'              => SeoService::person(),
            ],
        ]);
        if ($site->useDesktop()) {
            return view('index/mac', $site->pageVars(false, [
                'seo' => $seo, 'lockOff' => true, 'open' => ['app' => 'store', 'url' => $s['url']],
                'preload' => '<div data-preload="detail">' . View::fetch('software/_content', $vars) . '</div>',
            ]));
        }
        return view('software/show', $vars + ['seo' => $seo]);
    }

    public function download(string $key, int $n): \think\Response
    {
        $url = (new SoftwareReadService())->download($key, $n);
        if (!$url) {
            throw new HttpException(404, '下载地址不存在');
        }
        return redirect($url, 302);
    }
}
