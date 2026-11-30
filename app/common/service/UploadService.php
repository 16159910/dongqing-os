<?php
namespace app\common\service;

use think\file\UploadedFile;

class UploadService
{
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const MAX_SIZE  = 2 * 1024 * 1024;
    private const MAX_SIDE  = 1920;   // 图片最长边超过就缩小，全屏背景也够用

    /**
     * 保存图片到 public/uploads/images/日期/，返回可访问的 URL。
     * $webp=false 保留原格式：分享图要给微信、QQ 等抓取，它们对 webp 支持不好
     */
    public static function image(?UploadedFile $file, bool $webp = true): string
    {
        return self::imageInfo($file, $webp)['url'];
    }

    /** 同 image()，另外返回 note：有没有转成 webp、大小变化（后台上传后提示给管理员看） */
    public static function imageInfo(?UploadedFile $file, bool $webp = true): array
    {
        if (!$file) {
            throw new \RuntimeException('请选择图片');
        }
        $ext = strtolower($file->extension());
        if (!in_array($ext, self::IMAGE_EXT, true) || !str_starts_with(self::mime($file), 'image/')) {
            throw new \RuntimeException('只支持 jpg / png / gif / webp 图片');
        }
        if ($file->getSize() > self::MAX_SIZE) {
            throw new \RuntimeException('图片不能超过 2MB');
        }
        self::checkWritable();
        $path = self::store('images', $file);
        $path = str_replace('\\', '/', $path);
        [$path, $note] = $webp ? self::toWebp($path) : [$path, '保留原图：分享图用 jpg / png，微信、QQ 才抓得到'];
        return ['url' => '/uploads/' . $path, 'note' => $note];
    }

