<?php
namespace app\admin\service;

use app\common\model\Software;

class SoftwareService extends ContentService
{
    public const PLATFORMS = ['mac' => 'macOS', 'win' => 'Windows', 'linux' => 'Linux', 'android' => 'Android', 'ios' => 'iOS', 'web' => '网页版'];

    protected function modelClass(): string
    {
        return Software::class;
    }

    protected function titleField(): string
    {
        return 'name';
    }

    protected function fields(): array
    {
        return [
            'name'       => ['text', 60, true, '名称'],
            'slug'       => ['text', 80, false, '短网址'],
            'icon'       => ['image', 255, false, '图标'],
            'summary'    => ['text', 300, false, '一句话介绍'],
            'content'    => ['text', 200000, false, '详细介绍'],
            'version'    => ['text', 30, false, '版本号'],
            'platforms'  => ['text', 60, false, '平台'],
            'source_url' => ['url', 500, false, '开源地址'],
            'files'      => ['raw', 0, false, '下载方式'],
            'sort'       => ['int', 0, false, '排序'],
            'status'     => ['switch', 0, false, '状态'],
        ];
    }

    public function save(array $input): array
    {
        $input['slug'] = $this->checkSlug((string) ($input['slug'] ?? ''), (int) ($input['id'] ?? 0));
        $platforms = array_filter(explode(',', (string) ($input['platforms'] ?? '')), fn($p) => isset(self::PLATFORMS[$p]));
        $input['platforms'] = implode(',', array_unique($platforms));
        $input['files'] = $this->cleanFiles($input['files'] ?? []);
        if (!$input['files'] && trim((string) ($input['source_url'] ?? '')) === '') {
            throw new \RuntimeException('至少添加一个下载方式，或者填写开源地址');
        }
        // 编辑时换掉或删掉的安装包，从服务器上删掉
        $old   = (int) ($input['id'] ?? 0) ? $this->packageUrls((array) (Software::find((int) $input['id'])['files'] ?? [])) : [];
        $saved = parent::save($input);
        $this->removePackages(array_diff($old, $this->packageUrls($input['files'])));
        return $saved;
    }

    /** 删除软件时把上传的安装包一起删掉，免得占满硬盘 */
    public function delete(int $id): bool
    {
        $urls = $this->packageUrls((array) (Software::find($id)['files'] ?? []));
        $ok   = parent::delete($id);
        if ($ok) {
            $this->removePackages($urls);
        }
        return $ok;
    }

    /** 下载方式里站内上传的安装包地址 */
    private function packageUrls(array $files): array
    {
        return array_values(array_filter(array_map(fn($f) => ($f['type'] ?? '') === 'file' ? (string) ($f['url'] ?? '') : '', $files)));
    }

    /** 只删 public/uploads/software/ 下的文件，连同空出来的随机目录 */
    private function removePackages(array $urls): void
    {
        $base = realpath(public_path() . 'uploads/software');
        foreach ($urls as $url) {
            $file = realpath(public_path() . ltrim($url, '/'));
            if (!$base || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
                continue;
            }
            @unlink($file);
            @rmdir(dirname($file));   // 目录空了才会删成功
        }
    }

    /** 下载方式：type=file 上传的安装包（站内地址），type=link 网盘等外部链接（可带提取码） */
    private function cleanFiles($files): array
    {
        if (!is_array($files)) {
            throw new \RuntimeException('下载方式格式不正确');
        }
        $out = [];
        foreach (array_slice($files, 0, 10) as $f) {
            $label = mb_substr(trim((string) ($f['label'] ?? '')), 0, 40);
            $type  = ($f['type'] ?? '') === 'link' ? 'link' : 'file';
            $url   = trim((string) ($f['url'] ?? ''));
            if ($label === '') {
                throw new \RuntimeException('每个下载方式都要填名称，如「macOS 安装包」「百度网盘」');
            }
            if ($type === 'file' && !preg_match('#^/uploads/software/#', $url)) {
                throw new \RuntimeException("「{$label}」请先上传安装包");
            }
            if ($type === 'link' && !preg_match('#^https?://#i', $url)) {
                throw new \RuntimeException("「{$label}」的链接需以 http(s):// 开头");
            }
            $out[] = [
                'label' => $label,
                'type'  => $type,
                'url'   => $url,
                'size'  => $type === 'file' ? (int) ($f['size'] ?? 0) : 0,
                'code'  => $type === 'link' ? mb_substr(trim((string) ($f['code'] ?? '')), 0, 20) : '',
            ];
        }
        return $out;
    }
}
