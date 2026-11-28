<?php
namespace app\common\service;

use think\facade\Cache;

/**
 * 前台数据包（/os-data）的版本号：后台保存内容时更新，浏览器据此决定用缓存还是重新下载。
 * 再拼上当前小时，让定时发布的文章最晚一小时内出现。
 */
class DataVersionService
{
    private const KEY = 'dq_data_ver';
    /** 数据包格式版本：前台代码需要新字段时改一下，所有访客都会重新下载（不受长期缓存影响） */
    private const SCHEMA = 'L3';

    public static function get(): string
    {
        $v = Cache::get(self::KEY);
        if (!$v) {
            $v = (string) time();
            Cache::set(self::KEY, $v);
        }
        return $v . date('YmdH') . self::SCHEMA;
    }

    /** 后台改了任何前台会显示的内容后调用 */
    public static function touch(): void
    {
        Cache::set(self::KEY, (string) time());
    }
}
