<?php
namespace app\admin\service;

use app\common\model\Link;
use app\common\service\SysAppService;
use app\common\service\SystemConfigService;

/** 后台「网站配置」：只允许改白名单里的键 */
class SiteConfigService
{
    public const KEYS = [
        'site_name', 'owner_name', 'owner_role', 'owner_bio', 'site_title', 'site_desc', 'site_url', 'share_image', 'seo_keywords', 'avatar', 'wallpaper', 'wallpaper_preset', 'wallpaper_light', 'wallpaper_m', 'wallpaper_m_light', 'lock_wallpaper_m',
        'lock_enable', 'lock_enable_mobile', 'lock_wallpaper', 'lock_mask', 'lock_clock', 'lock_sign', 'lock_button',
        'term_user', 'term_about', 'term_stats', 'works_headline', 'icp', 'auto_open', 'ctx_mode', 'ctx_items', 'block_devtools', 'win_theme', 'win_colors', 'sys_icons', 'sys_apps',
    ];


    /** 设置拆成的几个页面：key => [标题, 图标]，侧栏和页面标题共用 */
    public const SECTIONS = [
        'basic'   => ['基本信息', 'fa-solid fa-circle-info'],
        'look'    => ['外观与壁纸', 'fa-solid fa-image'],
        'apps'    => ['系统应用', 'fa-solid fa-icons'],
        'lock'    => ['锁屏与启动', 'fa-solid fa-lock'],
        'seo'     => ['SEO 与分享', 'fa-solid fa-share-nodes'],
        'protect' => ['右键与防护', 'fa-solid fa-shield-halved'],
    ];


    /** 进入桌面后可以自动打开的窗口：系统窗口 + 窗口类应用 + 二维码 */
    public function openOptions(): array
    {
        $opts = array_map(fn($x) => $x[2], SysAppService::LIST);
        $opts += (new AppService())->windowOptions();
        foreach (Link::where('type', 'qrcode')->order('sort', 'asc')->column('name', 'id') as $id => $name) {
            $opts['qr' . $id] = $name . ' · 二维码';
        }
        return $opts;
    }

    public function get(): array
    {
        $all = SystemConfigService::getAll();
        return array_map(fn($k) => (string) ($all[$k] ?? ''), array_combine(self::KEYS, self::KEYS));
    }

