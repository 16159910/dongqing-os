<?php
namespace app\common\service;

use app\common\model\Article;
use app\common\model\Doc;
use app\common\model\Nav;
use app\common\model\Work;

/**
 * 分类管理：网址导航的分类、访达的标签（文档 + 同步到访达的文章共用）、作品集的分组。
 * 分类本身就是内容表里的一个文字字段；这里另存一份顺序（配置 categories），
 * 改名 / 删除时把内容里的值一起改掉，前台按这里的顺序显示。
 */
class CategoryService
{
    /** 类型 => [名称, [[模型, 字段, 排序字段], …], 是否允许内容不分类] */
    public const SCOPES = [
        'nav'  => ['网址分类', [[Nav::class, 'category', 'sort']], true],
        'doc'  => ['访达标签', [[Doc::class, 'tag', 'sort'], [Article::class, 'doc_tag', 'id']], true],
        'work' => ['作品分组', [[Work::class, 'grp', 'sort']], false],
    ];

    private const MAX_LEN = 20;

    /** 分类名（按设定的顺序，内容里用到但还没排过的接在后面） */
    public static function names(string $scope): array
    {
        $saved = self::saved()[$scope] ?? [];
        return array_values(array_unique(array_merge($saved, array_keys(self::counts($scope)))));
    }

    /** 后台弹窗用：[{name, count}] */
    public static function list(string $scope): array
    {
        $counts = self::counts($scope);
        return array_map(fn($n) => ['name' => $n, 'count' => $counts[$n] ?? 0], self::names($scope));
    }

    /**
     * 保存整份分类：$items = [['name' => 新名, 'old' => 原名（新增的为空）], …]，顺序即显示顺序。
     * 原来有、这次没提交的就是删掉了：其中的内容改成不分类。返回 [新增数, 改名数, 删除的名称]
     */
    public static function save(string $scope, array $items): array
    {
        [, $targets, $allowEmpty] = self::scope($scope);
        $current = self::list($scope);
        $exists  = array_column($current, 'count', 'name');

        $names = $renames = [];
        foreach ($items as $it) {
            $name = trim((string) ($it['name'] ?? ''));
            $old  = (string) ($it['old'] ?? '');
            if ($name === '') {
                throw new \RuntimeException('分类名称不能为空');
            }
            if (mb_strlen($name) > self::MAX_LEN) {
                throw new \RuntimeException('分类名称最多 ' . self::MAX_LEN . ' 个字：' . $name);
            }
            if (in_array($name, $names, true)) {
                throw new \RuntimeException('分类重名了：' . $name);
            }
            if ($old !== '' && !array_key_exists($old, $exists)) {
                throw new \RuntimeException('分类「' . $old . '」已不存在，请刷新页面后再改');
            }
            $names[] = $name;
            if ($old !== '' && $old !== $name) {
                $renames[$old] = $name;
            }
        }

        $kept    = array_filter(array_map(fn($it) => (string) ($it['old'] ?? ''), $items));
        $removed = array_values(array_diff(array_keys($exists), $kept));
        if (!$allowEmpty) {
            foreach ($removed as $n) {
                if ($exists[$n] > 0) {
                    throw new \RuntimeException('「' . $n . '」下还有 ' . $exists[$n] . ' 项内容，先把它们改到别的分组，或者直接给这个分组改名');
                }
            }
        }

        // 改名分两步（先改成临时名再改成新名），两个分类互换名字时不会并到一起
        $temp = [];
        foreach (array_keys($renames) as $i => $old) {
            $temp[$old] = "\u{1}cat{$i}";
            self::rewrite($targets, $old, $temp[$old]);
        }
        foreach ($renames as $old => $name) {
            self::rewrite($targets, $temp[$old], $name);
        }
        foreach ($removed as $n) {
            self::rewrite($targets, $n, '');
        }

        $saved         = self::saved();
        $saved[$scope] = $names;
        SystemConfigService::set('categories', json_encode($saved, JSON_UNESCAPED_UNICODE));

        return [count($names) - count($kept), count($renames), $removed];
    }

    /** 按分类顺序排内容（同一分类里保持原来的顺序），不分类的放最后 */
    public static function sortRows(string $scope, array $rows, string $field): array
    {
        $pos = array_flip(self::names($scope));
        $end = count($pos);
        usort($rows, fn($a, $b) => ($pos[$a[$field] ?? ''] ?? $end) <=> ($pos[$b[$field] ?? ''] ?? $end));
        return $rows;
    }

    public static function scope(string $scope): array
    {
        if (!isset(self::SCOPES[$scope])) {
            throw new \RuntimeException('未知的分类类型');
        }
        return self::SCOPES[$scope];
    }

    /** 分类名 => 内容条数 */
    private static function counts(string $scope): array
    {
        $values = [];
        foreach (self::scope($scope)[1] as [$model, $field, $order]) {
            $values = array_merge($values, $model::where($field, '<>', '')->order($order, 'asc')->order('id', 'asc')->column($field));
        }
        return array_count_values($values);
    }

    private static function rewrite(array $targets, string $from, string $to): void
    {
        foreach ($targets as [$model, $field]) {
            $model::where($field, $from)->update([$field => $to]);
        }
    }

    private static function saved(): array
    {
        return json_decode((string) SystemConfigService::get('categories', ''), true) ?: [];
    }
}
