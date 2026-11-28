<?php
namespace app\admin\service;

use app\common\model\Article;
use think\db\BaseQuery;

class ArticleService extends ContentService
{
    protected function modelClass(): string
    {
        return Article::class;
    }

    protected function fields(): array
    {
        return [
            'title'        => ['text', 150, true, '标题'],
            'slug'         => ['text', 80, false, '短网址'],
            'summary'      => ['text', 300, false, '摘要'],
            'cover'        => ['image', 255, false, '封面'],
            'content'      => ['text', 200000, true, '正文'],
            'status'       => ['switch', 0, false, '状态'],
            'to_doc'       => ['switch', 0, false, '同步到访达'],
            'doc_tag'      => ['text', 20, false, '访达标签'],
            'publish_time' => ['text', 19, false, '发布时间'],
        ];
    }

    /** 访达里已有的标签（文档的 + 文章同步过去的），写文章时可以点选 */
    public function docTags(): array
    {
        $tags = array_merge(\app\common\model\Doc::order('sort', 'asc')->column('tag'), Article::where('to_doc', 1)->column('doc_tag'));
        return array_values(array_unique(array_filter($tags)));
    }

    /** 新发布的在前 */
    protected function buildListQuery(array $params): BaseQuery
    {
        $query = Article::withoutField('content')->order('publish_time', 'desc')->order('id', 'desc');
        if (!empty($params['keyword'])) {
            $query->whereLike('title', '%' . trim((string) $params['keyword']) . '%');
        }
        return $query;
    }

    public function save(array $input): array
    {
        $input['slug'] = $this->checkSlug((string) ($input['slug'] ?? ''), (int) ($input['id'] ?? 0));
        $time = trim((string) ($input['publish_time'] ?? ''));
        if ($time === '') {
            $input['publish_time'] = date('Y-m-d H:i:s');
        } elseif (!strtotime($time)) {
            throw new \RuntimeException('发布时间格式不对，如 2026-11-25 18:00');
        } else {
            $input['publish_time'] = date('Y-m-d H:i:s', strtotime($time));
        }
        return parent::save($input);
    }
}
