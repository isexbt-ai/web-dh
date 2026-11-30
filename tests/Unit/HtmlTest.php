<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Html;
use PHPUnit\Framework\TestCase;

/**
 * 富文本 HTML 工具测试：写入净化与前台渲染。
 *
 * 正文在详情页按原始 HTML 输出（保留排版），因此写入前必须阻断可执行内容。
 * 当前生产正文已含 1 篇带内联事件处理器的内容，此防线不可缺失。
 */
final class HtmlTest extends TestCase
{
    public function testRemovesScriptTags(): void
    {
        $html = '<p>正文</p><script>alert(1)</script><p>尾部</p>';
        $out = Html::sanitize($html);

        self::assertStringNotContainsString('<script', $out);
        self::assertStringNotContainsString('alert(1)', $out);
        self::assertStringContainsString('<p>正文</p>', $out, '正常内容应保留');
        self::assertStringContainsString('<p>尾部</p>', $out);
    }

    public function testKeepsInlineEventHandlersForLegitInteraction(): void
    {
        // 网盘付费下载链接依赖 onclick 改写 href，不能剥离
        $html = '<a href="https://x.com/a.php" onclick="pay(this.href)">下载</a>';
        $out = Html::sanitize($html);

        self::assertStringContainsString('onclick', $out, '正常交互的 onclick 应保留');
        self::assertStringContainsString('下载', $out);
    }

    public function testRemovesJavascriptProtocol(): void
    {
        $html = '<a href="javascript:alert(1)">点我</a><img src="data:text/html,x">'
            . '<a href=javascript:alert(2)>无引号</a>';
        $out = Html::sanitize($html);

        self::assertStringNotContainsString('javascript:', $out);
        self::assertStringNotContainsString('data:text/html', $out);
        self::assertStringContainsString('点我', $out);
    }

    public function testRemovesEmbedTags(): void
    {
        $html = '<iframe src="https://evil.com"></iframe><object data="x"></object><p>正文</p>';
        $out = Html::sanitize($html);

        self::assertStringNotContainsString('<iframe', $out);
        self::assertStringNotContainsString('<object', $out);
        self::assertStringContainsString('<p>正文</p>', $out);
    }

    /** 排版用 HTML 必须原样保留（不能把正文转义成纯文本）。 */
    public function testKeepsFormattingHtml(): void
    {
        $html = '<h2>资源信息</h2><p><strong>内容名称：</strong>示例</p>'
            . '<img src="https://article.91db.cc/articles/a.jpg" alt="图">'
            . '<p>换行<br>测试</p>';
        $out = Html::sanitize($html);

        self::assertStringContainsString('<h2>资源信息</h2>', $out);
        self::assertStringContainsString('<strong>内容名称：</strong>', $out);
        self::assertStringContainsString('src="https://article.91db.cc/articles/a.jpg"', $out);
        self::assertStringContainsString('<br>', $out);
    }

    /** 前台渲染时为图片补齐 alt 与懒加载，兼容自闭合写法。 */
    public function testNormalizesImageAttributes(): void
    {
        $out = Html::toHtml('<p><img src="/a.jpg"><img src="/b.jpg" /></p>');
        self::assertStringContainsString('alt=""', $out);
        self::assertStringContainsString('loading="lazy"', $out);
        self::assertStringContainsString('<img src="/b.jpg" alt="" loading="lazy" />', $out);
    }

    /** 无 src 或伪协议图片在渲染时直接移除，避免破图/注入。 */
    public function testToHtmlRemovesUnsafeImages(): void
    {
        $out = Html::toHtml('<p>文字</p><img src="javascript:alert(1)"><img>');
        self::assertStringNotContainsString('<img', $out);
        self::assertStringContainsString('<p>文字</p>', $out);
    }

    public function testEmptyInputReturnsEmpty(): void
    {
        self::assertSame('', Html::sanitize(''));
        self::assertSame('', Html::toHtml(''));
    }

    /** HTML 正文走净化后原样输出。 */
    public function testToHtmlSanitizesHtmlContent(): void
    {
        $out = Html::toHtml('<p>正文</p><script>alert(1)</script>');

        self::assertStringContainsString('<p>正文</p>', $out);
        self::assertStringNotContainsString('<script', $out);
    }

    /** 旧纯文本内容必须转义后保留换行。 */
    public function testToHtmlEscapesLegacyPlainText(): void
    {
        $out = Html::toHtml("第一行\n第二行 < 3");

        self::assertStringContainsString('第一行<br', $out);
        self::assertStringContainsString('&lt; 3', $out);
    }

    /** 旧 ![图](url) 标记转换为带 alt/懒加载的图片。 */
    public function testToHtmlConvertsLegacyImageMarkers(): void
    {
        $out = Html::toHtml("说明\n![封面](/uploads/a.jpg?x=1&y=2)");

        self::assertStringContainsString(
            '<img src="/uploads/a.jpg?x=1&amp;y=2" alt="封面" loading="lazy">',
            $out
        );
    }

    /** 旧标记中的伪协议图片必须拒绝。 */
    public function testToHtmlRejectsUnsafeLegacyImage(): void
    {
        $out = Html::toHtml('![x](javascript:alert(1))');

        self::assertStringNotContainsString('<img', $out);
        self::assertStringNotContainsString('javascript:', $out);
    }
}