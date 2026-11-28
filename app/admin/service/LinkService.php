<?php
namespace app\admin\service;

use app\common\model\Link;

class LinkService extends ContentService
{
    protected function modelClass(): string
    {
        return Link::class;
    }

    protected function titleField(): string
    {
        return 'name';
    }

    protected function fields(): array
    {
        return [
            'name'   => ['text', 20, true, '名称'],
            'tip'    => ['text', 40, false, '悬停提示'],
            'icon'   => ['enum:' . implode(',', array_keys(self::ICONS)), 20, true, '图标'],
            'image'  => ['image', 255, false, '自定义图标'],
            'type'   => ['enum:link,qrcode', 10, true, '类型'],
            'url'    => ['url', 500, false, '链接'],
            'qrcode' => ['image', 255, false, '二维码'],
            'sort'   => ['int', 0, false, '排序'],
            'status' => ['switch', 0, false, '状态'],
        ];
    }

    public function save(array $input): array
    {
        $type = $input['type'] ?? '';
        if ($type === 'link' && trim((string) ($input['url'] ?? '')) === '') {
            throw new \RuntimeException('跳转类型请填写链接');
        }
        if ($type === 'qrcode' && trim((string) ($input['qrcode'] ?? '')) === '') {
            throw new \RuntimeException('二维码类型请上传二维码');
        }
        return parent::save($input);
    }
}
