<?php
namespace app\admin\service;

use app\common\model\App;

class AppService extends ContentService
{
    public const MODES  = ['link' => '跳转链接', 'web' => '窗口打开网址', 'html' => '窗口显示 HTML'];
    public const PLACES = ['desktop' => '桌面', 'dock' => 'Dock', 'both' => '桌面 + Dock'];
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
            'sort'   => ['int', 0, false, '排序'],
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
        if ($mode === 'html' && trim((string) ($input['html'] ?? '')) === '') {
            throw new \RuntimeException('请填写 HTML 内容');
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
        return parent::save($input);
    }
}
