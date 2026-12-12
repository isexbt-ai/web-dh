<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Ad;
use App\Model\Article;
use App\Model\Card;
use App\Model\Category;
use App\Model\Notice;
use App\Model\Product;
use App\Model\Showcase;
use App\Service\ArticleThumbService;
use App\Service\CacheService;
use App\Service\CardThumbService;
use App\Service\ShowcaseThumbService;
use App\Service\SeoService;
use App\Service\SettingService;
use App\Service\View;
use App\Support\SiteConfig;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 首页控制器：轮播 + 分类卡片（一次查询分组，无 N+1）+ 相册 + 热门文章 + 公告。
 * 整页文件缓存 5 分钟，后台写操作时失效；文章阅读计数不触发缓存失效。
 */
final class HomeController
{
    public function __construct(
        private View $view,
        private SeoService $seo,
        private SettingService $settings,
        private Ad $adModel,
        private Category $categoryModel,
        private Card $cardModel,
        private CardThumbService $cardThumbs,
        private Notice $noticeModel,
        private Showcase $showcaseModel,
        private ShowcaseThumbService $showcaseThumbs,
        private Article $articleModel,
        private ArticleThumbService $articleThumbs,
        private Product $productModel,
        private CacheService $cache
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $cacheKey = 'page_home';
        $cached = $this->cache->get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            $response->getBody()->write($cached);
            return $response;
        }

        $siteTitle = $this->seo->siteTitle();
        $siteSubtitle = $this->settings->get('site_subtitle', (string) config('seo.site_description'));

        $categories = $this->categoryModel->getAll(true);

        // 一次取全部启用卡片，按分类分组（消除循环查库）
        $cardsByCategory = [];
        foreach ($this->cardModel->getAllActive() as $card) {
            $card['thumb'] = $this->cardThumbs->thumb($card);
            $cardsByCategory[(int) $card['category_id']][] = $card;
        }
        $categoryCards = [];
        foreach ($categories as $cat) {
            $cards = $cardsByCategory[(int) $cat['id']] ?? [];
            // 空分类不出现在首页筛选条上（新建但还没加卡片的分类会先隐藏）
            if ($cards === []) {
                continue;
            }
            $categoryCards[] = [
                'id' => (int) $cat['id'],
                'name' => (string) $cat['name'],
                'cards' => $cards,
            ];
        }

        // 结构化数据：站点 + 卡片 ItemList
        $jsonld = [$this->seo->webSiteSchema()];
        $cardItems = [];
        foreach ($categoryCards as $cat) {
            foreach ($cat['cards'] as $card) {
                $cardItems[] = ['name' => $card['title'], 'url' => $this->seo->canonical('/card/' . (int) $card['id'] . '.html')];
            }
        }
        if ($cardItems !== []) {
            $jsonld[] = $this->seo->itemListSchema($cardItems, '精选导航');
        }

        $ads = $this->adModel->getAll(true);

        // 首页画廊取「效果展示」中带本地图的前 N 项（双列等宽网格展示）。
        // 首页只使用本地缩略图/本地原图，绝不回落到 R2；相册页才使用 R2。
        $galleryCount = max(0, min(3, (int) $this->settings->get('home_gallery_count', '3')));
        $showcaseItems = [];
        if ($galleryCount > 0) {
            foreach ($this->showcaseModel->getAll(true) as $item) {
                $homeImage = $this->showcaseThumbs->homeImage($item);
                if ($homeImage === '') {
                    continue;
                }
                $item['image_url'] = $homeImage;
                $showcaseItems[] = $item;
                if (count($showcaseItems) >= $galleryCount) {
                    break;
                }
            }
        }

        // 首页热门文章：点击最多的前 3 篇；封面缺省时摘正文第一张图
        $topArticles = [];
        foreach ($this->articleModel->topClicked(3) as $article) {
            $cover = trim((string) ($article['cover_image'] ?? ''));
            if ($cover === '') {
                $cover = $this->firstArticleImage((string) ($article['content'] ?? ''));
            }
            $thumb = $cover !== '' ? $this->articleThumbs->thumb(['cover_image' => $cover]) : '';
            $article['thumb'] = $thumb !== '' ? $thumb : image_url($cover);
            unset($article['content']);
            $topArticles[] = $article;
        }

        $og = [];
        if ($showcaseItems !== [] && ($showcaseItems[0]['image_url'] ?? '') !== '') {
            $og['og:image'] = $this->seo->canonical((string) $showcaseItems[0]['image_url']);
        }

        // 首页板块顺序与显隐：搜索 / 展示区域 / 常用入口 固定，其余三项可调
        $sectionOrder = SiteConfig::normalizeSectionOrder((string) $this->settings->get('home_sections_order', 'shop,articles,showcase'));
        $sectionFlags = [];
        foreach (array_keys(SiteConfig::HOME_SECTIONS) as $key) {
            $sectionFlags[$key] = $this->settings->get('home_' . $key . '_enabled', '1') === '1';
        }

        // 商城精选：前 4 件在售商品（首页只做橱窗，不做全量列表）
        $homeShopProducts = [];
        $productTotal = 0;
        if ($sectionFlags['shop']) {
            $productTotal = $this->productModel->countActive();
            $homeShopProducts = $this->productModel->getAllActive('new');
            if (count($homeShopProducts) > 4) {
                $homeShopProducts = array_slice($homeShopProducts, 0, 4);
            }
        }

        $seo = $this->seo->page($siteTitle, $this->seo->siteDescription(), '/', $og, $jsonld);
        $data = array_merge($seo, [
            'siteTitle' => $siteTitle,
            'siteSubtitle' => $siteSubtitle,
            'homeGalleryCount' => $galleryCount,
            'homeGalleryTitle' => $this->settings->get('home_gallery_title', '此刻，想记住的风景'),
            'homeLinksTitle' => $this->settings->get('home_links_title', '常用入口'),
            'homeSectionOrder' => $sectionOrder,
            'homeSectionFlags' => $sectionFlags,
            'homeShopTitle' => $this->settings->get('home_shop_title', '在售资料'),
            'homeShopProducts' => $homeShopProducts,
            'homeShopTotal' => $productTotal,
            'categories' => $categories,
            'categoryCards' => $categoryCards,
            'ads' => $ads,
            'showcases' => $showcaseItems,
            'topArticles' => $topArticles,
            'preloadImage' => $showcaseItems[0]['image_url'] ?? '',
            'notices' => $this->noticeModel->getAll(true),
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]);

        $data['content'] = $this->view->partial('front/home', $data);
        $html = $this->view->partial('layouts/front', $data);
        $this->cache->set($cacheKey, $html, (int) config('app.cache_ttl', 300));

        $response->getBody()->write($html);
        return $response;
    }

    /** 从文章正文 HTML 取第一张安全图片，作为首页缩略图兜底。 */
    private function firstArticleImage(string $html): string
    {
        if ($html === '' || !preg_match('/<img\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/is', $html, $m)) {
            return '';
        }
        $src = html_entity_decode(trim($m[2]), ENT_QUOTES, 'UTF-8');
        if ($src === '' || preg_match('/^\s*(javascript|data|vbscript|about|chrome):/i', $src)) {
            return '';
        }
        return $src;
    }
}
