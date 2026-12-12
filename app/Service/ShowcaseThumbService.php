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
     * 首页画廊图片地址：优先本地缩略图，其次本地原图；视频则用首帧封面；
     * 都没有则返回空串（跳过该条）。
     */
    public function homeImage(array $item): string
    {
        $source = $this->resolveLocalSource($item);
        if ($source === null) {
            return $this->videoPoster($item);
        }
        $thumb = ThumbnailService::path($source, self::THUMB_DIR);
        if (is_file($thumb)) {
            return ThumbnailService::url($thumb);
        }
        return ThumbnailService::url($source);
    }

    /**
     * 视频封面：取首帧生成 JPEG，落在 uploads/showcase/home/，按视频文件名缓存。
     * 服务器没有 ffmpeg 或抽帧失败时返回空串。
     */
    public function videoPoster(array $item): string
    {
        if ((string) ($item['media_type'] ?? 'image') !== 'video') {
            return '';
        }
        $video = $this->remoteVideoSource((string) ($item['video_url'] ?? ''));
        if ($video === null) {
            return '';
        }

        $out = $this->posterPath($video);
        if (is_file($out) && filesize($out) > 0) {
            return ThumbnailService::url($out);
        }

        return $this->extractFrame($video, $out) ? ThumbnailService::url($out) : '';
    }

    /**
     * 视频来源：站内文件给本地路径，外链（R2/自建 CDN）直接给 URL，
     * 让 ffmpeg 用 HTTP Range 只读取需要的片段。
     */
    private function remoteVideoSource(string $raw): ?string
    {
        $local = $this->localVideoPath($raw);
        if ($local !== null) {
            return $local;
        }
        if (preg_match('#^https?://#i', $raw) && preg_match('#\.(mp4|webm|ogv|mov|m4v|mkv)(\?|$)#i', $raw)) {
            return $raw;
        }
        return null;
    }

    /** 视频封面缓存路径（按来源地址哈希，源不变则复用）。 */
    private function posterPath(string $video): string
    {
        $name = 'video-' . substr(md5($video), 0, 12) . '.jpg';
        return base_path(self::THUMB_DIR . '/' . $name);
    }

    /** ffmpeg 可执行文件路径；找不到返回 null。 */
    private function ffmpegBinary(): ?string
    {
        $configured = trim((string) config('app.ffmpeg_path', ''));
        if ($configured !== '' && is_file($configured) && is_executable($configured)) {
            return $configured;
        }
        // 随项目携带的静态 ffmpeg（tools/fetch_ffmpeg.sh 安装到这里，不入 git）
        $bundled = base_path('tools/bin/ffmpeg');
        if (is_file($bundled) && is_executable($bundled)) {
            return $bundled;
        }
        foreach (['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/bin/ffmpeg'] as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }
        $found = trim((string) @shell_exec('command -v ffmpeg 2>/dev/null'));
        return $found !== '' ? $found : null;
    }

    /** 抽首帧：依次尝试 1s / 0.3s / 0s，避免纯黑开场帧。外链先落临时文件再抽。 */
    private function extractFrame(string $video, string $out): bool
    {
        $bin = $this->ffmpegBinary();
        if ($bin === null) {
            return false;
        }
        if (!is_dir(dirname($out))) {
            @mkdir(dirname($out), 0755, true);
        }

        $temp = '';
        if (preg_match('#^https?://#i', $video)) {
            $temp = $this->downloadToTemp($video);
            if ($temp === '') {
                return false;
            }
            $video = $temp;
        }

        try {
            foreach (['1', '0.3', '0'] as $seek) {
                $cmd = sprintf(
                    '%s -nostdin -y -ss %s -i %s -frames:v 1 -vf "scale=1280:-2" -q:v 3 %s 2>/dev/null',
                    escapeshellarg($bin),
                    escapeshellarg($seek),
                    escapeshellarg($video),
                    escapeshellarg($out)
                );
                @exec($cmd, $lines, $code);
                if (is_file($out) && filesize($out) > 4096) {
                    return true;
                }
            }
            return false;
        } finally {
            if ($temp !== '') {
                @unlink($temp);
            }
        }
    }

    /**
     * 把外链视频下载到临时文件：静态 ffmpeg 在本机处理 https 会崩，
     * 所以交给 PHP 下载后再本地抽帧。上限 200MB、超时 60s。
     */
    private function downloadToTemp(string $url): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'vid');
        if ($tmp === false) {
            return '';
        }
        $maxBytes = 200 * 1024 * 1024;

        if (function_exists('curl_init')) {
            $fp = @fopen($tmp, 'wb');
            if ($fp === false) {
                @unlink($tmp);
                return '';
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_FILE => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_FAILONERROR => true,
                CURLOPT_MAXFILESIZE => $maxBytes,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $ok = @curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);
            if ($ok === false || $code >= 400 || (filesize($tmp) ?: 0) < 4096) {
                @unlink($tmp);
                return '';
            }
            return $tmp;
        }

        $ctx = stream_context_create(['http' => ['timeout' => 60, 'follow_location' => 1]]);
        $data = @file_get_contents($url, false, $ctx, 0, $maxBytes);
        if ($data === false || strlen($data) < 4096) {
            @unlink($tmp);
            return '';
        }
        @file_put_contents($tmp, $data);
        return $tmp;
    }

    /** 视频地址 → 本地绝对路径（仅站内文件）。 */
    private function localVideoPath(string $raw): ?string
    {
        $local = $this->localPath($raw);
        if ($local !== null && is_file($local)) {
            return $local;
        }
        return null;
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