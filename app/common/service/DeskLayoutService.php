<?php
namespace app\common\service;

use app\common\model\App;
use app\common\model\Article;
use app\common\model\Link;
use app\common\model\Nav;
use app\common\model\Software;
use app\common\model\Video;

/**
 * 电脑版桌面布局：桌面图标、Dock 各放哪些、按什么顺序。
 * 配置 desk_layout = {"desk":[key...],"dock":[key...],"known":[key...]}，
 * key 形如 sys:term、app:3、link:2、video:5、article:7、soft:4、nav:9；Dock 里的 sep 是分隔线。
 * 没保存过布局时沿用原来的摆法；保存过就按保存的来，之后新建的内容（不在 known 里）按默认规则补上。
 */
class DeskLayoutService
{
    public const TYPES = ['sys' => '系统应用', 'app' => '应用', 'link' => 'Dock 链接', 'video' => '视频', 'article' => '文章', 'soft' => '软件', 'nav' => '网址'];

    /** 能放到桌面 / Dock 的全部内容：key => [type, name, icon(预设图标), image(图片)] */
    public function catalog(): array
    {
        $out = [];
        foreach (SysAppService::LIST as $id => [$icon, , $name]) {
            $out['sys:' . $id] = ['type' => 'sys', 'name' => $name, 'icon' => $icon, 'image' => ''];
        }
        foreach (App::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon,image,place')->select() as $r) {
            $out['app:' . $r->id] = ['type' => 'app', 'name' => $r->name, 'icon' => $r->icon, 'image' => $r->image, 'place' => $r->place];
        }
        foreach (Link::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon,image')->select() as $r) {
            $out['link:' . $r->id] = ['type' => 'link', 'name' => $r->name, 'icon' => $r->icon, 'image' => $r->image];
        }
        foreach (Video::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,title,cover')->select() as $r) {
            $out['video:' . $r->id] = ['type' => 'video', 'name' => $r->title, 'icon' => 'videos', 'image' => $r->cover];
        }
        $articles = Article::where('status', 1)->where('publish_time', '<=', date('Y-m-d H:i:s'))->order('publish_time', 'desc')->field('id,title')->select();
        foreach ($articles as $r) {
            $out['article:' . $r->id] = ['type' => 'article', 'name' => $r->title, 'icon' => 'notes', 'image' => ''];
        }
        foreach (Software::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon')->select() as $r) {
            $out['soft:' . $r->id] = ['type' => 'soft', 'name' => $r->name, 'icon' => 'store', 'image' => $r->icon];
        }
        foreach (Nav::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon')->select() as $r) {
            $out['nav:' . $r->id] = ['type' => 'nav', 'name' => $r->name, 'icon' => 'safari', 'image' => $r->icon];
        }
        return $out;
    }

    /** 默认摆法：和加这个功能之前一样（Dock 多一个「视频」） */
    private function defaults(array $cat): array
    {
        $desk = $dock = $links = [];
        foreach (array_keys(SysAppService::LIST) as $id) {
            $dock[] = 'sys:' . $id;
        }
        foreach ($cat as $k => $c) {
            if ($c['type'] === 'app') {
                if ($c['place'] !== 'dock') {
                    $desk[] = $k;
                }
                if (in_array($c['place'], ['dock', 'both'], true)) {
                    $dock[] = $k;
                }
            } elseif ($c['type'] === 'video') {
                $desk[] = $k;
            } elseif ($c['type'] === 'link') {
                $links[] = $k;
            }
        }
        if ($links) {
            $dock = array_merge($dock, ['sep'], $links);
        }
        return ['desk' => $desk, 'dock' => $dock];
    }

    /** 前台用：最终的桌面、Dock 列表 */
    public function resolve(?array $cat = null): array
    {
        $cat   = $cat ?? $this->catalog();
        $def   = $this->defaults($cat);
        $saved = $this->saved();
        if (!$saved) {
            return $def;
        }
        $keep  = fn(array $list) => array_values(array_filter($list, fn($k) => $k === 'sep' || isset($cat[$k])));
        $desk  = $keep($saved['desk']);
        $dock  = $keep($saved['dock']);
        $known = array_flip($saved['known']);
        // 保存布局之后才新建的内容按默认规则补上；视频、文章、软件、网址默认不上桌面
        foreach ($cat as $k => $c) {
            if (isset($known[$k])) {
                continue;
            }
            if ($c['type'] !== 'video' && in_array($k, $def['desk'], true)) {
                $desk[] = $k;
            }
            if (in_array($k, $def['dock'], true)) {
                $dock[] = $k;
            }
        }
        return ['desk' => $desk, 'dock' => $this->tidySep($dock)];
    }

    /** 后台保存：只留存在的内容，桌面不重复，Dock 分隔线去掉首尾和连续的 */
    public function save(array $desk, array $dock): void
    {
        $cat   = $this->catalog();
        $clean = fn(array $list) => array_values(array_unique(array_filter(array_map('strval', $list), fn($k) => isset($cat[$k]))));
        $desk  = $clean($desk);
        $dock  = $this->tidySep(array_values(array_filter(array_map('strval', $dock), fn($k) => $k === 'sep' || isset($cat[$k]))));
        $seen  = [];
        $dock  = array_values(array_filter($dock, function ($k) use (&$seen) {
            if ($k === 'sep') {
                return true;
            }
            $dup      = isset($seen[$k]);
            $seen[$k] = true;
            return !$dup;
        }));
        if (count($desk) > 80 || count($dock) > 40) {
            throw new \RuntimeException('放得太多了：桌面最多 80 个，Dock 最多 40 个');
        }
        SystemConfigService::set('desk_layout', json_encode(['desk' => $desk, 'dock' => $dock, 'known' => array_keys($cat)], JSON_UNESCAPED_SLASHES));
    }

    /** 恢复默认摆法：清掉保存的布局 */
    public function reset(): void
    {
        SystemConfigService::set('desk_layout', '');
    }

    /** 已保存的布局；没保存过返回 null */
    private function saved(): ?array
    {
        $v = json_decode((string) SystemConfigService::get('desk_layout', ''), true);
        if (!is_array($v) || !isset($v['desk'], $v['dock']) || !is_array($v['desk']) || !is_array($v['dock'])) {
            return null;
        }
        return ['desk' => $v['desk'], 'dock' => $v['dock'], 'known' => is_array($v['known'] ?? null) ? $v['known'] : []];
    }

    private function tidySep(array $dock): array
    {
        $out = [];
        foreach ($dock as $k) {
            if ($k === 'sep' && (!$out || end($out) === 'sep')) {
                continue;
            }
            $out[] = $k;
        }
        while ($out && end($out) === 'sep') {
            array_pop($out);
        }
        return $out;
    }
}
