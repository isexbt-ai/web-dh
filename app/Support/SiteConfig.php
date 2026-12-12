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
        'shop_title', 'shop_intro', 'shop_promises',
        'shop_faq_enabled', 'shop_faq_title', 'shop_faq_kicker', 'shop_faq_items',
    ];

    /** 购买须知默认条目（每行「问题 | 答案」）。 */
    public const DEFAULT_SHOP_FAQ = "下单后怎么拿到文件？ | 付款后按商品页说明自助获取（网盘链接或提取码）。多数商品为自动发货，个别需要人工确认，通常十分钟内完成。\n链接失效了怎么办？ | 凭订单信息联系客服补链，补链不额外收费。购买后建议先把文件转存到自己的网盘。\n资料会不会更新？ | 标有「持续更新」的商品，更新内容会追加到同一链接，无需重复购买。\n可以退换吗？ | 数字内容一经发出不支持无理由退款；若文件损坏或与描述不符，可换新或退款。";

    /**
     * 把「每行 问题 | 答案」的文本解析成条目数组；没有分隔符时整行当问题。
     *
     * @return list<array{q: string, a: string}>
     */
    public static function parseFaq(string $raw): array
    {
        $items = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $pos = mb_strpos($line, '|');
            if ($pos === false) {
                $q = $line;
                $a = '';
            } else {
                $q = trim(mb_substr($line, 0, $pos));
                $a = trim(mb_substr($line, $pos + 1));
            }
            if ($q === '' && $a === '') {
                continue;
            }
            $items[] = ['q' => $q, 'a' => $a];
        }
        return $items;
    }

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
            'shop_title' => '数字商店',
            'shop_intro' => '每一份资料都亲手整理过，下单后按说明自助获取。',
            'shop_promises' => '自动发货,持续更新,失效补链',
            'shop_faq_enabled' => '1',
            'shop_faq_title' => '购买须知',
            'shop_faq_kicker' => 'BEFORE YOU BUY',
            'shop_faq_items' => self::DEFAULT_SHOP_FAQ,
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
