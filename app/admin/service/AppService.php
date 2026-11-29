<?php
namespace app\admin\service;

use app\common\model\App;
use app\common\service\DeskLayoutService;

class AppService extends ContentService
{
    public const MODES  = ['link' => '跳转链接', 'web' => '窗口打开网址', 'html' => '窗口显示 HTML'];
    public const PLACES = ['desktop' => '桌面', 'dock' => 'Dock', 'both' => '桌面 + Dock', 'none' => '不显示'];
    public const MOBILE = ['same' => '和电脑一样', 'open' => '直接打开网址', 'hide' => '手机不显示'];

    protected function modelClass(): string
    {
        return App::class;
    }

    protected function titleField(): string
    {
        return 'name';
    }

    protected function fields(): array
    {
        return [
            'name'   => ['text', 20, true, '名称'],
            'icon'   => ['enum:' . implode(',', array_keys(self::ICONS)), 20, true, '图标'],
            'image'  => ['image', 255, false, '自定义图标'],
            'm_name'  => ['text', 20, false, '手机名称'],
            'm_image' => ['image', 255, false, '手机图标'],
            'mode'   => ['enum:' . implode(',', array_keys(self::MODES)), 10, true, '打开方式'],
            'place'  => ['enum:' . implode(',', array_keys(self::PLACES)), 10, true, '显示位置'],
            'mobile' => ['enum:' . implode(',', array_keys(self::MOBILE)), 10, true, '手机上'],
            'url'    => ['url', 500, false, '网址'],
            'html'   => ['text', 200000, false, 'HTML 内容'],
            'width'  => ['int', 0, false, '窗口宽度'],
            'height' => ['int', 0, false, '窗口高度'],
            'page_w' => ['int', 0, false, '网页渲染宽度'],
            'page_h' => ['int', 0, false, '网页渲染高度'],
            'crop_x' => ['int', 0, false, '裁剪起点 X'],
            'crop_y' => ['int', 0, false, '裁剪起点 Y'],
            'win_min' => ['switch', 0, false, '可最小化'],
            'win_max' => ['switch', 0, false, '可最大化'],
            'status' => ['switch', 0, false, '状态'],
        ];
    }

    /** 能在窗口里打开的应用（给「进入后自动打开」用），[窗口 key => 名称] */
    public function windowOptions(): array
    {
        $rows = App::where('mode', '<>', 'link')->order('sort', 'asc')->order('id', 'asc')->column('name', 'id');
        $out  = [];
        foreach ($rows as $id => $name) {
            $out['app' . $id] = $name;
        }
        return $out;
    }

    /** 是不是上传的 HTML 文件包首页地址（UploadService::htmlBundle 生成的） */
    public static function isBundle(string $url): bool
    {
        return (bool) preg_match('#^/uploads/apps/\d{8}/[0-9a-f]{16}/[^/]+\.html?$#u', trim($url));
    }

    public function save(array $input): array
    {
        $mode = $input['mode'] ?? '';
        if (in_array($mode, ['link', 'web'], true) && !preg_match('#^https?://#i', trim((string) ($input['url'] ?? '')))) {
            throw new \RuntimeException('请填写以 http(s):// 开头的网址');
        }
        // 「直接打开网址」只对有网址的应用有意义
        if (($input['mobile'] ?? '') === 'open' && $mode === 'html') {
            $input['mobile'] = 'same';
        }
        // 「窗口显示 HTML」两种来源：上传的文件（网址存首页地址）或直接写的 HTML（网址清空）
        if ($mode === 'html') {
            if (self::isBundle((string) ($input['url'] ?? ''))) {
                $input['url'] = trim((string) $input['url']);
            } else {
                $input['url'] = '';
                if (trim((string) ($input['html'] ?? '')) === '') {
                    throw new \RuntimeException('请填写 HTML 内容，或上传 HTML 文件');
                }
            }
        }
        foreach (['width' => [200, 1600], 'height' => [120, 1200]] as $k => [$min, $max]) {
            $v = (int) ($input[$k] ?? 0);
            $input[$k] = $v ? max($min, min($max, $v)) : 0;   // 0 表示用默认大小
        }
        // 只显示网页的一部分：只对「窗口打开网址」有效，取景框就是窗口内容的宽高
        $pageW = (int) ($input['page_w'] ?? 0);
        if ($mode !== 'web' || $pageW <= 0) {
            $input['page_w'] = $input['page_h'] = $input['crop_x'] = $input['crop_y'] = 0;
        } else {
            $pageH = (int) ($input['page_h'] ?? 0);
            $x     = max(0, (int) ($input['crop_x'] ?? 0));
            $y     = max(0, (int) ($input['crop_y'] ?? 0));
            if (!$input['width'] || !$input['height']) {
                throw new \RuntimeException('裁剪显示时请填写窗口宽度和高度（即要显示的区域大小）');
            }
            if ($pageW > 3000 || $pageH <= 0 || $pageH > 3000 || $x + $input['width'] > $pageW || $y + $input['height'] > $pageH) {
                throw new \RuntimeException('裁剪区域超出了网页渲染大小，请检查数字');
            }
            [$input['crop_x'], $input['crop_y']] = [$x, $y];
        }
        // 「手机不显示」记在桌面布局里，应用表只存打开方式：选了不显示就保留原来的打开方式
        $mobileVisible = ($input['mobile'] ?? '') !== 'hide';
        if (!$mobileVisible) {
            $old = (int) ($input['id'] ?? 0) ? (string) App::where('id', (int) $input['id'])->value('mobile') : '';
            $input['mobile'] = in_array($old, ['same', 'open'], true) ? $old : 'same';
        }
        $saved = parent::save($input);
        // 显示位置同步到「桌面布局」（图标的位置和顺序以布局为准）
        (new DeskLayoutService())->placeApp((int) $saved[0]['id'], (string) $input['place'], $mobileVisible);
        return $saved;
    }

    /** 后台列表、编辑页：电脑位置和手机是否显示都以桌面布局为准 */
    public function all(array $params = []): array
    {
        $states = (new DeskLayoutService())->appStates();
        return array_map(function ($row) use ($states) {
            [$place, $mobileVisible] = $states[(int) $row['id']] ?? ['none', false];
            $row['place'] = $place;
            if (!$mobileVisible) {
                $row['mobile'] = 'hide';
            } elseif ($row['mobile'] === 'hide') {
                $row['mobile'] = 'same';   // 以前存的「不显示」，现在布局里显示了
            }
            return $row;
        }, parent::all($params));
    }
}
