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
        'about_bio', 'about_status', 'about_location',
        'about_quote_en', 'about_quote_cn', 'about_sign',
        'site_privacy_note',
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
            'about_bio' => '',
            'about_status' => '',
            'about_location' => '网络的一角',
            'about_quote_en' => "Stay curious.\nMove slowly.",
            'about_quote_cn' => '保持好奇，慢慢走。',
            'about_sign' => 'Made with quiet mornings.',
            'site_privacy_note' => '本站会记录访问 IP 与浏览器信息，仅用于访问统计与留言审核。',
        ];
    }
}