    public function save(array $input): void
    {
        $data = array_map(fn($v) => trim((string) $v), array_intersect_key($input, array_flip(self::KEYS)));
        foreach (['avatar', 'wallpaper', 'lock_wallpaper', 'wallpaper_m', 'lock_wallpaper_m', 'share_image'] as $k) {
            if (($data[$k] ?? '') !== '' && !preg_match('#^(/uploads/|https?://)#i', $data[$k])) {
                throw new \RuntimeException('图片地址不正确');
            }
        }
        if (isset($data['sys_icons'])) {
            $icons = json_decode($data['sys_icons'], true);
            $out   = [];
            foreach (SysAppService::labels() as $k => $name) {
                $url = trim((string) ($icons[$k] ?? ''));
                if ($url !== '' && !preg_match('#^(/uploads/|https?://)#i', $url)) {
                    throw new \RuntimeException("「{$name}」的图标地址不正确");
                }
                if ($url !== '') {
                    $out[$k] = $url;
                }
            }
            $data['sys_icons'] = json_encode($out, JSON_UNESCAPED_SLASHES);
        }
        // 系统应用：电脑名称、手机名称、手机图标（电脑图标在 sys_icons 里）
        if (isset($data['sys_apps'])) {
            $apps = json_decode($data['sys_apps'], true);
            $out  = [];
            foreach (SysAppService::labels() as $k => $label) {
                $row = [];
                foreach (['name', 'm_name'] as $f) {
                    $v = mb_substr(trim((string) ($apps[$k][$f] ?? '')), 0, 12);
                    if ($v !== '') {
                        $row[$f] = $v;
                    }
                }
                $icon = trim((string) ($apps[$k]['m_icon'] ?? ''));
                if ($icon !== '' && !preg_match('#^(/uploads/|https?://)#i', $icon)) {
                    throw new \RuntimeException("「{$label}」的手机图标地址不正确");
                }
                if ($icon !== '') {
                    $row['m_icon'] = $icon;
                }
                if ($row) {
                    $out[$k] = $row;
                }
            }
            $data['sys_apps'] = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if (isset($data['win_theme'])) {
            $data['win_theme'] = in_array($data['win_theme'], ['white', 'gray', 'green', 'paper', 'dark', 'custom'], true) ? $data['win_theme'] : 'white';
        }
        if (isset($data['win_colors'])) {
            $c = json_decode($data['win_colors'], true);
            $out = [];
            foreach (['bar', 'side', 'bg', 'ink', 'accent'] as $k) {
                if (!preg_match('/^#[0-9a-f]{6}$/i', (string) ($c[$k] ?? ''))) {
                    throw new \RuntimeException('自定义颜色格式不对，应是 #RRGGBB');
                }
                $out[$k] = strtolower($c[$k]);
            }
            $data['win_colors'] = json_encode($out);
        }
        $data['wallpaper_preset']   = in_array($data['wallpaper_preset'] ?? '', ['aurora', 'paper'], true) ? $data['wallpaper_preset'] : 'aurora';
        $data['wallpaper_light']    = empty($data['wallpaper_light']) ? '0' : '1';
        $data['wallpaper_m_light']  = empty($data['wallpaper_m_light']) ? '0' : '1';
        $data['lock_enable']        = empty($data['lock_enable']) ? '0' : '1';
        $data['lock_enable_mobile'] = empty($data['lock_enable_mobile']) ? '0' : '1';
        $data['lock_mask']   = (string) max(0, min(80, (int) ($data['lock_mask'] ?? 30)));
        $data['lock_clock']  = in_array($data['lock_clock'] ?? '', ['bold', 'thin', 'mono'], true) ? $data['lock_clock'] : 'bold';
        if (mb_strlen($data['owner_bio'] ?? '') > 300 || mb_strlen($data['lock_sign'] ?? '') > 60) {
            throw new \RuntimeException('简介最多 300 字，锁屏签名最多 60 字');
        }
        if (isset($data['site_url'])) {
            $data['site_url'] = rtrim($data['site_url'], '/');
            if ($data['site_url'] !== '' && !preg_match('#^https?://[^/\s]+$#i', $data['site_url'])) {
                throw new \RuntimeException('网站域名填写如 https://www.example.com，不要带路径');
            }
        }
        if (($data['site_name'] ?? '') === '') {
            throw new \RuntimeException('请填写站点名称');
        }
        if (($data['term_user'] ?? '') !== '' && !preg_match('/^[a-z0-9_-]{1,20}$/i', $data['term_user'])) {
            throw new \RuntimeException('终端用户名只能用英文、数字、下划线，最多 20 位');
        }
        // 自动打开：逗号分隔的窗口 key，只保留存在的
        if (isset($data['auto_open'])) {
            $valid = array_keys($this->openOptions());
            $data['auto_open'] = implode(',', array_values(array_intersect(array_unique(explode(',', $data['auto_open'])), $valid)));
        }
        if (isset($data['ctx_mode'])) {
            $data['ctx_mode'] = in_array($data['ctx_mode'], ['custom', 'off', 'native'], true) ? $data['ctx_mode'] : 'custom';
        }
        if (isset($data['ctx_items'])) {
            $data['ctx_items'] = $this->cleanMenu($data['ctx_items']);
        }
        $data['block_devtools'] = empty($data['block_devtools']) ? '0' : '1';
        SystemConfigService::batchSet($data);
    }

    /**
     * 右键菜单项（JSON）：每项 {name, type, target, url}
     *   open 打开窗口（target 是窗口 key）/ link 打开链接 / reload 刷新 / fullscreen 全屏 / sep 分隔线
     */
    private function cleanMenu(string $json): string
    {
        $items = json_decode($json, true);
        if (!is_array($items)) {
            throw new \RuntimeException('右键菜单格式不正确');
        }
        $windows = $this->openOptions();
        $out     = [];
        foreach (array_slice($items, 0, 20) as $it) {
            $type = (string) ($it['type'] ?? '');
            $name = mb_substr(trim((string) ($it['name'] ?? '')), 0, 20);
            if ($type === 'sep') {
                $out[] = ['type' => 'sep'];
                continue;
            }
            if (!in_array($type, ['open', 'link', 'reload', 'fullscreen'], true) || $name === '') {
                throw new \RuntimeException('右键菜单每一项都要填名称');
            }
            $item = ['name' => $name, 'type' => $type];
            if ($type === 'open') {
                $item['target'] = (string) ($it['target'] ?? '');
                if (!isset($windows[$item['target']])) {
                    throw new \RuntimeException("右键菜单「{$name}」请选择要打开的窗口");
                }
            }
            if ($type === 'link') {
                $item['url'] = trim((string) ($it['url'] ?? ''));
                if (!preg_match('#^(https?://|/)#i', $item['url'])) {
                    throw new \RuntimeException("右键菜单「{$name}」的链接需以 http(s):// 或 / 开头");
                }
            }
            $out[] = $item;
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
