<?php

declare(strict_types=1);

namespace App\Service;

/**
 * 入口卡片缩略图：列表/搜索用 800px 本地缩略图，详情页仍用原图。
 * 卡片图未上传到 R2，这里只处理本地 uploads/assets 文件。
 * 动图（GIF/动态 WebP/APNG）跳过缩略图，模板回退原图以保留动画。
 */
final class CardThumbService
{
    private const THUMB_DIR = 'uploads/cards/home';
    private const MAX_WIDTH = 800;

    /**
     * 卡片缩略图 URL；没有本地缩略图时返回空串（模板回退到原图）。
     */
    public function thumb(array $card): string
    {
        $source = $this->localSource((string) ($card['image'] ?? ''));
        if ($source === null || AnimatedImageService::isAnimated($source)) {
            return '';
        }
        $thumb = ThumbnailService::path($source, self::THUMB_DIR);
        return is_file($thumb) ? ThumbnailService::url($thumb) : '';
    }

    /**
     * 为一条卡片数据生成缩略图，返回可访问 URL；无本地源/GD 不可用返回 null。
     */
    public function build(array $card): ?string
    {
        $source = $this->localSource((string) ($card['image'] ?? ''));
        if ($source === null) {
            return null;
        }
        return $this->generateFromPath($source);
    }

    /** 从本地图片生成卡片缩略图（动图跳过，已存在则直接复用）。 */
    public function generateFromPath(string $source): ?string
    {
        if (AnimatedImageService::isAnimated($source)) {
            return null;
        }
        return ThumbnailService::generate($source, self::THUMB_DIR, self::MAX_WIDTH);
    }

    /** 站内绝对路径 → 本地绝对路径；外链返回 null。 */
    private function localSource(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || preg_match('#^https?://#i', $raw)) {
            return null;
        }
        $path = ltrim($raw, '/');
        if (str_starts_with($path, 'uploads/')) {
            $local = base_path($path);
            return is_file($local) ? $local : null;
        }
        if (str_starts_with($path, 'assets/')) {
            $local = public_path($path);
            return is_file($local) ? $local : null;
        }
        return null;
    }
}