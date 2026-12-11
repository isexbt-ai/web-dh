<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 前台可配置文案键与默认值（后台「站点配置」与 save 白名单共用，避免两处漂移）。
 */
final class SiteConfig
{
    public const KEYS = [
        'site_title', 'site_subtitle', 'site_description', 'site_keywords',
        'site_tagline', 'site_motto',
        'site_bg_image', 'site_bg_overlay',
        'guestbook_enabled', 'guestbook_title', 'guestbook_subtitle', 'guestbook_notice',
        'home_gallery_title', 'home_gallery_count', 'home_links_title',
        'home_sections_order', 'home_shop_enabled', 'home_articles_enabled', 'home_showcase_enabled',
        'home_shop_title',
    ];

    /** 首页可排序板块（固定顺序之外的三个），键 => 中文名。 */
    public const HOME_SECTIONS = [
        'shop' => '商城',
        'articles' => '文章',
        'showcase' => '相册',
    ];

    /**
     * 键 => 默认值；站点基础信息回退到 config/seo.php。
     */
    public static function defaults(): array
    {
        return [
            'site_title' => (string) config('seo.site_title', '美女导航'),
            'site_subtitle' => '',
            'site_description' => (string) config('seo.site_description', ''),
            'site_keywords' => (string) config('seo.site_keywords', ''),
            'site_tagline' => 'PERSONAL ATLAS',
            'site_motto' => 'Stay curious. Move slowly.',
            'site_bg_image' => '',
            'site_bg_overlay' => '35',
            'guestbook_enabled' => '1',
            'guestbook_title' => '留言',
            'guestbook_subtitle' => '你的话，会停在这页纸上。',
            'guestbook_notice' => '不需要署名，也不需要理由。',
            'home_gallery_title' => '此刻，想记住的风景',
            'home_gallery_count' => '3',
            'home_links_title' => '常用入口',
            'home_sections_order' => 'shop,articles,showcase',
            'home_shop_enabled' => '1',
            'home_articles_enabled' => '1',
            'home_showcase_enabled' => '1',
            'home_shop_title' => '在售资料',
        ];
    }

    /**
     * 规整首页板块顺序：只保留合法键、去重，缺失的按默认顺序补在末尾。
     */
    public static function normalizeSectionOrder(string $raw): array
    {
        $allowed = array_keys(self::HOME_SECTIONS);
        $order = [];
        foreach (explode(',', $raw) as $key) {
            $key = trim($key);
            if (in_array($key, $allowed, true) && !in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        foreach ($allowed as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        return $order;
    }
}
