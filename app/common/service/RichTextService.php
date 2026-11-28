<?php
namespace app\common\service;

/**
 * 后台富文本编辑器写的 HTML：保存和输出前按白名单过滤（只留排版用的标签和属性，去掉脚本、事件、javascript: 链接）。
 * 以前用 Markdown 写的内容照样能显示，在编辑器里打开时自动转成 HTML。
 */
class RichTextService
{
    private const TAGS = [
        'p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'sub', 'sup', 'mark',
        'blockquote', 'ul', 'ol', 'li', 'a', 'img', 'pre', 'code', 'span', 'div', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'font',
    ];
    private const ATTRS = ['href', 'src', 'alt', 'title', 'target', 'style', 'width', 'height', 'colspan', 'rowspan', 'color', 'data-language'];

    /** 内容是不是编辑器写的 HTML（Markdown 不会以标签开头） */
    public static function isHtml(string $content): bool
    {
        return str_starts_with(ltrim($content), '<');
    }

    /** 编辑器里打开：旧的 Markdown 内容先转成 HTML */
    public static function forEditor(string $content): string
    {
        return $content === '' || self::isHtml($content) ? $content : MarkdownService::toHtml($content);
    }

    /** 前台显示：HTML 过滤后输出，Markdown 照旧转换 */
    public static function render(string $content): string
    {
        if (!self::isHtml($content)) {
            return MarkdownService::toHtml($content);
        }
        $html = str_replace('<img ', '<img loading="lazy" decoding="async" ', self::clean($content));
        return preg_replace('#<a href="(https?://[^"]+)"(?: target="_blank")?#i', '<a href="$1" target="_blank" rel="nofollow noopener"', $html);
    }

    /** 白名单过滤 */
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '' || !class_exists(\DOMDocument::class)) {
            return strip_tags($html, '<p><br><strong><em><ul><ol><li><h2><h3><blockquote>');
        }
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="dq-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementById('dq-root');
        if (!$root) {
            return '';
        }
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta'], true)) {
                $node->removeChild($child);
                continue;
            }
            self::walk($child);
            if (!in_array($tag, self::TAGS, true)) {
                // 不认识的标签去掉外壳、保留文字
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val  = trim($attr->value);
                $ok   = in_array($name, self::ATTRS, true);
                if ($ok && in_array($name, ['href', 'src'], true)) {
                    $ok = (bool) preg_match('#^(https?://|/(?!/)|\#|mailto:)#i', $val);
                }
                if ($ok && $name === 'style') {
                    $ok = !preg_match('/url\s*\(|expression|javascript|@import|behavior|position\s*:/i', $val);
                }
                if ($ok && $name === 'target') {
                    $ok = $val === '_blank';
                }
                if (!$ok) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    }
}
