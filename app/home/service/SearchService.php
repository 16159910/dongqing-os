<?php
namespace app\home\service;

use app\common\model\App;
use app\common\model\Article;
use app\common\model\Doc;
use app\common\model\Nav;
use app\common\model\Software;
use app\common\model\Video;
use app\common\model\Work;

/**
 * 站内搜索（不依赖 AI）：把一句话里的虚词去掉，提取关键词，在标题、摘要、正文里找，按匹配位置打分。
 * 「我想看看关于小红书的文章」→ 关键词「小红书」，并且只看文章。
 */
class SearchService
{
    /** 说到这些词就只搜对应类型 */
    private const TYPE_HINTS = [
        'article'  => '/文章|博客|帖子|教程|笔记/u',
        'software' => '/软件|工具|安装包|下载|app\b/iu',
        'nav'      => '/网址|网站|导航|链接/u',
        'video'    => '/视频/u',
    ];

    /** 问句里常见、但不是搜索内容的词（长的放前面，先去掉） */
    private const STOP = [
        '有没有', '有什么', '有哪些', '推荐一下', '推荐', '帮我找', '帮我', '我想要', '我想', '我要', '想看看', '看看', '看一下', '找一下', '找找', '找到',
        '搜一下', '搜索', '查一下', '查找', '关于', '有关', '相关', '一些', '一个', '一下', '请问', '请', '给我', '能不能', '可以', '哪里', '在哪',
        '文章', '博客', '帖子', '教程', '笔记', '软件', '工具', '安装包', '下载', '网址', '网站', '导航', '链接', '视频',
        '这个', '那个', '这些', '那些', '找', '搜', '查', '看', '的', '了', '吗', '呢', '吧', '啊', '和', '与', '跟', '个', '些', '么', '什么',
    ];

    public const TYPE_NAMES = ['article' => '文章', 'software' => '软件', 'nav' => '网址', 'app' => '应用', 'video' => '视频', 'doc' => '文档', 'work' => '作品'];

    /** 从一句话里提取关键词，并识别想找的类型 */
    public function parse(string $q): array
    {
        $q    = mb_substr(trim($q), 0, 100);
        $type = '';
        foreach (self::TYPE_HINTS as $t => $re) {
            if (preg_match($re, $q)) {
                $type = $t;
                break;
            }
        }
        $text = str_replace(self::STOP, ' ', mb_strtolower($q));
        $terms = array_values(array_unique(array_filter(
            preg_split('/[\s,，。.!！?？、;；:：「」“”"\'()（）]+/u', $text),
            fn($t) => mb_strlen($t) >= 1 && !preg_match('/^\d$/', $t)
        )));
        // 英文和中文挨着时（x榜单），再加一个带空格的写法（x 榜单），两种都能搜到
        foreach ($terms as $t) {
            $spaced = preg_replace('/(?<=[a-z0-9])(?=\p{Han})|(?<=\p{Han})(?=[a-z0-9])/u', ' ', $t);
            if ($spaced !== $t) {
                $terms[] = $spaced;
            }
        }
        return ['terms' => array_slice($terms, 0, 6), 'type' => $type];
    }

    /** 搜索，返回按相关度排好的结果 */
    public function search(string $q, int $limit = 12): array
    {
        $p     = $this->parse($q);
        $terms = $p['terms'];
        if (!$terms) {
            // 只说了类型（「软件」「看看文章」），没有别的关键词：直接列出这一类
            $list = $p['type'] !== '' ? $this->find([], $p['type']) : [];
            return ['terms' => [], 'type' => $p['type'], 'results' => array_slice($list, 0, $limit)];
        }
        $results = $this->find($terms, $p['type']);
        // 指定了类型却没找到，放宽到全部类型
        if (!$results && $p['type'] !== '') {
            $results = $this->find($terms, '');
        }
        // 一个中文长词没找到（如「小红书运营技巧」），拆成两个字的片段再找；英文不拆，拆了到处都能匹配上
        if (!$results && count($terms) === 1 && mb_strlen($terms[0]) > 3 && preg_match('/^\p{Han}+$/u', $terms[0])) {
            $grams = [];
            for ($i = 0; $i < mb_strlen($terms[0]) - 1; $i++) {
                $grams[] = mb_substr($terms[0], $i, 2);
            }
            $results = $this->find(array_unique($grams), $p['type']);
        }
        usort($results, fn($a, $b) => $b['score'] <=> $a['score']);
        return ['terms' => $terms, 'type' => $p['type'], 'results' => array_slice($results, 0, $limit)];
    }

