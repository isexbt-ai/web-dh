<?php

declare(strict_types=1);

namespace App\Service;

/**
 * 本地图片缩略图生成（GD，WebP 优先，失败回退 JPEG）。
 * 只处理站内本地文件；外链/R2 地址不在这里下载。
 */
final class ThumbnailService
{
    /**
     * 缩略图绝对路径：按源文件名命名，放在指定目录。
     */
    public static function path(string $source, string $thumbDir): string
    {
        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        return base_path($thumbDir . '/' . pathinfo($source, PATHINFO_FILENAME) . '.' . $ext);
    }

    /**
     * 生成缩略图并返回可访问 URL；已存在直接复用。GD 不可用/文件损坏返回 null。
     */
    public static function generate(string $source, string $thumbDir, int $maxWidth = 800): ?string
    {
        if (!is_file($source) || !function_exists('imagecreatefromstring')) {
            return null;
        }

        $thumb = self::path($source, $thumbDir);
        if (is_file($thumb)) {
            return self::url($thumb);
        }

        $data = @file_get_contents($source);
        if ($data === false || $data === '') {
            return null;
        }
        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width <= 0 || $height <= 0) {
            imagedestroy($image);
            return null;
        }

        $targetWidth = min($maxWidth, $width);
        $targetHeight = max(1, (int) round($height * $targetWidth / $width));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($canvas === false) {
            imagedestroy($image);
            return null;
        }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($image);

        if (!is_dir(dirname($thumb))) {
            @mkdir(dirname($thumb), 0755, true);
        }

        $ok = function_exists('imagewebp')
            ? @imagewebp($canvas, $thumb, 82)
            : @imagejpeg($canvas, $thumb, 85);
        imagedestroy($canvas);

        return $ok ? self::url($thumb) : null;
    }

    /** 本地绝对路径 → 可访问 URL。 */
    public static function url(string $absolute): string
    {
        $public = public_path();
        if (str_starts_with($absolute, $public . '/')) {
            return '/' . ltrim(substr($absolute, strlen($public)), '/');
        }
        $base = base_path();
        if (str_starts_with($absolute, $base . '/')) {
            return '/' . ltrim(substr($absolute, strlen($base)), '/');
        }
        return '';
    }
}