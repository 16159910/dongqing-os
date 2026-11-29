<?php
namespace app\admin\service;

use app\common\service\BaseCrudService;
use app\common\service\DeskLayoutService;
use think\db\BaseQuery;

/**
 * 桌面内容（视频 / 文档 / 作品 / 名片 / 链接）的公共增删改：
 * 子类用 fields() 声明每个字段的类型、长度和是否必填，save() 统一校验后写库。
 *
 * 字段类型：text 普通文字、url 链接（http(s)://、/ 开头或 #）、image 图片（/uploads/ 或 http(s)://）、
 *           int 整数、switch 0/1、enum:a,b 枚举、raw 原样保存（子类 save() 里自己校验，如数组）
 */
abstract class ContentService extends BaseCrudService
{
    /** 预设图标（桌面应用、Dock 链接共用），前台 os.css / common.js 里有对应样式 */
    public const ICONS = [
        'scys' => '生财有术', 'community' => '社群', 'web' => '网页', 'code' => '代码',
        'douyin' => '抖音', 'xhs' => '小红书', 'bilibili' => 'B站', 'wechat' => '微信', 'shipinhao' => '视频号',
        'weibo' => '微博', 'zhihu' => '知乎', 'github' => 'GitHub', 'qq' => 'QQ', 'youtube' => 'YouTube',
        'x' => 'X', 'mail' => '邮箱', 'blog' => '博客', 'link' => '链接',
    ];

    /** [字段 => [类型, 最大长度, 是否必填, 中文名]] */
    abstract protected function fields(): array;

    /** 列表里用来搜索和写日志的字段 */
    protected function titleField(): string
    {
        return 'title';
    }

    protected function allowFields(): array
    {
        // create_time / update_time 要写上，否则 allowField 会把自动时间戳滤掉
        return array_merge(array_keys($this->fields()), ['create_time', 'update_time']);
    }

    protected function buildListQuery(array $params): BaseQuery
    {
        $class = $this->modelClass();
        $query = $class::order('sort', 'asc')->order('id', 'asc');
        if (!empty($params['keyword'])) {
            $query->whereLike($this->titleField(), '%' . trim((string) $params['keyword']) . '%');
        }
        return $query;
    }

    /**
     * 能放上电脑桌面的内容（文章、文档）在桌面布局里的类型，如 'article'；空表示没有「显示在电脑桌面」开关。
     * 开关不存在表里，直接读写桌面布局，两边自然同步
     */
    protected function deskType(): string
    {
        return '';
    }

    /** 后台列表：带上 on_desk（是否在电脑桌面） */
    public function all(array $params = []): array
    {
        return $this->withDeskFlag(parent::all($params));
    }

    /** 后台编辑读取：带上 on_desk */
    public function find(int $id): array
    {
        return $this->withDeskFlag([parent::find($id)])[0];
    }

    private function withDeskFlag(array $rows): array
    {
        if ($this->deskType() === '') {
            return $rows;
        }
        $desk = (new DeskLayoutService())->deskKeys();
        foreach ($rows as &$r) {
            $r['on_desk'] = isset($desk[$this->deskType() . ':' . $r['id']]) ? 1 : 0;
        }
        return $rows;
    }

    /** 前台用：只取启用的 */
    public function enabled(): array
    {
        $class = $this->modelClass();
        return $class::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
    }

    /**
     * 英文短网址校验（文章 / 软件 / 导航共用）：小写字母数字连字符、不能纯数字、同表不重复。返回整理后的短网址
     */
    protected function checkSlug(string $slug, int $id): string
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            return '';
        }
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || ctype_digit($slug)) {
            throw new \RuntimeException('短网址只能用小写英文、数字和连字符，且不能是纯数字，如 my-first-post');
        }
        $class = $this->modelClass();
        if ($class::where('slug', $slug)->where('id', '<>', $id)->count()) {
            throw new \RuntimeException('这个短网址已经被用了');
        }
        return $slug;
    }

    /** 新增或编辑，返回 [记录, 标题] */
    public function save(array $input): array
    {
        $data = [];
        foreach ($this->fields() as $key => [$type, $max, $required, $label]) {
            $v = $input[$key] ?? '';
            if ($type === 'int') {
                $data[$key] = (int) $v;
                continue;
            }
            if ($type === 'switch') {
                $data[$key] = empty($v) ? 0 : 1;
                continue;
            }
            if ($type === 'raw') {
                $data[$key] = $v;
                continue;
            }
            $v = trim((string) $v);
            if ($required && $v === '') {
                throw new \RuntimeException("请填写{$label}");
            }
            if (mb_strlen($v) > $max) {
                throw new \RuntimeException("{$label}最多 {$max} 个字");
            }
            if ($v !== '' && $type === 'url' && !preg_match('#^(https?://|/|\#$)#i', $v)) {
                throw new \RuntimeException("{$label}需以 http(s):// 或 / 开头");
            }
            if ($v !== '' && $type === 'image' && !preg_match('#^(/uploads/|https?://)#i', $v)) {
                throw new \RuntimeException("{$label}地址不正确");
            }
            if (str_starts_with($type, 'enum:') && !in_array($v, explode(',', substr($type, 5)), true)) {
                throw new \RuntimeException("{$label}取值不正确");
            }
            $data[$key] = $v;
        }
        $id     = (int) ($input['id'] ?? 0);
        $record = $id ? $this->update($id, $data) : $this->create($data);
        if ($this->deskType() !== '' && array_key_exists('on_desk', $input)) {
            (new DeskLayoutService())->setOnDesk($this->deskType() . ':' . $record['id'], !empty($input['on_desk']));
        }
        return [$record, (string) $data[$this->titleField()]];
    }
}
