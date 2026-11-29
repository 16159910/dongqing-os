<?php
namespace app\common\service;

use app\common\model\App;
use app\common\model\Article;
use app\common\model\Doc;
use app\common\model\Link;
use app\common\model\Nav;
use app\common\model\Software;
use app\common\model\Video;

/**
 * 桌面布局：电脑桌面、电脑 Dock、手机主屏、手机 Dock 各放哪些图标、什么顺序。图标的位置和顺序只在这里管。
 * 配置 desk_layout = {"desk":[],"dock":[],"mhome":[],"mdock":[],"known":[]}，
 * key 形如 sys:term、app:3、link:2、video:5、article:7、soft:4、nav:9、doc:6；电脑 Dock 里的 sep 是分隔线。
 * 没保存过时沿用原来的摆法；保存过就按保存的来，之后新建的内容（不在 known 里）按默认规则补上。
 * 应用的「电脑显示位置」「手机上显示」、文章 / 文档的「显示在电脑桌面」都和这里双向同步。
 */
class DeskLayoutService
{
    public const TYPES = ['sys' => '系统应用', 'app' => '应用', 'link' => 'Dock 链接', 'video' => '视频', 'article' => '文章', 'doc' => '文档', 'soft' => '软件', 'nav' => '网址'];
    /** 四个区域：key => 名称 */
    public const ZONES = ['desk' => '电脑桌面', 'dock' => '电脑 Dock', 'mhome' => '手机主屏', 'mdock' => '手机 Dock'];

