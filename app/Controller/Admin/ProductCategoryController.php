<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\ProductCategory;
use App\Service\View;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台商品分类管理控制器。
 */
final class ProductCategoryController
{
    public function __construct(private View $view, private ProductCategory $model)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->page($response, 'layouts/admin', 'admin/product-categories', [
            'title' => '商品分类',
            'active' => 'product-categories',
            'items' => $this->model->getAll(false),
        ]);
    }
}
