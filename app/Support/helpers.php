<?php

declare(strict_types=1);

use App\Support\Config;
use App\Support\Context;
use App\Support\Html;

if (!function_exists('e')) {
    /** HTML 转义输出。 */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('config')) {
    /** 读取点号路径配置。 */
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('ip')) {
    /** 当前请求 IP。 */
    function ip(): string
    {
        return Context::ip();
    }
}

if (!function_exists('asset')) {
    /**
     * 生成静态资源 URL：读取 public/assets/manifest.json，
     * 返回压缩产物 + 内容 hash 版本号；未构建时回退到未压缩源路径。
     */
    function asset(string $key): string
    {
        static $manifest = null;
        if ($manifest === null) {
            $file = dirname(__DIR__, 2) . '/public/assets/manifest.json';
            $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        }

        // 已构建：直接用 manifest 映射
        if (isset($manifest[$key])) {
            return $manifest[$key];
        }

        // 未构建：回退到已构建产物（无 hash 参数，浏览器按 URL 缓存）
        static $fallbacks = [
            'style.css' => '/assets/css/style.min.css',
            'main.js' => '/assets/js/main.min.js',
            'admin.css' => '/assets/css/admin.min.css',
            'admin.js' => '/assets/js/admin.min.js',
        ];
        return $fallbacks[$key] ?? '/' . $key;
    }
}

if (!function_exists('storage_path')) {
    /** 存储目录绝对路径。 */
    function storage_path(string $sub = ''): string
    {
        return dirname(__DIR__, 2) . '/storage' . ($sub !== '' ? '/' . $sub : '');
    }
}

if (!function_exists('base_path')) {
    /** 项目根目录绝对路径。 */
    function base_path(string $sub = ''): string
    {
        return dirname(__DIR__, 2) . ($sub !== '' ? '/' . $sub : '');
    }
}

if (!function_exists('public_path')) {
    /** Web 根目录绝对路径。 */
    function public_path(string $sub = ''): string
    {
        return dirname(__DIR__, 2) . '/public' . ($sub !== '' ? '/' . $sub : '');
    }
}

if (!function_exists('str_slug')) {
    /** 中文标题转 URL 友好 slug：保留字母数字，其余转短横线。 */
    function str_slug(string $text, int $max = 50): string
    {
        $text = trim($text);
        // 若含中文，回退为小写 ASCII + 截断（不强制拼音化）
        $slug = preg_replace('/[^a-zA-Z0-9]+/', '-', $text) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'item';
        }
        return substr(strtolower($slug), 0, $max);
    }
}

if (!function_exists('image_url')) {
    /**
     * 图片地址规范化：绝对 URL（http/data:/）/绝对路径（/开头）原样返回，
     * 相对路径（uploads/...）补 / 前缀，避免子页面相对解析错误。
     * 非 ASCII（如中文文件名）与空格统一转 %XX，避免部分浏览器按原始字节请求被 400。
     */
    function image_url(string $path): string
    {
        if ($path === '') {
            return '';
        }
        $path = preg_match('/^(https?:|data:|blob:|\/)/i', $path) ? $path : '/' . ltrim($path, '/');
        if (preg_match('/^(data|blob):/i', $path)) {
            return $path;
        }
        return preg_replace_callback(
            '/[\x80-\xFF\s]/',
            static fn (array $m): string => rawurlencode($m[0]),
            $path
        );
    }
}

if (!function_exists('price_label')) {
    /**
     * 价格展示：空值显示「咨询」，数字补 ¥ 并去掉多余小数，非数字原样输出。
     */
    function price_label(string $price): string
    {
        $price = trim($price);
        if ($price === '') {
            return '咨询';
        }
        if (!is_numeric($price)) {
            return $price;
        }
        $num = (float) $price;
        if ($num == 0) {
            return '免费';
        }
        $text = $num == (int) $num
            ? (string) (int) $num
            : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
        return '¥' . $text;
    }
}

if (!function_exists('rich_html')) {
    /** 富文本渲染：HTML 净化后输出，兼容旧的纯文本/![图](url) 内容。 */
    function rich_html(string $raw): string
    {
        return Html::toHtml($raw);
    }
}

if (!function_exists('bg_image_css')) {
    /**
     * 背景图地址转 CSS url() 值：仅允许 http(s) 绝对地址、绝对路径、
     * uploads 相对路径（自动补前导斜杠，避免子页面相对解析错误），
     * 其余一律拒绝；并剔除会破坏 CSS 解析的字符。
     * 返回空串表示不设置背景图。
     */
    function bg_image_css(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (stripos($path, 'uploads/') === 0) {
            $path = '/' . $path;
        }
        // 仅允许 http(s) 绝对地址或以单个 / 开头的站内绝对路径（拒绝协议相对地址 //host）
        if (!preg_match('#^(https?://|/(?!/))#i', $path)) {
            return '';
        }
        $path = str_replace(['"', "'", '(', ')', '\\', "\n", "\r", "\t", ' '], '', $path);
        // 中文文件名转 %XX，否则部分浏览器按原始字节请求会被网关注回 400
        $path = preg_replace_callback('/[\x80-\xFF]/', static fn (array $m): string => rawurlencode($m[0]), $path);
        return $path === '' ? '' : 'url("' . $path . '")';
    }
}
