<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 富文本 HTML 工具：写入净化、前台渲染与旧标记格式兼容。
 */
final class Html
{
    /**
     * 净化正文 HTML：剥离脚本/嵌入标签与伪协议，保留排版与现有 onclick 交互。
     *
     * 正文在详情页按原始 HTML 输出，因此写入前必须阻断可执行内容。
     * 不剥离 onclick：现网正文存在网盘付费下载链接依赖 onclick 改写 href。
     */
    public static function sanitize(string $html): string
    {
        if ($html === '') {
            return '';
        }
        // 移除 script 标签及其内容
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? $html;
        // 移除可嵌入文档的标签
        $html = preg_replace('#</?(iframe|object|embed|base)\b[^>]*>#i', '', $html) ?? $html;
        // 移除伪协议 URL（javascript:/data:/vbscript:）
        $html = preg_replace(
            '#(src|href)\s*=\s*(["\'])\s*(?:javascript|data|vbscript):[^"\']*\2#i',
            '$1=$2$2',
            $html
        ) ?? $html;
        // 兼容无引号写法
        $html = preg_replace(
            '#(src|href)\s*=\s*(?:javascript|data|vbscript):[^\s>]*#i',
            '$1=""',
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * 前台渲染：HTML 内容净化后输出；旧的纯文本/![图](url) 内容转义后再生成图片标签。
     */
    public static function toHtml(string $raw): string
    {
        if ($raw === '') {
            return '';
        }
        if (!self::looksLikeHtml($raw)) {
            return self::legacyToHtml($raw);
        }
        return self::normalizeImages(self::sanitize($raw));
    }

    /** 是否为 HTML 片段（存在成对/自闭标签）。 */
    private static function looksLikeHtml(string $raw): bool
    {
        return (bool) preg_match('#</?[a-z][a-z0-9-]*(?:\s[^>]*|/?)>#i', $raw);
    }

    /** 旧格式转换：先转义，再解析 ![alt](url) 标记，保留换行。 */
    private static function legacyToHtml(string $raw): string
    {
        $text = htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
        // 标记内容在转义后需解码再重新转义，避免 URL 查询参数被双重编码
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^\)]+)\)/', static function (array $m): string {
            $alt = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if (!self::safeImageUrl($url)) {
                return '';
            }
            return '<img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8')
                . '" loading="lazy">';
        }, $text) ?? $text;

        return nl2br($text);
    }

    /** 图片 src 是否安全：拒绝伪协议与含协议的相对地址。 */
    private static function safeImageUrl(string $url): bool
    {
        if (preg_match('/^\s*(javascript|data|vbscript|about|chrome):/i', $url)) {
            return false;
        }
        return (bool) preg_match('#^(https?://|/)#i', $url) || strpos($url, ':') === false;
    }

    /** 补齐 img 的 alt 与懒加载属性；移除无 src 或伪协议图片，兼容自闭合写法。 */
    private static function normalizeImages(string $html): string
    {
        return preg_replace_callback('/<img\b([^>]*)>/i', static function (array $m): string {
            $attrs = rtrim($m[1]);
            $selfClose = str_ends_with($attrs, '/');
            if ($selfClose) {
                $attrs = rtrim(substr($attrs, 0, -1));
            }

            if (!preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $sm)) {
                return '';
            }
            $src = (string) (($sm[1] ?? '') !== ''
                ? $sm[1]
                : (($sm[2] ?? '') !== '' ? $sm[2] : ($sm[3] ?? '')));
            $src = html_entity_decode($src, ENT_QUOTES, 'UTF-8');
            if (trim($src) === '' || preg_match('/^\s*(javascript|data|vbscript|about|chrome):/i', $src)) {
                return '';
            }

            if (!preg_match('/\balt\s*=/i', $attrs)) {
                $attrs .= ' alt=""';
            }
            if (!preg_match('/\bloading\s*=/i', $attrs)) {
                $attrs .= ' loading="lazy"';
            }
            return '<img' . $attrs . ($selfClose ? ' /' : '') . '>';
        }, $html) ?? $html;
    }
}