<?php

declare(strict_types=1);

namespace App\Service;

/**
 * 展示位首页缩略图：首页画廊只使用本地文件，绝不回落到 R2；
 * 相册页继续使用 R2 原图。缩略图按源文件名生成，放在 uploads/showcase/home/。
 */
final class ShowcaseThumbService
{
    private const THUMB_DIR = 'uploads/showcase/home';
    private const MAX_WIDTH = 800;

    /**
     * 首页画廊图片地址：优先本地缩略图，其次本地原图；没有本地文件则返回空串（跳过该条）。
     */
    public function homeImage(array $item): string
    {
        $source = $this->resolveLocalSource($item);
        if ($source === null) {
            return '';
        }
        $thumb = ThumbnailService::path($source, self::THUMB_DIR);
        if (is_file($thumb)) {
            return ThumbnailService::url($thumb);
        }
        return ThumbnailService::url($source);
    }

    /**
     * 为一条展示数据生成首页缩略图，返回可访问 URL；没有本地源或 GD 不可用时返回 null。
     */
    public function build(array $item): ?string
    {
        $source = $this->resolveLocalSource($item);
        return $source === null ? null : $this->generateFromPath($source);
    }

    /** 从本地图片生成首页缩略图（已存在则直接复用）。 */
    public function generateFromPath(string $source): ?string
    {
        return ThumbnailService::generate($source, self::THUMB_DIR, self::MAX_WIDTH);
    }

    /**
     * 找到该展示项可用的本地图片：image / poster / imgbed_url 任一命中本地文件；
     * R2 地址会尝试 uploads/showcase/{basename}（上传时本地原件会保留）。
     */
    private function resolveLocalSource(array $item): ?string
    {
        foreach (['image', 'poster_url', 'imgbed_url'] as $field) {
            $raw = trim((string) ($item[$field] ?? ''));
            if ($raw === '') {
                continue;
            }
            $local = $this->localPath($raw);
            if ($local !== null && is_file($local)) {
                return $local;
            }
            if (preg_match('#^https?://#i', $raw)) {
                $base = basename((string) parse_url($raw, PHP_URL_PATH));
                if ($base !== '') {
                    $candidate = base_path('uploads/showcase/' . $base);
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }
        return null;
    }

    /** 站内绝对路径 → 本地绝对路径；外链返回 null。 */
    private function localPath(string $raw): ?string
    {
        if (preg_match('#^https?://#i', $raw)) {
            return null;
        }
        $path = ltrim($raw, '/');
        if (str_starts_with($path, 'uploads/')) {
            return base_path($path);
        }
        if (str_starts_with($path, 'assets/')) {
            return public_path($path);
        }
        return null;
    }
}