    /**
     * 上传的图转成 webp（图越小，页面打开越快）：最长边不超过 1920，压完更小才替换原图。
     * gif 可能是动图、像素太大的怕撑爆内存，都保留原图。返回 [uploads 下的相对路径, 给管理员看的说明]
     */
    private static function toWebp(string $path): array
    {
        // 服务器 PHP 没装 GD 或 GD 不支持 webp：不压缩，直接用原图
        if (!function_exists('imagewebp') || !function_exists('imagecreatefrompng') || !function_exists('imagecreatefromjpeg')) {
            return [$path, '保留原图：服务器 PHP 不支持转 WebP（需要 GD 扩展）'];
        }
        $src  = public_path() . 'uploads/' . $path;
        $info = @getimagesize($src);
        if (!$info || $info[0] * $info[1] > 4000 * 4000) {
            return [$path, '保留原图：图片像素太大（超过 4000×4000），没有转换'];
        }
        if ($info[2] === IMAGETYPE_GIF) {
            return [$path, '保留原图：GIF 可能是动图，没有转换'];
        }
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG  => @imagecreatefrompng($src),
            IMAGETYPE_WEBP => @imagecreatefromwebp($src),
            default        => false,
        };
        if (!$img) {
            return [$path, '保留原图：图片读取失败，没有转换'];
        }
        [$w, $h] = $info;
        if (max($w, $h) > self::MAX_SIDE) {
            $img = imagescale($img, $w >= $h ? self::MAX_SIDE : (int) round($w * self::MAX_SIDE / $h));   // 高度 -1 = 等比
            if (!$img) {
                return [$path, '保留原图：缩小尺寸失败，没有转换'];
            }
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, false);
        imagesavealpha($img, true);   // 保留透明背景
        $dstPath = preg_replace('/\.\w+$/', '.webp', $path);
        $tmp     = $src . '.tmp';
        $before  = (int) filesize($src);
        if (!imagewebp($img, $tmp, 80)) {
            @unlink($tmp);
            return [$path, '保留原图：转换 WebP 失败'];
        }
        $after = (int) filesize($tmp);
        if ($after >= $before) {
            @unlink($tmp);
            return [$path, '保留原图：转成 WebP 也没有变小（原图 ' . self::sizeText($before) . '）'];
        }
        rename($tmp, public_path() . 'uploads/' . $dstPath);
        if ($dstPath !== $path) {
            @unlink($src);
        }
        $note = '已转为 WebP：' . self::sizeText($before) . ' → ' . self::sizeText($after) . '，小了 ' . round((1 - $after / $before) * 100) . '%';
        if (max($w, $h) > self::MAX_SIDE) {
            $note .= '（最长边已缩到 ' . self::MAX_SIDE . '）';
        }
        return [$dstPath, $note];
    }

    private static function sizeText(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . 'MB' : ($bytes >= 1024 ? round($bytes / 1024) . 'KB' : $bytes . 'B');
    }

    /** 软件安装包允许的格式 */
    private const PACKAGE_EXT = ['dmg', 'pkg', 'exe', 'msi', 'zip', '7z', 'rar', 'apk', 'ipa', 'appimage', 'deb', 'rpm', 'gz', 'tgz', 'xz'];

    /** 服务器（PHP）允许的单个上传文件大小，字节 */
    public static function maxUploadBytes(): int
    {
        $toBytes = function (string $v): int {
            $n = (int) $v;
            return match (strtolower(substr(trim($v), -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
        };
        return min($toBytes((string) ini_get('upload_max_filesize')), $toBytes((string) ini_get('post_max_size')));
    }

    /**
     * 软件安装包：存 public/uploads/software/日期/随机目录/原文件名，下载时文件名保持原样。
     * 返回 ['url' => 地址, 'size' => 字节数, 'name' => 文件名]
     */
    public static function package(?UploadedFile $file): array
    {
        if (!$file) {
            throw new \RuntimeException('请选择安装包');
        }
        $name = (string) $file->getOriginalName();
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, self::PACKAGE_EXT, true)) {
            throw new \RuntimeException('只支持 ' . implode(' / ', self::PACKAGE_EXT) . ' 格式');
        }
        // 文件名只留字母数字中文和 .-_，防止路径穿越和奇怪字符
        $safe = preg_replace('/[^\p{Han}A-Za-z0-9._-]+/u', '-', pathinfo($name, PATHINFO_FILENAME));
        $safe = trim(mb_substr((string) $safe, 0, 80), '-.') ?: 'package';
        $dir  = 'software/' . date('Ymd') . '/' . bin2hex(random_bytes(4));
        $size = (int) $file->getSize();
        $file->move(public_path() . 'uploads/' . $dir, $safe . '.' . $ext);
        return ['url' => '/uploads/' . $dir . '/' . $safe . '.' . $ext, 'size' => $size, 'name' => $safe . '.' . $ext];
    }

    /** 应用 HTML 文件包允许的格式、单个文件大小上限 */
    private const BUNDLE_EXT  = ['html', 'htm', 'css', 'js'];
    private const BUNDLE_SIZE = 10 * 1024 * 1024;

    /**
     * 应用的 HTML 文件包：一次上传的 html / css / js 存进同一个新目录 public/uploads/apps/日期/随机目录/，
     * 保留原文件名，页面里用相对路径（如 style.css）就能互相引用。
     * 首页取 index.html，没有就取第一个 html。返回 ['url' => 首页地址, 'files' => 文件名列表]
     */
    public static function htmlBundle(array $files): array
    {
        $files = array_values(array_filter($files));
        if (!$files) {
            throw new \RuntimeException('请选择文件');
        }
        $names = [];
        foreach ($files as $file) {
            $name = (string) $file->getOriginalName();
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::BUNDLE_EXT, true)) {
                throw new \RuntimeException('只支持 html / css / js 文件：' . $name);
            }
            if ($file->getSize() > self::BUNDLE_SIZE) {
                throw new \RuntimeException('单个文件不能超过 10MB：' . $name);
            }
            // 文件名只留字母数字中文和 .-_，防止路径穿越和奇怪字符
            $safe = preg_replace('/[^\p{Han}A-Za-z0-9._-]+/u', '-', pathinfo($name, PATHINFO_FILENAME));
            $safe = trim(mb_substr((string) $safe, 0, 80), '-.') ?: 'file';
            if (isset($names[$safe . '.' . $ext])) {
                throw new \RuntimeException('文件重名：' . $name);
            }
            $names[$safe . '.' . $ext] = $file;
        }
        $htmls = array_values(array_filter(array_keys($names), fn($n) => preg_match('/\.html?$/', $n)));
        if (!$htmls) {
            throw new \RuntimeException('至少要有一个 html 文件');
        }
        $entry = in_array('index.html', $htmls, true) ? 'index.html' : $htmls[0];
        self::checkWritable();
        $dir = 'apps/' . date('Ymd') . '/' . bin2hex(random_bytes(8));
        foreach ($names as $n => $file) {
            $file->move(public_path() . 'uploads/' . $dir, $n);
        }
        return ['url' => '/uploads/' . $dir . '/' . $entry, 'files' => array_keys($names)];
    }

    /**
     * 存到 public/uploads/{目录}/日期/随机名.扩展名，返回 uploads 下的相对路径。
     * 不用 Filesystem::putFile：它底层的 flysystem 要用 finfo 类，服务器没装 fileinfo 扩展就会报错
     */
    private static function store(string $dir, UploadedFile $file): string
    {
        $rel = $dir . '/' . date('Ymd') . '/' . bin2hex(random_bytes(16)) . '.' . strtolower($file->extension());
        $file->move(public_path() . 'uploads/' . dirname($rel), basename($rel));
        return $rel;
    }

    /**
     * 文件真实类型。框架的 getMime() 依赖 fileinfo 扩展，宝塔默认不装；
     * 没有时用 PHP 自带的 getimagesize 识别图片，其他文件返回 octet-stream（再靠扩展名白名单把关）
     */
    private static function mime(UploadedFile $file): string
    {
        if (function_exists('finfo_open')) {
            return (string) $file->getMime();
        }
        $info = @getimagesize($file->getPathname());
        return $info['mime'] ?? 'application/octet-stream';
    }

    /** 上传目录写不进去时给出能照着改的提示（手动上传源码后，目录所有者常常是 root，PHP 用 www 用户写不了） */
    private static function checkWritable(): void
    {
        $dir = public_path() . 'uploads';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException('服务器上 public/uploads 目录没有写入权限，请把它的所有者改成运行 PHP 的用户（宝塔一般是 www）');
        }
    }
}
