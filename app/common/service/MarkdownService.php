<?php
namespace app\common\service;

/**
 * 文章 Markdown 转 HTML（Parsedown 安全模式：写进去的 HTML 一律转义，不会执行脚本）。
 * 额外处理：图片懒加载、站外链接新窗口打开并加 nofollow。
 */
class MarkdownService
{
    public static function toHtml(string $markdown): string
    {
        $parser = new \Parsedown();
        $parser->setSafeMode(true);
        $html = $parser->text($markdown);
        $html = str_replace('<img ', '<img loading="lazy" decoding="async" ', $html);
        return preg_replace('#<a href="(https?://[^"]+)"#i', '<a href="$1" target="_blank" rel="nofollow noopener"', $html);
    }

    /** 纯文字（没填摘要时截取正文当描述用） */
    public static function toText(string $markdown, int $length = 120): string
    {
        $text = strip_tags(self::toHtml($markdown));
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES, 'UTF-8')));
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
    }
}
