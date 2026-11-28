<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Ad;
use App\Model\Article;
use App\Model\Card;
use App\Model\Category;
use App\Model\Notice;
use App\Model\Showcase;
use App\Service\CacheService;
use App\Service\CardThumbService;
use App\Service\ShowcaseThumbService;
use App\Service\SeoService;
use App\Service\SettingService;
use App\Service\View;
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
            $categoryCards[] = [
                'id' => (int) $cat['id'],
                'name' => (string) $cat['name'],
                'cards' => $cardsByCategory[(int) $cat['id']] ?? [],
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

        // 首页热门文章：点击最多的前 3 篇；只取列表字段，不加载封面图
        $topArticles = $this->articleModel->topClicked(3);

        $og = [];
        if ($showcaseItems !== [] && ($showcaseItems[0]['image_url'] ?? '') !== '') {
            $og['og:image'] = $this->seo->canonical((string) $showcaseItems[0]['image_url']);
        }
        $seo = $this->seo->page($siteTitle, $this->seo->siteDescription(), '/', $og, $jsonld);
        $data = array_merge($seo, [
            'siteTitle' => $siteTitle,
            'siteSubtitle' => $siteSubtitle,
            'homeGalleryCount' => $galleryCount,
            'homeGalleryTitle' => $this->settings->get('home_gallery_title', '此刻，想记住的风景'),
            'homeLinksTitle' => $this->settings->get('home_links_title', '常用入口'),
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
}
