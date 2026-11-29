<?php
namespace app\home\service;

use app\admin\service\AppService;
use app\admin\service\ContactService;
use app\admin\service\DocService;
use app\admin\service\LinkService;
use app\admin\service\VideoService;
use app\admin\service\WorkService;
use app\common\service\CategoryService;
use app\common\service\DataVersionService;
use app\common\service\DeskLayoutService;
use app\common\service\SysAppService;
use app\common\service\SystemConfigService;
use think\facade\Cache;

/** 首页要的全部数据，一次性注入到 window.DQ_DATA */
class SiteService
{
    /**
     * 桌面数据包（/os-data 的内容）：按数据版本号在服务端缓存，内容没变就不再查库；
     * 后台保存内容会换版本号，旧缓存自然不再用到（缓存 1 小时后自动清掉）
     */
    public function payloadScript(): string
    {
        return 'window.DQ_DATA=' . json_encode($this->cachedPayload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';';
    }

    /** 数据包数组（首页模板、爬虫介绍页、/os-data 共用这一份缓存） */
    public function cachedPayload(): array
    {
        return Cache::remember('dq_payload_' . DataVersionService::get(), fn() => $this->payload(), 3600);
    }

    public function payload(): array
    {
        $cfg   = SystemConfigService::getAll();
        $lines = fn(string $k) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($cfg[$k] ?? '')))));
        $keep  = fn(array $rows, array $keys) => array_map(fn($r) => array_intersect_key($r, array_flip($keys)), $rows);

        return [
            'site' => [
                'name'      => (string) ($cfg['site_name'] ?? '冬青 OS'),
                'title'     => (string) (($cfg['site_title'] ?? '') ?: ($cfg['site_name'] ?? '')),
                'owner'     => (string) ($cfg['owner_name'] ?? ''),
                'avatar'    => (string) ($cfg['avatar'] ?? ''),
                'lockBtn'   => (string) ($cfg['lock_button'] ?? ''),
                'termUser'  => (string) (($cfg['term_user'] ?? '') ?: 'guest'),
                'headline'  => (string) ($cfg['works_headline'] ?? ''),
                'sysIcons'  => json_decode((string) ($cfg['sys_icons'] ?? ''), true) ?: new \stdClass(),
                'sysList'   => SysAppService::front(),
                'sysApps'   => json_decode((string) ($cfg['sys_apps'] ?? ''), true) ?: new \stdClass(),
                'ctxMode'   => (string) (($cfg['ctx_mode'] ?? '') ?: 'custom'),
                'ctxItems'  => json_decode((string) ($cfg['ctx_items'] ?? ''), true) ?: [],
                'noDevtools' => ($cfg['block_devtools'] ?? '0') === '1',
                'autoOpen'  => array_values(array_filter(explode(',', (string) ($cfg['auto_open'] ?? '')))),
            ],
            // 终端里保留前导空格，用来对齐
            'about'   => array_values(array_filter(preg_split('/\R/u', (string) ($cfg['term_about'] ?? '')), fn($l) => trim($l) !== '')),
            'stats'   => $lines('term_stats'),
            'apps'     => $keep((new AppService())->enabled(), ['id', 'name', 'icon', 'image', 'm_name', 'm_image', 'mode', 'place', 'mobile', 'url', 'html', 'width', 'height', 'page_w', 'page_h', 'crop_x', 'crop_y', 'win_min', 'win_max']),
            'articles' => array_map(fn($a) => ['id' => $a['id'], 'title' => $a['title'], 'date' => $a['date'], 'url' => $a['url']], (new ArticleReadService())->list(200)),
            'software' => array_map(fn($x) => array_intersect_key($x, array_flip(['id', 'name', 'icon', 'version', 'summary', 'url', 'plats'])), (new SoftwareReadService())->list()),
            'navs'     => array_map(fn($x) => array_intersect_key($x, array_flip(['id', 'name', 'icon', 'category', 'summary', 'page', 'go', 'host', 'type', 'qrcode'])), (new NavReadService())->list()),
            'videos'   => $keep((new VideoService())->enabled(), ['id', 'title', 'cover', 'url', 'embed', 'platform']),
            // 电脑版桌面、Dock 上放哪些（后台「桌面布局」）
            'layout'   => (new DeskLayoutService())->resolve(),
            'docs'     => CategoryService::sortRows('doc', array_merge($keep((new DocService())->enabled(), ['id', 'title', 'url', 'tag', 'source']), (new ArticleReadService())->docItems()), 'tag'),
            'works'    => CategoryService::sortRows('work', $keep((new WorkService())->enabled(), ['id', 'grp', 'title', 'cover', 'url', 'open_mode']), 'grp'),
            'contacts' => $keep((new ContactService())->enabled(), ['id', 'name', 'role', 'avatar', 'bio', 'location', 'phone', 'email']),
            'links'    => $keep((new LinkService())->enabled(), ['id', 'name', 'tip', 'icon', 'image', 'type', 'url', 'qrcode']),
        ];
    }

    /**
     * 壁纸：手机优先用手机壁纸，没设就沿用电脑的；都没上传就用内置壁纸（极光 / 旧报纸）。
     * 浅色壁纸配深色文字（theme-light）。返回 ['image' => 图片地址, 'theme' => body 的 class]
     */
    public function wallpaper(bool $mobile): array
    {
        $cfg = SystemConfigService::getAll();
        if ($mobile && ($cfg['wallpaper_m'] ?? '') !== '') {
            return ['image' => (string) $cfg['wallpaper_m'], 'theme' => ($cfg['wallpaper_m_light'] ?? '0') === '1' ? 'theme-light' : ''];
        }
        if (($cfg['wallpaper'] ?? '') !== '') {
            return ['image' => (string) $cfg['wallpaper'], 'theme' => ($cfg['wallpaper_light'] ?? '0') === '1' ? 'theme-light' : ''];
        }
        return ['image' => '', 'theme' => ($cfg['wallpaper_preset'] ?? '') === 'paper' ? 'wp-paper theme-light' : ''];
    }

    /**
     * 壁纸上、下边缘的颜色（#rrggbb）。手机 Safari 的状态栏和底部工具栏只能显示一种纯色，
     * 页面一出来就要给对（等 JS 取色就晚了，Safari 已经按旧颜色画上去），所以在服务端算好写进 HTML。
     * 只算本站上传的图片，按文件修改时间缓存；算不了就用内置壁纸的底色
     */
    public function wallTint(array $wall): array
    {
        $def = str_contains($wall['theme'], 'wp-paper') ? '#efe6cf' : '#0b1324';
        $src = $wall['image'] !== '' && str_starts_with($wall['image'], '/uploads/') ? public_path() . ltrim($wall['image'], '/') : '';
        if ($src === '' || !is_file($src) || str_contains($src, '..') || !function_exists('imagecreatefromstring')) {
            return ['top' => $def, 'bottom' => $def];
        }
        return Cache::remember('dq_wall_tint_' . md5($src . filemtime($src)), function () use ($src, $def) {
            $img = @imagecreatefromstring((string) file_get_contents($src));
            if (!$img) {
                return ['top' => $def, 'bottom' => $def];
            }
            // 缩成 8×32 的小图，取第一行和最后一行的平均色
            $small = imagecreatetruecolor(8, 32);
            imagecopyresampled($small, $img, 0, 0, 0, 0, 8, 32, imagesx($img), imagesy($img));
            $avg = function (int $y) use ($small) {
                $r = $g = $b = 0;
                for ($x = 0; $x < 8; $x++) {
                    $c = imagecolorat($small, $x, $y);
                    $r += ($c >> 16) & 255;
                    $g += ($c >> 8) & 255;
                    $b += $c & 255;
                }
                return sprintf('#%02x%02x%02x', intdiv($r, 8), intdiv($g, 8), intdiv($b, 8));
            };
            return ['top' => $avg(0), 'bottom' => $avg(31)];
        }, 86400 * 30);
    }

    /** 窗口主题：内置主题给 body 加 class；自定义主题把 5 个颜色写成 CSS 变量 */
    public function winTheme(): array
    {
        $theme = (string) SystemConfigService::get('win_theme', 'white');
        if ($theme !== 'custom') {
            return ['class' => $theme === 'white' ? '' : 'wt-' . $theme, 'style' => ''];
        }
        $c     = json_decode((string) SystemConfigService::get('win_colors', ''), true) ?: [];
        $style = '';
        foreach (['bar', 'side', 'bg', 'ink', 'accent'] as $k) {
            if (preg_match('/^#[0-9a-f]{6}$/i', (string) ($c[$k] ?? ''))) {
                $style .= '--wt-' . $k . ':' . $c[$k] . ';';
            }
        }
        return ['class' => '', 'style' => $style];
    }

    /** 独立阅读页（文章 / 软件 / 导航）共用的变量 */
    public function readerVars(): array
    {
        $cfg   = SystemConfigService::getAll();
        $owner = (string) (($cfg['owner_name'] ?? '') ?: '冬青');
        return [
            'siteName' => (string) ($cfg['site_name'] ?? ''),
            'owner'    => $owner,
            'initial'  => mb_substr($owner, 0, 1),
            'avatar'   => (string) ($cfg['avatar'] ?? ''),
            'role'     => (string) ($cfg['owner_role'] ?? ''),
            'bio'      => (string) ($cfg['owner_bio'] ?? ''),
            'icp'      => (string) ($cfg['icp'] ?? ''),
            'ctxMode'  => (string) (($cfg['ctx_mode'] ?? '') ?: 'custom'),
            'noDev'    => ($cfg['block_devtools'] ?? '0') === '1' ? '1' : '0',
            'isBot'    => $this->currentIsBot() ? '1' : '0',
            'homeText' => $this->currentIsMobile() ? '回到主屏' : '进入桌面',
            // 阅读页也跟后台「窗口主题」一致
            'wtClass'  => 'wt-' . (string) (($cfg['win_theme'] ?? '') ?: 'white'),
            'wtStyle'  => $this->winTheme()['style'],
        ];
    }

    /**
     * 是不是搜索引擎 / AI / 分享预览的爬虫。爬虫看不到桌面和窗口，直接给它独立页面，正文完整可见。
     * （这种做法叫「动态渲染」，给爬虫和访客的内容是同一份，不算作弊）
     */
    public function currentIsBot(): bool
    {
        return (bool) preg_match(
            '/Baiduspider|Googlebot|Google-InspectionTool|bingbot|Sogou|360Spider|HaosouSpider|Bytespider|YisouSpider|Yahoo! Slurp|YandexBot|DuckDuckBot|Applebot|PetalBot|facebookexternalhit|Twitterbot|LinkedInBot|Slackbot|TelegramBot|Discordbot'
            // AI 搜索 / 大模型的爬虫：让它们拿到干净的正文，回答时才容易引用到这里
            . '|GPTBot|ChatGPT-User|OAI-SearchBot|ClaudeBot|Claude-User|Claude-SearchBot|anthropic-ai|PerplexityBot|Perplexity-User|CCBot|Amazonbot|meta-externalagent|cohere-ai|YouBot|DuckAssistBot|MistralAI-User/i',
            (string) request()->header('user-agent')
        );
    }

    /** 爬虫看的首页内容：介绍、文章、软件、网址、作品、视频、各平台主页 */
    public function botHome(): array
    {
        $d = $this->cachedPayload();
        return [
            'seo'      => SeoService::build(['path' => '/']),
            'articles' => (new ArticleReadService())->list(50),
            'software' => (new SoftwareReadService())->list(),
            'navs'     => (new NavReadService())->list(),
            'works'    => $d['works'],
            'videos'   => $d['videos'],
            'links'    => array_values(array_filter($d['links'], fn($l) => $l['type'] === 'link' && $l['url'] !== '')),
        ];
    }

    /** 用桌面版（电脑访客）；手机访客和爬虫都用独立页面 */
    public function useDesktop(): bool
    {
        return !$this->currentIsMobile() && !$this->currentIsBot();
    }

    /** 当前访问用手机版还是电脑版（本地调试可用 ?preview=ios 在电脑上看手机版，线上关掉调试后无效） */
    public function currentIsMobile(): bool
    {
        if (env('APP_DEBUG') && input('get.preview') === 'ios') {
            return true;
        }
        // 前台脚本按屏幕宽度算好后写进 Cookie（dq_view=ios|mac），有就以它为准；第一次访问没有，就按设备判断
        $view = (string) request()->cookie('dq_view', '');
        if ($view === 'ios' || $view === 'mac') {
            return $view === 'ios';
        }
        return $this->isMobile((string) request()->header('user-agent'));
    }

    /**
     * 桌面 / 主屏模板要的全部变量。$extra 可覆盖：seo、lockOff（跳过锁屏）、initial（服务端预先写好的窗口内容）
     */
    public function pageVars(bool $mobile, array $extra = []): array
    {
        $cfg   = SystemConfigService::getAll();
        $data  = $this->cachedPayload();
        $wall  = $this->wallpaper($mobile);
        $tint  = $this->wallTint($wall);
        $owner = $data['site']['owner'] ?: '冬青';

        $lockOn = !empty($extra['lockOff']) ? false
            : ($mobile ? ($cfg['lock_enable_mobile'] ?? '0') === '1' : ($cfg['lock_enable'] ?? '1') !== '0');
        return [
            'data'    => $data,
            // 桌面数据包单独放在 /os-data（带版本号，可长期缓存），页面源码里不再塞一大段 JSON
            'dataVer' => DataVersionService::get(),
            // 进来就打开的窗口（如某篇文章），只有这类页面才有，内容很短
            'pageJson' => !empty($extra['open']) ? json_encode(['open' => $extra['open']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) : '',
            'owner'   => $owner,
            'initial' => mb_substr($owner, 0, 1),
            'profile' => ['role' => (string) ($cfg['owner_role'] ?? ''), 'bio' => (string) ($cfg['owner_bio'] ?? '')],
            'lock'    => [
                'enable'    => $lockOn,
                'wallpaper' => (string) ($mobile ? (($cfg['lock_wallpaper_m'] ?? '') ?: ($cfg['lock_wallpaper'] ?? '')) : ($cfg['lock_wallpaper'] ?? '')),
                'mask'      => max(0, min(80, (int) ($cfg['lock_mask'] ?? 30))) / 100,
                'clock'     => (string) (($cfg['lock_clock'] ?? '') ?: 'bold'),
                'sign'      => (string) ($cfg['lock_sign'] ?? ''),
            ],
            'seo'       => $extra['seo'] ?? SeoService::build(['path' => '/']),
            'preload'   => (string) ($extra['preload'] ?? ''),   // 服务端写好的窗口内容（搜索引擎可读）
            'icp'       => (string) ($cfg['icp'] ?? ''),
            'wallpaper' => $wall['image'],
            'theme'     => $wall['theme'] . ' ' . $this->winTheme()['class'],
            'tint'      => $tint,
            'bodyStyle' => trim(($mobile ? 'background-color:' . $tint['top'] . ';' : '') . ($wall['image'] !== '' ? "background-image:url('" . $wall['image'] . "');" : '') . $this->winTheme()['style']),
            'avatar'    => (string) ($cfg['avatar'] ?? ''),
        ];
    }

    /** 只按设备判断：手机用 iOS 版，电脑用 macOS 版 */
    public function isMobile(string $ua): bool
    {
        return (bool) preg_match('/iPhone|iPod|Android.*Mobile|HarmonyOS.*Mobile|Windows Phone/i', $ua);
    }
}
