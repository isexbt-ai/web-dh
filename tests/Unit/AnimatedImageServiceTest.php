<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\AnimatedImageService;
use PHPUnit\Framework\TestCase;

/**
 * 动图识别测试：卡片的 GIF / 动态 WebP / APNG 不能生成静态缩略图。
 */
final class AnimatedImageServiceTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir() . '/animated_test_' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tmpDir);
        parent::tearDown();
    }

    private function write(string $name, string $bytes): string
    {
        $path = $this->tmpDir . '/' . $name;
        file_put_contents($path, $bytes);
        return $path;
    }

    public function testMissingFileIsNotAnimated(): void
    {
        self::assertFalse(AnimatedImageService::isAnimated($this->tmpDir . '/nope.gif'));
    }

    public function testGifIsTreatedAsAnimated(): void
    {
        $path = $this->write('a.gif', 'GIF89a');
        self::assertTrue(AnimatedImageService::isAnimated($path));
    }

    public function testStaticPngIsNotAnimated(): void
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        self::assertFalse(AnimatedImageService::isAnimated($this->write('a.png', (string) $png)));
    }

    public function testApngIsDetected(): void
    {
        $head = "\x89PNG\r\n\x1a\n" . pack('N', 8) . 'acTL' . pack('N', 2) . pack('N', 0);
        self::assertTrue(AnimatedImageService::isAnimated($this->write('a.png', $head)));
    }

    public function testStaticWebpIsNotAnimated(): void
    {
        $head = 'RIFF' . pack('V', 20) . 'WEBP' . 'VP8 ' . pack('V', 4) . 'data';
        self::assertFalse(AnimatedImageService::isAnimated($this->write('a.webp', $head)));
    }

    public function testAnimatedWebpIsDetected(): void
    {
        $head = 'RIFF' . pack('V', 40) . 'WEBP' . 'VP8X' . pack('V', 10)
            . str_repeat("\0", 10) . 'ANIM' . pack('V', 6) . str_repeat("\0", 6)
            . 'ANMF' . pack('V', 0);
        self::assertTrue(AnimatedImageService::isAnimated($this->write('a.webp', $head)));
    }
}