    private function find(array $terms, string $type): array
    {
        // [类型, 模型, 标题字段, 其他参与搜索的字段, 额外条件]
        $sources = [
            'article'  => [Article::class, 'title', ['slug', 'summary', 'content'], fn($q) => $q->where('publish_time', '<=', date('Y-m-d H:i:s'))],
            'software' => [Software::class, 'name', ['slug', 'summary', 'content', 'platforms'], null],
            'nav'      => [Nav::class, 'name', ['slug', 'summary', 'category', 'url', 'content'], null],
            'app'      => [App::class, 'name', [], null],
            'video'    => [Video::class, 'title', ['platform'], null],
            'doc'      => [Doc::class, 'title', ['tag'], null],
            'work'     => [Work::class, 'title', ['grp'], null],
        ];
        $out = [];
        foreach ($sources as $t => [$model, $titleField, $fields, $extra]) {
            if ($type !== '' && $t !== $type) {
                continue;
            }
            $all   = array_merge([$titleField], $fields);
            $query = $model::where('status', 1);
            if ($terms) {
                $query->where(function ($q) use ($terms, $all) {
                    foreach ($terms as $term) {
                        foreach ($all as $f) {
                            $q->whereOr($f, 'like', '%' . $term . '%');
                        }
                    }
                });
            } else {
                $query->order('id', 'desc');   // 列出全部时，新的在前
            }
            if ($extra) {
                $extra($query);
            }
            foreach ($query->limit(30)->select()->toArray() as $row) {
                $score = $terms ? 0 : 1;
                foreach ($terms as $term) {
                    $score += mb_stripos((string) $row[$titleField], $term) !== false ? 10 : 0;
                    foreach ($fields as $f) {
                        $score += mb_stripos((string) ($row[$f] ?? ''), $term) !== false ? ($f === 'content' ? 1 : 4) : 0;
                    }
                }
                if ($score > 0) {
                    $out[] = $this->item($t, $row) + ['score' => $score];
                }
            }
        }
        return $out;
    }

    /** 统一成前台好用的格式：title / desc / url / 打开方式 */
    private function item(string $type, array $r): array
    {
        $base = ['type' => $type, 'typeName' => self::TYPE_NAMES[$type], 'id' => (int) $r['id']];
        return $base + match ($type) {
            'article'  => ['title' => $r['title'], 'desc' => $r['summary'], 'url' => ArticleReadService::url($r)],
            'software' => ['title' => $r['name'] . ($r['version'] ? ' v' . $r['version'] : ''), 'desc' => $r['summary'], 'url' => SoftwareReadService::url($r)],
            'nav'      => ['title' => $r['name'], 'desc' => $r['summary'] ?: (string) parse_url($r['url'], PHP_URL_HOST), 'url' => NavReadService::url($r)],
            'app'      => ['title' => $r['name'], 'desc' => '桌面应用', 'url' => (string) ($r['url'] ?? '')],
            'video'    => ['title' => $r['title'], 'desc' => $r['platform'], 'url' => $r['url']],
            'doc'      => ['title' => $r['title'], 'desc' => $r['tag'], 'url' => $r['url']],
            'work'     => ['title' => $r['title'], 'desc' => $r['grp'], 'url' => $r['url']],
        };
    }
}
