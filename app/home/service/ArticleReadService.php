<?php
namespace app\home\service;

use app\common\model\Article;
use app\common\service\MarkdownService;

/** 前台读文章：只读已发布（启用且发布时间已到）的 */
class ArticleReadService
{
    private function published()
    {
        return Article::where('status', 1)->where('publish_time', '<=', date('Y-m-d H:i:s'));
    }

    /** 文章网址：有短网址用短网址，否则用 ID */
    public static function url(array $a): string
    {
        return '/article/' . ($a['slug'] !== '' ? $a['slug'] : $a['id']);
    }

    /** 列表（不取正文），带网址和摘要 */
    public function list(int $limit = 0): array
    {
        $query = $this->published()->withoutField('content')->order('publish_time', 'desc')->order('id', 'desc');
        if ($limit) {
            $query->limit($limit);
        }
        return array_map(fn($a) => $a + ['url' => self::url($a), 'date' => substr((string) $a['publish_time'], 0, 10)], $query->select()->toArray());
    }

    /** 后台勾了「同步到访达」的文章，按访达文档的格式给出（article=1 表示点开用文章窗口） */
    public function docItems(): array
    {
        $rows = $this->published()->where('to_doc', 1)->field('id,title,slug,doc_tag')->order('publish_time', 'desc')->select()->toArray();
        return array_map(fn($a) => ['id' => 'a' . $a['id'], 'title' => $a['title'], 'url' => self::url($a), 'tag' => $a['doc_tag'], 'source' => '文章', 'article' => 1], $rows);
    }

    /** 按短网址或 ID 找，找不到返回 null */
    public function find(string $key): ?array
    {
        $query = $this->published();
        $row   = ctype_digit($key) ? $query->where('id', (int) $key)->find() : $query->where('slug', $key)->find();
        if (!$row) {
            return null;
        }
        $a = $row->toArray();
        $a['url']  = self::url($a);
        $a['date'] = substr((string) $a['publish_time'], 0, 10);
        $updated   = substr((string) $a['update_time'], 0, 10);
        $a['updated'] = $updated > $a['date'] ? $updated : '';   // 发布后改过才显示
        $a['html'] = MarkdownService::toHtml((string) $a['content']);
        $a['desc'] = $a['summary'] !== '' ? $a['summary'] : MarkdownService::toText((string) $a['content']);
        return $a;
    }

    /** 上一篇（更早）/ 下一篇（更新） */
    public function neighbors(array $a): array
    {
        $older = $this->published()->withoutField('content')->where('publish_time', '<', $a['publish_time'])->order('publish_time', 'desc')->find();
        $newer = $this->published()->withoutField('content')->where('publish_time', '>', $a['publish_time'])->order('publish_time', 'asc')->find();
        $fmt   = fn($r) => $r ? ['title' => $r['title'], 'url' => self::url($r->toArray())] : null;
        return ['older' => $fmt($older), 'newer' => $fmt($newer)];
    }
}
