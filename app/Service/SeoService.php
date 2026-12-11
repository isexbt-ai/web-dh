<?php

declare(strict_types=1);

namespace App\Service;

/**
 * SEO 服务：统一生成页面 title/description/canonical/OpenGraph/JSON-LD，
 * 站点名/描述从 site_config 读取（回退 config/seo.php 默认值）。
 */
final class SeoService
{
    private string $domain;

    public function __construct(private SettingService $settings)
    {
        $this->domain = rtrim((string) config('seo.domain', ''), '/');
    }

    /** 完整站点基址，如 https://dh.xlbk.blog。 */
    public function baseUrl(): string
    {
        $scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
        return $scheme . '://' . $this->domain;
    }

    public function siteTitle(): string
    {
        return $this->settings->get('site_title', (string) config('seo.site_title', '美女导航'));
    }

    public function siteDescription(): string
    {
        return $this->settings->get('site_description', (string) config('seo.site_description', ''));
    }

    /** 拼装规范链接（带域名）。 */
    public function canonical(string $path = '/'): string
    {
        return $this->baseUrl() . '/' . ltrim($path, '/');
    }

    /**
     * 生成页面 SEO 数据包（与 front 布局变量对齐）。
     *
     * @param array{title?: string, description?: string, image?: string, type?: string} $extraOg 追加 OG 字段
     * @param array<int, array<string, mixed>> $jsonld JSON-LD 块
     * @return array{title: string, description: string, canonical: string, og: array<string, string>, jsonld: array}
     */
    public function page(string $pageTitle, string $desc = '', string $path = '/', array $extraOg = [], array $jsonld = []): array
    {
        $siteTitle = $this->siteTitle();
        $fullTitle = $pageTitle === '' || $pageTitle === $siteTitle ? $siteTitle : $pageTitle . ' - ' . $siteTitle;
        $siteDesc = $desc !== '' ? $desc : $this->siteDescription();
        $canonical = $this->canonical($path);

        $og = array_merge([
            'og:title' => $fullTitle,
            'og:description' => $siteDesc,
            'og:image' => $this->baseUrl() . (string) config('seo.og_image', '/assets/images/logo.png'),
            'og:type' => 'website',
            'og:url' => $canonical,
            'og:site_name' => $siteTitle,
            'og:locale' => 'zh_CN',
        ], $extraOg);

        return [
            'title' => $fullTitle,
            'description' => $siteDesc,
            'canonical' => $canonical,
            'og' => $og,
            'jsonld' => $jsonld,
            'bgImage' => $this->settings->get('site_bg_image', ''),
            'bgOverlay' => $this->settings->get('site_bg_overlay', '35'),
            // 全站共用文案：所有控制器 array_merge($seo, ...) 后布局都能直接使用
            'siteTitle' => $siteTitle,
            'siteSubtitle' => $this->settings->get('site_subtitle', ''),
            'siteTagline' => $this->settings->get('site_tagline', 'PERSONAL ATLAS'),
            'siteMotto' => $this->settings->get('site_motto', 'Stay curious. Move slowly.'),
            'siteKeywords' => $this->settings->get('site_keywords', (string) config('seo.site_keywords', '')),
        ];
    }

    /** 网站级 JSON-LD（WebSite schema，含 SearchAction）。 */
    public function webSiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->siteTitle(),
            'url' => $this->baseUrl() . '/',
            'description' => $this->siteDescription(),
        ];
    }

    /** ItemList 列表 JSON-LD。 */
    public function itemListSchema(array $items, string $name = '精选导航'): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $name,
            'itemListElement' => array_values(array_map(
                static fn (array $it, int $i): array => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => (string) $it['name'],
                    'url' => (string) $it['url'],
                ],
                $items,
                array_keys($items)
            )),
        ];
    }

    /** 面包屑 JSON-LD。 */
    public function breadcrumbSchema(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_map(
                static fn (array $c, int $i): array => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => (string) $c['name'],
                    'item' => (string) $c['url'],
                ],
                $crumbs,
                array_keys($crumbs)
            )),
        ];
    }

    /** WebPage JSON-LD：详情页通用（关联站点 + 标题描述）。 */
    public function webPageSchema(string $name, string $description, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => $this->siteTitle(),
                'url' => $this->baseUrl() . '/',
            ],
        ];
    }

    /** Article JSON-LD：文章详情页。 */
    public function articleSchema(array $article, string $url): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => (string) ($article['title'] ?? ''),
            'description' => (string) ($article['summary'] ?? ''),
            'url' => $url,
            'datePublished' => (string) ($article['created_at'] ?? ''),
            'dateModified' => (string) ($article['updated_at'] ?? $article['created_at'] ?? ''),
            'author' => [
                '@type' => 'Organization',
                'name' => $this->siteTitle(),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->siteTitle(),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $this->baseUrl() . (string) config('seo.og_image', '/assets/images/logo.png'),
                ],
            ],
        ];
        $image = (string) ($article['cover_image'] ?? '');
        if ($image !== '') {
            $schema['image'] = preg_match('/^https?:/i', $image) ? $image : $this->baseUrl() . '/' . ltrim($image, '/');
        }
        if (!empty($article['keywords'])) {
            $schema['keywords'] = (string) $article['keywords'];
        }
        return $schema;
    }

    /** Product JSON-LD：商品详情页（价格缺失时退化为可询价）。 */
    public function productSchema(array $product, string $url): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string) ($product['title'] ?? ''),
            'description' => (string) ($product['summary'] ?? ''),
            'url' => $url,
            'brand' => [
                '@type' => 'Brand',
                'name' => $this->siteTitle(),
            ],
        ];

        $cover = (string) ($product['cover'] ?? '');
        if ($cover !== '') {
            $schema['image'] = preg_match('/^https?:/i', $cover) ? $cover : $this->baseUrl() . '/' . ltrim($cover, '/');
        }

        $price = trim((string) ($product['price'] ?? ''));
        if ($price !== '' && is_numeric($price)) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => (string) (0 + (float) $price),
                'priceCurrency' => 'CNY',
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ];
        }

        return $schema;
    }

    /** CollectionPage JSON-LD：分类聚合页。 */
    public function collectionSchema(string $name, string $url, string $description = ''): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => $this->siteTitle(),
                'url' => $this->baseUrl() . '/',
            ],
        ];
    }


}
