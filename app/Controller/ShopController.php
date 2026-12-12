<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use App\Model\ProductCategory;
use App\Service\SeoService;
use App\Service\SettingService;
use App\Service\View;
use App\Support\Html;
use App\Support\SiteConfig;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

/**
 * 商城前台：商品列表（分类筛选 + 排序）+ 商品详情。
 * 不落订单，购买跳转由商品自带的 buy_url 决定（站外成交）。
 */
final class ShopController
{
    private const SORTS = ['new', 'price', 'hot'];

    public function __construct(
        private View $view,
        private Product $productModel,
        private ProductCategory $categoryModel,
        private SeoService $seo,
        private SettingService $settings
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $query = $request->getQueryParams();
        $sort = (string) ($query['sort'] ?? 'new');
        if (!in_array($sort, self::SORTS, true)) {
            $sort = 'new';
        }
        $catId = max(0, (int) ($query['cat'] ?? 0));

        $categories = $this->categoryModel->getAll(true);
        $all = $this->productModel->getAllActive($sort);

        $counts = [];
        foreach ($all as $product) {
            $cid = (int) $product['category_id'];
            $counts[$cid] = ($counts[$cid] ?? 0) + 1;
        }

        $products = $catId > 0
            ? array_values(array_filter($all, static fn (array $p): bool => (int) $p['category_id'] === $catId))
            : $all;

        // 筛选与排序只改变呈现，canonical 统一指向 /shop，避免重复收录
        $path = '/shop';

        $og = [];
        $firstCover = image_url((string) ($all[0]['cover'] ?? ''));
        if ($firstCover !== '') {
            $og['og:image'] = preg_match('/^https?:/i', $firstCover)
                ? $firstCover
                : $this->seo->canonical($firstCover);
        }

        $shopTitle = trim((string) $this->settings->get('shop_title', '数字商店'));
        if ($shopTitle === '') {
            $shopTitle = '数字商店';
        }
        $shopIntro = trim((string) $this->settings->get('shop_intro', '每一份资料都亲手整理过，下单后按说明自助获取。'));

        $jsonld = [
            $this->seo->collectionSchema($shopTitle, $this->seo->canonical('/shop'), '在售数字资源合集'),
        ];
        if ($products !== []) {
            $jsonld[] = $this->seo->itemListSchema(array_map(
                fn (array $p): array => [
                    'name' => (string) $p['title'],
                    'url' => $this->seo->canonical('/shop/' . (int) $p['id'] . '.html'),
                ],
                $products
            ), '在售商品');
        }

        $seo = $this->seo->page($shopTitle, $shopIntro !== '' ? $shopIntro : '在售数字资源合集', $path, $og, $jsonld);

        $promises = array_values(array_filter(array_map('trim', explode(',', (string) $this->settings->get('shop_promises', '自动发货,持续更新,失效补链')))));
        $faqItems = SiteConfig::parseFaq((string) $this->settings->get('shop_faq_items', SiteConfig::DEFAULT_SHOP_FAQ));

        return $this->view->page($response, 'layouts/front', 'front/shop', array_merge($seo, [
            'products' => $products,
            'categories' => $categories,
            'categoryCounts' => $counts,
            'currentCat' => $catId,
            'currentSort' => $sort,
            'totalCount' => count($all),
            'shopTitle' => $shopTitle,
            'shopIntro' => $shopIntro,
            'shopPromises' => $promises,
            'faqEnabled' => $this->settings->get('shop_faq_enabled', '1') === '1',
            'faqTitle' => trim((string) $this->settings->get('shop_faq_title', '购买须知')),
            'faqKicker' => trim((string) $this->settings->get('shop_faq_kicker', 'BEFORE YOU BUY')),
            'faqItems' => $faqItems,
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]));
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $product = $this->productModel->find($id, true);
        if ($product === null) {
            throw new HttpNotFoundException($request, '商品不存在');
        }

        $this->incrementClick($id);

        $images = $this->productModel->imageList($product);
        $imageUrl = $images !== [] ? image_url($images[0]) : '';

        $description = trim((string) ($product['summary'] ?? ''));
        if ($description === '') {
            $description = trim((string) preg_replace(
                '/\s+/u',
                ' ',
                html_entity_decode(strip_tags(Html::toHtml((string) ($product['content'] ?? ''))), ENT_QUOTES, 'UTF-8')
            ));
        }
        $description = mb_substr($description, 0, 150);

        $path = '/shop/' . $id . '.html';
        $og = [];
        if ($imageUrl !== '') {
            $og['og:image'] = preg_match('/^https?:/i', $imageUrl) ? $imageUrl : $this->seo->canonical($imageUrl);
            $og['og:type'] = 'product';
        }

        $crumbs = [
            ['name' => '首页', 'path' => '/', 'url' => $this->seo->canonical('/')],
            ['name' => '商城', 'path' => '/shop', 'url' => $this->seo->canonical('/shop')],
        ];
        if ((string) ($product['category_name'] ?? '') !== '') {
            $crumbs[] = [
                'name' => (string) $product['category_name'],
                'path' => '/shop?cat=' . (int) $product['category_id'],
                'url' => $this->seo->canonical('/shop?cat=' . (int) $product['category_id']),
            ];
        }
        $crumbs[] = ['name' => (string) $product['title'], 'path' => $path, 'url' => $this->seo->canonical($path)];

        $jsonld = [
            $this->seo->productSchema($product, $this->seo->canonical($path)),
            $this->seo->breadcrumbSchema($crumbs),
        ];

        $seo = $this->seo->page((string) $product['title'], $description, $path, $og, $jsonld);

        return $this->view->page($response, 'layouts/front', 'front/product', array_merge($seo, [
            'product' => $product,
            'images' => $images,
            'related' => $this->productModel->related((int) $product['category_id'], $id, 4),
            'crumbs' => $crumbs,
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]));
    }

    /** 会话级节流，避免刷新反复计数。 */
    private function incrementClick(int $id): void
    {
        $key = 'product_clicked_' . $id;
        if (empty($_SESSION[$key])) {
            $this->productModel->incrementClick($id);
            $_SESSION[$key] = true;
        }
    }
}
