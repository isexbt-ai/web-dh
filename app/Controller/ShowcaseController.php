<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Gallery;
use App\Model\Showcase;
use App\Service\SeoService;
use App\Service\ShowcaseThumbService;
use App\Service\SettingService;
use App\Service\View;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

/**
 * 效果展示控制器：全部列表 + 按相册筛选。
 */
final class ShowcaseController
{
    public function __construct(
        private View $view,
        private Showcase $showcaseModel,
        private Gallery $galleryModel,
        private SeoService $seo,
        private SettingService $settings,
        private ShowcaseThumbService $thumbs
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $showcases = array_map(fn (array $it) => $this->withImage($it), $this->showcaseModel->getAll(true));
        $seo = $this->seo->page('效果展示', '', '/showcase');

        return $this->view->page($response, 'layouts/front', 'front/showcase', array_merge($seo, [
            'showcases' => $showcases,
            'galleries' => $this->galleryModel->getAll(true),
            'currentGalleryId' => 0,
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]));
    }

    public function gallery(Request $request, Response $response, array $args): Response
    {
        $gid = (int) ($args['id'] ?? 0);
        $gallery = $this->galleryModel->find($gid);
        if ($gallery === null) {
            throw new HttpNotFoundException($request, '相册不存在');
        }

        $showcases = array_map(fn (array $it) => $this->withImage($it), $this->showcaseModel->getAll(true, $gid));
        $seo = $this->seo->page(
            (string) $gallery['title'] . ' - 效果展示',
            (string) ($gallery['description'] ?? ''),
            '/showcase/' . $gid . '.html'
        );

        return $this->view->page($response, 'layouts/front', 'front/showcase', array_merge($seo, [
            'showcases' => $showcases,
            'galleries' => $this->galleryModel->getAll(true),
            'currentGalleryId' => $gid,
            'guestbookEnabled' => $this->settings->get('guestbook_enabled', '1') === '1',
        ]));
    }

    /**
     * 媒体地址解析：
     * - image_url：缩略图/封面（已迁移 R2 的走 imgbed_url，否则本地 image）
     * - video_url：视频文件（仅 media_type=video 有值）
     * - poster_url：视频封面（可空，灯箱用 video 首帧兜底）
     */
    private function withImage(array $item): array
    {
        $raw = (int) ($item['imgbed_status'] ?? 0) === 1 && !empty($item['imgbed_url'])
            ? (string) $item['imgbed_url']
            : (string) ($item['image'] ?? '');
        $item['image_url'] = image_url($raw);
        $item['video_src'] = image_url((string) ($item['video_url'] ?? ''));
        $item['poster_src'] = image_url((string) ($item['poster_url'] ?? ''));

        // 相册网格优先用本地缩略图；灯箱 data-src 仍是 R2 原图
        $thumb = $this->thumbs->homeImage($item);
        $item['thumb_url'] = $thumb !== '' ? $thumb : $item['image_url'];
        return $item;
    }
}
