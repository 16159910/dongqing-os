<?php
namespace app\admin\service;

use app\common\model\Nav;
use app\common\service\CategoryService;
use app\common\service\RichTextService;
use think\db\BaseQuery;

class NavService extends ContentService
{
    protected function modelClass(): string
    {
        return Nav::class;
    }

    protected function titleField(): string
    {
        return 'name';
    }

    protected function fields(): array
    {
        return [
            'name'     => ['text', 60, true, '名称'],
            'slug'     => ['text', 80, false, '短网址'],
            'url'      => ['url', 500, false, '网址'],
            'type'     => ['enum:link,qrcode', 10, true, '类型'],
            'qrcode'   => ['image', 255, false, '二维码'],
            'icon'     => ['image', 255, false, '图标'],
            'category' => ['text', 20, false, '分类'],
            'summary'  => ['text', 300, false, '一句话介绍'],
            'content'  => ['text', 200000, false, '详细介绍'],
            'sort'     => ['int', 0, false, '排序'],
            'status'   => ['switch', 0, false, '状态'],
        ];
    }

    protected function buildListQuery(array $params): BaseQuery
    {
        $query = Nav::withoutField('content')->order('sort', 'asc')->order('id', 'asc');
        if (!empty($params['keyword'])) {
            $kw = '%' . trim((string) $params['keyword']) . '%';
            $query->where(fn($q) => $q->whereLike('name', $kw)->whereOr('url', 'like', $kw)->whereOr('category', 'like', $kw));
        }
        return $query;
    }

    public function save(array $input): array
    {
        $input['slug'] = $this->checkSlug((string) ($input['slug'] ?? ''), (int) ($input['id'] ?? 0));
        $url = trim((string) ($input['url'] ?? ''));
        if (($input['type'] ?? '') === 'qrcode') {
            // 二维码类（如微信小程序）：必须有二维码，网址可填可不填
            if (trim((string) ($input['qrcode'] ?? '')) === '') {
                throw new \RuntimeException('请上传二维码图片');
            }
            if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                throw new \RuntimeException('网址需以 http(s):// 开头');
            }
        } elseif (!preg_match('#^https?://#i', $url)) {
            throw new \RuntimeException('网址需以 http(s):// 开头');
        }
        // 富文本编辑器写的 HTML：按白名单过滤后再存
        if (RichTextService::isHtml((string) ($input['content'] ?? ''))) {
            $input['content'] = RichTextService::clean((string) $input['content']);
        }
        return parent::save($input);
    }

    /** 按分类管理里的顺序排 */
    public function all(array $params = []): array
    {
        return CategoryService::sortRows('nav', parent::all($params), 'category');
    }

    /** 编辑时读取：以前用 Markdown 写的介绍转成 HTML，好放进富文本编辑器 */
    public function find(int $id): array
    {
        $row = parent::find($id);
        if ($row) {
            $row['content'] = RichTextService::forEditor((string) ($row['content'] ?? ''));
        }
        return $row;
    }
}
