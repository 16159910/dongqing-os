<?php
namespace app\home\service;

use app\admin\service\SoftwareService;
use app\common\model\Software;
use app\common\service\MarkdownService;
use app\common\service\StatService;

/** 前台软件下载：列表、详情、下载计数 */
class SoftwareReadService
{
    public static function url(array $s): string
    {
        return '/software/' . ($s['slug'] !== '' ? $s['slug'] : $s['id']);
    }

    private static function decorate(array $s): array
    {
        $s['url']   = self::url($s);
        $s['plats'] = array_values(array_filter(array_map(fn($p) => SoftwareService::PLATFORMS[$p] ?? null, explode(',', (string) $s['platforms']))));
        return $s;
    }

    public function list(): array
    {
        $rows = Software::where('status', 1)->withoutField('content,files')->order('sort', 'asc')->order('id', 'desc')->select()->toArray();
        return array_map([self::class, 'decorate'], $rows);
    }

    public function find(string $key): ?array
    {
        $q   = Software::where('status', 1);
        $row = ctype_digit($key) ? $q->where('id', (int) $key)->find() : $q->where('slug', $key)->find();
        if (!$row) {
            return null;
        }
        $s          = self::decorate($row->toArray());
        $s['files'] = is_array($s['files']) ? $s['files'] : [];
        $s['html']  = MarkdownService::toHtml((string) $s['content']);
        $s['desc']  = $s['summary'] !== '' ? $s['summary'] : MarkdownService::toText((string) $s['content']);
        return $s;
    }

    /** 第 $n 个下载方式的地址；顺带记下载次数。找不到返回 null */
    public function download(string $key, int $n): ?string
    {
        $s = $this->find($key);
        if (!$s || !isset($s['files'][$n])) {
            return null;
        }
        Software::where('id', $s['id'])->inc('downloads')->update();
        StatService::hit('click', 'soft:' . $s['id']);
        return $s['files'][$n]['url'];
    }
}
