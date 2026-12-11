<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\SettingService;
use App\Support\SiteConfig;
use App\Service\View;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台站点配置控制器：渲染可编辑配置项（保存走 Admin\ApiController，需 superadmin）。
 */
final class SettingController
{
    public function __construct(private View $view, private SettingService $settings)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        $defaults = SiteConfig::defaults();
        $values = [];
        foreach (SiteConfig::KEYS as $key) {
            $values[$key] = $this->settings->get($key, $defaults[$key] ?? '');
        }

        return $this->view->page($response, 'layouts/admin', 'admin/config', [
            'title' => '站点配置',
            'active' => 'config',
            'values' => $values,
            'sectionOrder' => SiteConfig::normalizeSectionOrder((string) ($values['home_sections_order'] ?? '')),
            'sectionLabels' => SiteConfig::HOME_SECTIONS,
            'canEdit' => ($_SESSION['admin_role'] ?? '') === 'superadmin',
        ]);
    }
}
