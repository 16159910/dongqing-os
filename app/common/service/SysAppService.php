<?php
namespace app\common\service;

/**
 * 系统应用清单（终端、访达、浏览器……），全站只在这里维护一份。
 * 窗口 key => [图标 key, 简称, 电脑默认名, 手机默认名]；顺序就是默认 Dock 的顺序。
 * 后台「系统应用」里改的名称、图标按图标 key 保存，覆盖这里的默认名。
 */
class SysAppService
{
    public const LIST = [
        'term'   => ['term', '终端', '关于我 · 终端', '关于'],
        'doc'    => ['finder', '访达', '文档 · 访达', '文档'],
        'nav'    => ['safari', '浏览器', '浏览器', '浏览器'],
        'notes'  => ['notes', '文章', '文章', '文章'],
        'store'  => ['store', 'DQ Store', 'DQ Store', 'DQ Store'],
        'fx'     => ['works', '作品集', '作品集', '作品集'],
        'videos' => ['videos', '视频', '视频', '视频'],
        'team'   => ['contacts', '通讯录', '名片 · 通讯录', '名片'],
    ];

    /** 图标 key => 简称（后台「系统应用」页的行标题） */
    public static function labels(): array
    {
        return array_column(self::LIST, 1, 0);
    }

    /** 图标 key => [电脑默认名, 手机默认名] */
    public static function names(): array
    {
        $out = [];
        foreach (self::LIST as [$icon, , $pc, $m]) {
            $out[$icon] = [$pc, $m];
        }
        return $out;
    }

    /** 窗口 key => 简称（统计报表等） */
    public static function windows(): array
    {
        return array_map(fn($x) => $x[1], self::LIST);
    }

    /** 给前台：窗口 key => [图标 key, 电脑默认名, 手机默认名] */
    public static function front(): array
    {
        return array_map(fn($x) => [$x[0], $x[2], $x[3]], self::LIST);
    }
}
