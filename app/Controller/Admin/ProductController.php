<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Product;
use App\Model\ProductCategory;
use App\Service\View;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台商品管理控制器。
 */
final class ProductController
{
    public function __construct(private View $view, private Product $model, private ProductCategory $category)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->view->page($response, 'layouts/admin', 'admin/products', [
            'title' => '商品管理',
            'active' => 'products',
            'items' => $this->model->getAll(false),
            'categories' => $this->category->getAll(false),
            'extraStyles' => ['quill.css'],
            'extraScripts' => ['quill.js', 'editor.js'],
        ]);
    }
}
