<?php

declare(strict_types=1);

namespace App\Service;

/**
 * 动图识别：判断本地图片是否为多帧动画（GIF / 动态 WebP / APNG）。
 *
 * 动图不能走静态缩略图，否则列表里只会显示第一帧；
 * 这里只读文件头部，避免每次渲染都加载整张大图。
 */
final class AnimatedImageService
{
    private const HEADER_BYTES = 65536;

    /**
     * 是否为动态图片。
     *
     * GIF 统一按动图处理（静态 GIF 直接用原图，代价可控）；
     * 动态 WebP 的 ANIM/ANMF、APNG 的 acTL 块都位于文件头部。
     */
    public static function isAnimated(string $source): bool
    {
        if (!is_file($source)) {
            return false;
        }

        $ext = strtolower((string) pathinfo($source, PATHINFO_EXTENSION));
        if ($ext === 'gif') {
            return true;
        }
        if ($ext !== 'webp' && $ext !== 'png') {
            return false;
        }

        $head = self::readHead($source);
        if ($head === '') {
            return false;
        }

        if ($ext === 'webp') {
            return str_starts_with($head, 'RIFF')
                && str_contains(substr($head, 0, 12), 'WEBP')
                && str_contains($head, 'ANIM')
                && str_contains($head, 'ANMF');
        }

        return str_starts_with($head, "\x89PNG\r\n\x1a\n") && str_contains($head, 'acTL');
    }

    /** 读取文件头部；失败返回空串。 */
    private static function readHead(string $source): string
    {
        $fp = @fopen($source, 'rb');
        if ($fp === false) {
            return '';
        }
        $head = (string) fread($fp, self::HEADER_BYTES);
        fclose($fp);
        return $head;
    }
}