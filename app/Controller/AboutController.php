<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Article;
use App\Model\Card;
use App\Model\Category;
use App\Model\Message;
use App\Service\SeoService;
use App\Service\SettingService;
use App\Service\View;
use App\Support\SiteConfig;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 关于页控制器：站点介绍、内容统计与分类标签。
 */
final class AboutController
{
    public function __construct(
        private View $view,
        private Category $categoryModel,
        private Card $cardModel,
        private Article $articleModel,
        private Message $messageModel,
        private SeoService $seo,
        private SettingService $settings
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $siteTitle = $this->seo->siteTitle();
        $siteSubtitle = $this->settings->get('site_subtitle', (string) config('seo.site_description'));
        $siteDescription = $this->seo->siteDescription();

        $defaults = SiteConfig::defaults();
        $aboutBio = trim($this->settings->get('about_bio', ''));
        $aboutStatus = trim($this->settings->get('about_status', ''));
        $aboutLocation = trim($this->settings->get('about_location', $defaults['about_location']));
        $aboutQuoteEn = $this->settings->get('about_quote_en', $defaults['about_quote_en']);
        $aboutQuoteCn = $this->settings->get('about_quote_cn', $defaults['about_quote_cn']);
        $aboutSign = $this->settings->get('about_sign', $defaults['about_sign']);
        $privacyNote = $this->settings->get('site_privacy_note', $defaults['site_privacy_note']);

        $seo = $this->seo->page('关于', $siteDescription !== '' ? $siteDescription : '关于本站', '/about');

        return $this->view->page($response, 'layouts/front', 'front/about', array_merge($seo, [
            'siteTitle' => $siteTitle,
            'siteSubtitle' => $siteSubtitle,
            'siteDescription' => $siteDescription,
            'aboutBio' => $aboutBio !== '' ? $aboutBio : $siteDescription,
            'aboutStatus' => $aboutStatus !== '' ? $aboutStatus : $siteSubtitle,
            'aboutLocation' => $aboutLocation,
            'aboutQuoteEn' => $aboutQuoteEn,
            'aboutQuoteCn' => $aboutQuoteCn,
            'aboutSign' => $aboutSign,
            'privacyNote' => $privacyNote,
            'categories' => $this->categoryModel->getAll(true),
            'cardCount' => $this->cardModel->countActive(),
            'articleCount' => $this->articleModel->countActive(),
            'messageCount' => $this->messageModel->countApproved(),
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]));
    }
}