    /** 能放上去的全部内容：key => [type, name, icon(预设图标), image(图片)]，手机上叫法不同的多带 mname，应用多带 place、mobile */
    public function catalog(): array
    {
        $out = [];
        $custom = json_decode((string) SystemConfigService::get('sys_apps', ''), true) ?: [];   // 后台「系统应用」里改过的名称
        foreach (SysAppService::LIST as $id => [$icon, , $name, $mname]) {
            $out['sys:' . $id] = ['type' => 'sys', 'name' => ($custom[$icon]['name'] ?? '') ?: $name, 'mname' => ($custom[$icon]['m_name'] ?? '') ?: $mname, 'icon' => $icon, 'image' => ''];
        }
        foreach (App::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,m_name,icon,image,place,mobile')->select() as $r) {
            $out['app:' . $r->id] = ['type' => 'app', 'name' => $r->name, 'mname' => $r->m_name ?: $r->name, 'icon' => $r->icon, 'image' => $r->image, 'place' => $r->place, 'mobile' => $r->mobile];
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
        foreach (Doc::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,title')->select() as $r) {
            $out['doc:' . $r->id] = ['type' => 'doc', 'name' => $r->title, 'icon' => 'doc', 'image' => ''];
        }
        foreach (Software::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon')->select() as $r) {
            $out['soft:' . $r->id] = ['type' => 'soft', 'name' => $r->name, 'icon' => 'store', 'image' => $r->icon];
        }
        foreach (Nav::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,icon')->select() as $r) {
            $out['nav:' . $r->id] = ['type' => 'nav', 'name' => $r->name, 'icon' => 'safari', 'image' => $r->icon];
        }
        return $out;
    }

    /** 默认摆法：和以前写死在代码里的一样（电脑 Dock 多一个「视频」） */
    private function defaults(array $cat): array
    {
        $desk = $dock = $links = $mApps = [];
        foreach (array_keys(SysAppService::LIST) as $id) {
            $dock[] = 'sys:' . $id;
        }
        foreach ($cat as $k => $c) {
            if ($c['type'] === 'app') {
                if (in_array($c['place'], ['desktop', 'both'], true)) {
                    $desk[] = $k;
                }
                if (in_array($c['place'], ['dock', 'both'], true)) {
                    $dock[] = $k;
                }
                if ($c['mobile'] !== 'hide') {
                    $mApps[] = $k;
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
        return [
            'desk'  => $desk,
            'dock'  => $dock,
            'mhome' => array_merge($mApps, ['sys:notes', 'sys:store', 'sys:nav', 'sys:videos', 'sys:fx'], $links),
            'mdock' => ['sys:term', 'sys:doc', 'sys:fx', 'sys:team'],
        ];
    }

    /** 前台用：最终的四个列表（只留现在存在的内容） */
    public function resolve(?array $cat = null): array
    {
        $cat   = $cat ?? $this->catalog();
        $lists = $this->current($cat);
        $keep  = fn(array $list) => array_values(array_filter($list, fn($k) => $k === 'sep' || isset($cat[$k])));
        $out   = [];
        foreach (array_keys(self::ZONES) as $z) {
            $out[$z] = $keep($lists[$z]);
        }
        $out['dock'] = $this->tidySep($out['dock']);
        return $out;
    }

    /** 当前布局（含保存后新建内容的默认补位），不过滤已删除的内容 */
    private function current(array $cat): array
    {
        $def   = $this->defaults($cat);
        $saved = $this->saved();
        if (!$saved) {
            return $def;
        }
        $lists = [];
        foreach (array_keys(self::ZONES) as $z) {
            // 以前只存了电脑两项，手机两项没有就用默认摆法
            $lists[$z] = $saved[$z] ?? $def[$z];
        }
        $known = array_flip($saved['known']);
        // 保存布局之后才新建的内容按默认规则补上；视频、文章、文档、软件、网址默认不上桌面
        foreach ($cat as $k => $c) {
            if (isset($known[$k])) {
                continue;
            }
            foreach (array_keys(self::ZONES) as $z) {
                if (($z !== 'desk' || $c['type'] !== 'video') && in_array($k, $def[$z], true) && !in_array($k, $lists[$z], true)) {
                    $lists[$z][] = $k;
                }
            }
        }
        return $lists;
    }

    /** 后台「桌面布局」保存：清理后存下，并把应用的显示位置同步回应用表 */
    public function save(array $input): void
    {
        $cat   = $this->catalog();
        $lists = [];
        foreach (array_keys(self::ZONES) as $z) {
            $list = array_map('strval', (array) ($input[$z] ?? []));
            $list = array_values(array_filter($list, fn($k) => isset($cat[$k]) || ($z === 'dock' && $k === 'sep')));
            $seen = [];
            $list = array_values(array_filter($list, function ($k) use (&$seen) {
                if ($k === 'sep') {
                    return true;
                }
                $dup      = isset($seen[$k]);
                $seen[$k] = true;
                return !$dup;
            }));
            $lists[$z] = $z === 'dock' ? $this->tidySep($list) : $list;
        }
        if (count($lists['desk']) > 80 || count($lists['dock']) > 40 || count($lists['mhome']) > 80 || count($lists['mdock']) > 8) {
            throw new \RuntimeException('放得太多了：桌面、手机主屏最多 80 个，电脑 Dock 最多 40 个，手机 Dock 最多 8 个');
        }
        $this->write($lists, array_keys($cat));
        $this->syncApps($lists, $cat);
    }

    /** 恢复默认摆法：清掉保存的布局（应用表里的显示位置保持不变，默认摆法本来就按它来） */
    public function reset(): void
    {
        SystemConfigService::set('desk_layout', '');
    }

    /* ---------------- 和各内容的编辑页同步 ---------------- */

    /** 应用编辑页保存后：电脑位置 desktop / dock / both / none，手机是否显示 */
    public function placeApp(int $id, string $place, bool $mobileVisible): void
    {
        $key   = 'app:' . $id;
        $lists = $this->current($this->catalog());
        $this->toggle($lists['desk'], $key, in_array($place, ['desktop', 'both'], true));
        $this->toggle($lists['dock'], $key, in_array($place, ['dock', 'both'], true));
        if (!$mobileVisible) {
            $this->toggle($lists['mhome'], $key, false);
            $this->toggle($lists['mdock'], $key, false);
        } elseif (!in_array($key, $lists['mhome'], true) && !in_array($key, $lists['mdock'], true)) {
            $lists['mhome'][] = $key;
        }
        $this->writeKeeping($lists, $key);
    }

    /** 文章 / 文档编辑页的「显示在电脑桌面」 */
    public function setOnDesk(string $key, bool $on): void
    {
        $lists = $this->current($this->catalog());
        $this->toggle($lists['desk'], $key, $on);
        $this->writeKeeping($lists, $key);
    }

    /** 某个 key 是否在电脑桌面上（文章 / 文档编辑页显示开关状态用） */
    public function deskKeys(): array
    {
        return array_flip($this->current($this->catalog())['desk']);
    }

    /**
     * 布局保存后，把应用表里的电脑位置（place）改成和布局一致。
     * 手机上显不显示只看布局；应用表的 mobile 只记手机上的打开方式（same / open），隐藏时不改它，再显示时还是原来的打开方式
     */
    private function syncApps(array $lists, array $cat): void
    {
        foreach ($cat as $k => $c) {
            if ($c['type'] !== 'app') {
                continue;
            }
            $place = $this->placeOf($k, $lists);
            if ($place !== $c['place']) {
                App::where('id', (int) substr($k, 4))->update(['place' => $place]);
            }
        }
    }

    /** 电脑上的位置：desktop / dock / both / none */
    private function placeOf(string $key, array $lists): string
    {
        $inDesk = in_array($key, $lists['desk'], true);
        $inDock = in_array($key, $lists['dock'], true);
        return $inDesk && $inDock ? 'both' : ($inDesk ? 'desktop' : ($inDock ? 'dock' : 'none'));
    }

    /** 后台应用列表 / 编辑页显示用：每个应用在布局里的 [电脑位置, 手机是否显示] */
    public function appStates(): array
    {
        $lists = $this->current($this->catalog());
        $out   = [];
        foreach (array_unique(array_merge(...array_values($lists))) as $k) {
            if (str_starts_with($k, 'app:')) {
                $out[(int) substr($k, 4)] = [$this->placeOf($k, $lists), in_array($k, $lists['mhome'], true) || in_array($k, $lists['mdock'], true)];
            }
        }
        return $out;
    }

    private function toggle(array &$list, string $key, bool $on): void
    {
        $has = in_array($key, $list, true);
        if ($on && !$has) {
            $list[] = $key;
        } elseif (!$on && $has) {
            $list = array_values(array_filter($list, fn($k) => $k !== $key));
        }
    }

    /** 编辑页改动时写回：known 里带上这个 key（未发布的文章也记住，发布后直接按设置显示） */
    private function writeKeeping(array $lists, string $key): void
    {
        $known   = array_keys($this->catalog());
        $known[] = $key;
        $this->write($lists, array_values(array_unique($known)));
    }

    private function write(array $lists, array $known): void
    {
        $data = [];
        foreach (array_keys(self::ZONES) as $z) {
            $data[$z] = array_values($lists[$z]);
        }
        $data['known'] = $known;
        SystemConfigService::set('desk_layout', json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    /** 已保存的布局；没保存过返回 null */
    private function saved(): ?array
    {
        $v = json_decode((string) SystemConfigService::get('desk_layout', ''), true);
        if (!is_array($v) || !isset($v['desk'], $v['dock']) || !is_array($v['desk']) || !is_array($v['dock'])) {
            return null;
        }
        $out = ['desk' => $v['desk'], 'dock' => $v['dock'], 'known' => is_array($v['known'] ?? null) ? $v['known'] : []];
        foreach (['mhome', 'mdock'] as $z) {
            if (isset($v[$z]) && is_array($v[$z])) {
                $out[$z] = $v[$z];
            }
        }
        return $out;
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
