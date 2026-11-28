<?php

declare(strict_types=1);

namespace App\Service;

/**
 * 文章列表缩略图：列表主推图用本地小图，详情页仍使用 R2/原封面。
 * R2 地址会尝试 uploads/articles/{basename}（上传时本地原件会保留）。
 */
final class ArticleThumbService
{
    private const THUMB_DIR = 'uploads/articles/home';
    private const MAX_WIDTH = 800;

    /** 文章列表缩略图 URL；没有本地源时返回空串（模板回退到封面原图）。 */
    public function thumb(array $article): string
    {
        $source = $this->localSource((string) ($article['cover_image'] ?? ''));
        if ($source === null) {
            return '';
        }
        $thumb = ThumbnailService::path($source, self::THUMB_DIR);
        return is_file($thumb) ? ThumbnailService::url($thumb) : '';
    }

    /** 生成缩略图，返回 URL；无本地源返回 null。 */
    public function build(array $article): ?string
    {
        $source = $this->localSource((string) ($article['cover_image'] ?? ''));
        return $source === null ? null : ThumbnailService::generate($source, self::THUMB_DIR, self::MAX_WIDTH);
    }

    private function localSource(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $raw)) {
            $base = basename((string) parse_url($raw, PHP_URL_PATH));
            if ($base !== '') {
                $candidate = base_path('uploads/articles/' . $base);
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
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