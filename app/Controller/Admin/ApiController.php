<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Ad;
use App\Model\Article;
use App\Model\Card;
use App\Model\Category;
use App\Model\Gallery;
use App\Model\Message;
use App\Model\Notice;
use App\Model\Product;
use App\Model\ProductCategory;
use App\Model\Showcase;
use App\Service\CacheService;
use App\Service\EntityRegistry;
use App\Service\SettingService;
use App\Service\UploadService;
use App\Support\Html;
use App\Support\SiteConfig;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台统一数据接口：save/delete/upload/ip_query。
 * 全部要求已登录 + CSRF；写成功后清整页缓存。
 */
final class ApiController
{
    /** 允许的上传子目录白名单（防止 type 参数穿越到 uploads 之外） */
    private const UPLOAD_SUBDIRS = ['cards', 'articles', 'showcase', 'ads', 'background', 'products'];

    public function __construct(
        private Ad $ad,
        private Notice $notice,
        private Article $article,
        private Category $category,
        private Card $card,
        private Showcase $showcase,
        private Gallery $gallery,
        private Product $product,
        private ProductCategory $productCategory,
        private Message $message,
        private SettingService $settings,
        private UploadService $upload,
        private CacheService $cache,
        private PDO $pdo
    ) {
    }

    public function save(Request $request, Response $response): Response
    {
        $action = (string) ($request->getQueryParams()['action'] ?? '');
        $body = (array) ($request->getParsedBody() ?: []);
        $id = (int) ($body['id'] ?? 0);

        try {
            // 注册表驱动的通用实体保存
            if (EntityRegistry::has($action)) {
                $result = $this->saveEntity($action, $body, $id);
                if ($result !== null) {
                    return $this->json($response, false, $result);
                }
            } else {
                switch ($action) {
                    case 'message':
                        // 审核/回复留言
                        $act = (string) ($body['op'] ?? '');
                        if ($act === 'reply') {
                            $this->message->reply($id, trim((string) ($body['reply'] ?? '')));
                        } elseif ($act === 'toggle') {
                            $this->message->setActive($id, (int) ($body['is_active'] ?? 0));
                        }
                        break;

                    case 'config':
                        if (!$this->isSuperAdmin()) {
                            return $this->json($response, false, '仅超级管理员可修改站点配置');
                        }
                        $configs = [];
                        foreach (SiteConfig::KEYS as $key) {
                            if (array_key_exists($key, $body)) {
                                $configs[$key] = (string) $body[$key];
                            }
                        }
                        $this->settings->setMany($configs);
                        break;

                    default:
                        return $this->json($response, false, '未知操作');
                }
            }
        } catch (\Throwable $e) {
            error_log('[admin/api/save] ' . $action . ' failed, user=' . ($_SESSION['admin_username'] ?? '?') . ' msg=' . $e->getMessage());
            return $this->json($response, false, '保存失败，请重试');
        }

        $this->cache->clear();
        return $this->json($response, true, '保存成功');
    }

    /**
     * 通用实体保存流程（注册表驱动）。
     *
     * @param array<string, mixed> $body 请求体
     * @param int $id 0 表示新增
     * @return string|null 错误信息；null 表示保存成功
     */
    private function saveEntity(string $entity, array $body, int $id): ?string
    {
        $def = EntityRegistry::definition($entity);
        $data = $this->clean($body, $def['fields']);

        // URL 字段伪协议过滤
        foreach ($def['url'] ?? [] as $field) {
            $data[$field] = $this->safeUrl((string) ($data[$field] ?? ''));
        }

        // 必填校验（trim 后判空）
        foreach ($def['require'] ?? [] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                return self::REQUIRE_MESSAGE[$entity] ?? '必填项不能为空';
            }
        }

        // 字符串长度截断
        foreach ($def['max'] ?? [] as $field => $max) {
            $data[$field] = mb_substr(trim((string) ($data[$field] ?? '')), 0, $max);
        }

        // 实体特有处理
        $error = $this->prepareEntityData($entity, $data);
        if ($error !== null) {
            return $error;
        }

        if ($id > 0) {
            $this->entityModel($entity)->update($id, $data);
        } else {
            $this->createEntity($entity, $data);
        }
        return null;
    }

    /** 各实体的必填项错误提示。 */
    private const REQUIRE_MESSAGE = [
        'category' => '分类名称不能为空',
        'card' => '卡片标题不能为空',
        'notice' => '公告标题不能为空',
        'article' => '文章标题不能为空',
        'showcase' => '展示标题不能为空',
        'gallery' => '相册名称不能为空',
        'product' => '商品标题不能为空',
        'product_category' => '分类名称不能为空',
    ];

    /**
     * 实体特有数据处理（slug 生成、媒体类型校正等）。
     *
     * @param array<string, mixed> $data
     * @return string|null 错误信息；null 表示通过
     */
    private function prepareEntityData(string $entity, array &$data): ?string
    {
        switch ($entity) {
            case 'article':
                if (trim((string) ($data['slug'] ?? '')) === '') {
                    $data['slug'] = str_slug((string) ($data['title'] ?? ''));
                }
                $data['slug'] = mb_substr($this->safeSlug((string) $data['slug']), 0, 50);
                $data['content'] = Html::sanitize((string) ($data['content'] ?? ''));
                break;

            case 'card':
                $data['detail'] = Html::sanitize((string) ($data['detail'] ?? ''));
                break;

            case 'product':
                $data['content'] = Html::sanitize((string) ($data['content'] ?? ''));
                $data['images'] = $this->linesToJson((string) ($data['images'] ?? ''));
                // 价格只留数字与小数点，避免「￥9.9元」这类输入破坏排序
                foreach (['price', 'orig_price'] as $field) {
                    $raw = trim((string) ($data[$field] ?? ''));
                    $num = preg_replace('/[^0-9.]/', '', $raw) ?? '';
                    $data[$field] = ($raw !== '' && $num !== '' && is_numeric($num)) ? $num : $raw;
                }
                break;

            case 'showcase':
                $data['media_type'] = in_array($data['media_type'] ?? '', ['image', 'video'], true)
                    ? (string) $data['media_type']
                    : 'image';
                if ($data['media_type'] === 'video' && trim((string) ($data['video_url'] ?? '')) === '') {
                    return '视频类型必须上传视频文件';
                }
                break;
        }
        return null;
    }

    /** 实体对应的 Model 实例。 */
    private function entityModel(string $entity): object
    {
        return match ($entity) {
            'category' => $this->category,
            'card' => $this->card,
            'ad' => $this->ad,
            'notice' => $this->notice,
            'article' => $this->article,
            'showcase' => $this->showcase,
            'gallery' => $this->gallery,
            'product' => $this->product,
            'product_category' => $this->productCategory,
            default => throw new \InvalidArgumentException('未知实体: ' . $entity),
        };
    }

    /**
     * 实体新增（Category 的 create 签名与其余不同，单独适配）。
     *
     * @param array<string, mixed> $data
     */
    private function createEntity(string $entity, array $data): void
    {
        if ($entity === 'category') {
            $this->category->create(
                (string) $data['name'],
                (int) $data['sort_order'],
                (int) $data['is_active']
            );
            return;
        }
        if ($entity === 'product_category') {
            $this->productCategory->create(
                (string) $data['name'],
                (int) $data['sort_order'],
                (int) $data['is_active']
            );
            return;
        }
        $this->entityModel($entity)->create($data);
    }

    public function delete(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?: []);
        $action = (string) ($body['action'] ?? '');
        $id = (int) ($body['id'] ?? 0);

        try {
            switch ($action) {
                case 'message':
                    $this->message->delete($id);
                    break;

                default:
                    if (!EntityRegistry::has($action)) {
                        return $this->json($response, false, '未知操作');
                    }
                    $this->deleteEntity($action, $id);
            }
        } catch (\Throwable $e) {
            error_log('[admin/api/delete] ' . $action . ' failed, user=' . ($_SESSION['admin_username'] ?? '?') . ' msg=' . $e->getMessage());
            return $this->json($response, false, '删除失败，请重试');
        }

        $this->cache->clear();
        return $this->json($response, true, '删除成功');
    }

    /**
     * 通用实体删除流程：删除记录并清理其关联的本地图片。
     */
    private function deleteEntity(string $entity, int $id): void
    {
        // 删除前取出图片路径（部分实体需同时清理多个图片字段）
        $images = match ($entity) {
            'card' => [$this->card->imageOf($id)['image'] ?? null],
            'ad' => [$this->ad->imageOf($id)['image'] ?? null],
            'article' => [$this->article->coverImageOf($id)['cover_image'] ?? null],
            'gallery' => [$this->gallery->find($id)['cover_image'] ?? null],
            'showcase' => (static function (array $row): array {
                return [$row['image'] ?? null, $row['video_url'] ?? null, $row['poster_url'] ?? null];
            })($this->showcase->imageOf($id) ?? []),
            'product' => (static function (array $row): array {
                $list = [(string) ($row['cover'] ?? '')];
                $decoded = json_decode((string) ($row['images'] ?? ''), true);
                if (is_array($decoded)) {
                    foreach ($decoded as $one) {
                        $list[] = (string) $one;
                    }
                }
                return $list;
            })($this->product->imagesOf($id) ?? []),
            default => [],
        };

        $this->entityModel($entity)->delete($id);

        foreach ($images as $image) {
            $this->deleteImage($image);
        }
    }

    /**
     * 后台批量操作：删除、启用/停用、卡片移动分类。
     * ids 上限 200，逐条执行并记录失败，成功项会计数返回。
     */
    public function bulk(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?: []);
        $entity = (string) ($body['entity'] ?? '');
        $op = (string) ($body['op'] ?? '');
        $value = (int) ($body['value'] ?? 0);
        $ids = $body['ids'] ?? [];

        if (!in_array($entity, ['message', ...EntityRegistry::entities()], true)) {
            return $this->json($response, false, '未知数据类型');
        }
        $ids = is_array($ids) ? array_filter($ids, 'is_scalar') : [];
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));
        $ids = array_slice($ids, 0, 200);
        if ($ids === []) {
            return $this->json($response, false, '请选择要操作的数据');
        }

        try {
            if ($op === 'delete') {
                $processed = $this->bulkDelete($entity, $ids);
            } elseif ($op === 'set_active') {
                $processed = $this->bulkSetActive($entity, $ids, $value === 1 ? 1 : 0);
            } elseif ($op === 'move_category') {
                if ($entity !== 'card') {
                    return $this->json($response, false, '仅卡片支持移动分类');
                }
                $categoryId = max(0, $value);
                if ($categoryId > 0 && $this->category->find($categoryId) === null) {
                    return $this->json($response, false, '目标分类不存在');
                }
                $processed = $this->bulkMoveCards($ids, $categoryId);
            } else {
                return $this->json($response, false, '未知批量操作');
            }
        } catch (\Throwable $e) {
            error_log(
                '[admin/api/bulk] ' . $entity . '/' . $op . ' failed, user='
                . ($_SESSION['admin_username'] ?? '?') . ' msg=' . $e->getMessage()
            );
            return $this->json($response, false, '批量操作失败，请重试');
        }

        $this->cache->clear();
        $message = $processed > 0 ? "已处理 {$processed} 项" : '没有可处理的数据';
        return $this->json($response, true, $message, ['processed' => $processed]);
    }

    /** 批量删除；实体删除复用单条删除的图片清理逻辑。 */
    private function bulkDelete(string $entity, array $ids): int
    {
        $processed = 0;
        foreach ($ids as $id) {
            try {
                if ($entity === 'message') {
                    $this->message->delete($id);
                } else {
                    $this->deleteEntity($entity, $id);
                }
                $processed++;
            } catch (\Throwable $e) {
                error_log('[admin/api/bulk] delete ' . $entity . '#' . $id . ' failed: ' . $e->getMessage());
            }
        }
        return $processed;
    }

    /** 批量启用/停用；逐条读取后只改 is_active，避免覆盖其他字段。 */
    private function bulkSetActive(string $entity, array $ids, int $active): int
    {
        $processed = 0;
        foreach ($ids as $id) {
            try {
                if ($entity === 'message') {
                    if ($this->message->setActive($id, $active)) {
                        $processed++;
                    }
                    continue;
                }
                if (!array_key_exists('is_active', EntityRegistry::fields($entity))) {
                    continue;
                }
                $model = $this->entityModel($entity);
                $row = $this->findEntityRow($entity, $model, $id);
                if ($row === null) {
                    continue;
                }
                $row['is_active'] = $active;
                if ($model->update($id, $row)) {
                    $processed++;
                }
            } catch (\Throwable $e) {
                error_log('[admin/api/bulk] set_active ' . $entity . '#' . $id . ' failed: ' . $e->getMessage());
            }
        }
        return $processed;
    }

    /** 批量移动卡片分类。 */
    private function bulkMoveCards(array $ids, int $categoryId): int
    {
        $processed = 0;
        foreach ($ids as $id) {
            try {
                $row = $this->card->find($id, false);
                if ($row === null) {
                    continue;
                }
                $row['category_id'] = $categoryId;
                if ($this->card->update($id, $row)) {
                    $processed++;
                }
            } catch (\Throwable $e) {
                error_log('[admin/api/bulk] move_category card#' . $id . ' failed: ' . $e->getMessage());
            }
        }
        return $processed;
    }

    /** 读取实体完整行（文章/卡片需包含停用数据）。 */
    private function findEntityRow(string $entity, object $model, int $id): ?array
    {
        return match ($entity) {
            'article', 'card' => $model->find($id, false),
            default => $model->find($id),
        };
    }

    public function upload(Request $request, Response $response): Response
    {
        $type = trim((string) ($request->getQueryParams()['type'] ?? 'cards'));
        $kind = (string) ($request->getQueryParams()['kind'] ?? 'image');
        if (!in_array($type, self::UPLOAD_SUBDIRS, true)) {
            return $this->json($response, false, '不支持的上传目录');
        }
        $files = $request->getUploadedFiles();
        $file = $files['image'] ?? $files['video'] ?? null;

        if ($file === null) {
            return $this->json($response, false, $kind === 'video' ? '请选择视频文件' : '请选择图片文件');
        }

        $payload = [
            'name' => $file->getClientFilename(),
            'tmp_name' => $file->getFilePath(),
            'size' => $file->getSize(),
            'error' => $file->getError(),
        ];

        if ($kind === 'video') {
            // 视频仅用于效果展示，统一落到 showcase 目录
            $result = $this->upload->video($payload, 'showcase');
        } else {
            if ($file->getError() !== UPLOAD_ERR_OK) {
                return $this->json($response, false, '请选择图片文件');
            }
            $result = $this->upload->image($payload, $type);
        }

        if (!$result['ok']) {
            return $this->json($response, false, $result['message']);
        }
        return $this->json($response, true, '上传成功', ['path' => $result['path'], 'url' => $result['url']]);
    }

    public function ipQuery(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?: []);
        $ip = trim((string) ($body['ip'] ?? ''));
        $result = ['ip' => $ip, 'country' => '', 'region' => '', 'city' => '', 'isp' => ''];
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            $stmt = $this->pdo->prepare('SELECT country, region, city, isp FROM ip_location_cache WHERE ip = ?');
            $stmt->execute([$ip]);
            $row = $stmt->fetch();
            if ($row !== false) {
                $result = [
                    'ip' => $ip,
                    'country' => (string) ($row['country'] ?? ''),
                    'region' => (string) ($row['region'] ?? ''),
                    'city' => (string) ($row['city'] ?? ''),
                    'isp' => (string) ($row['isp'] ?? ''),
                ];
            }
        }
        return $this->json($response, true, '', $result);
    }

    private function isSuperAdmin(): bool
    {
        return ($_SESSION['admin_role'] ?? '') === 'superadmin';
    }

    /** 按类型清洗字段：int 强制转 int，bool 转 0/1，其余按字符串长度限制。 */
    private function clean(array $body, array $types): array
    {
        $out = [];
        foreach ($types as $key => $type) {
            $value = $body[$key] ?? null;
            $out[$key] = match ($type) {
                'int' => $value === null ? 0 : (int) $value,
                'bool' => $value === null ? 1 : ((int) $value === 1 ? 1 : 0),
                default => is_string($value) ? $value : (string) ($value ?? ''),
            };
        }
        return $out;
    }

    /** URL 安全过滤：禁止 javascript:/data:/vbscript: 伪协议，其余原样。 */
    private function safeUrl(string $url): string
    {
        $url = trim($url);
        return preg_match('/^\s*(javascript|data|vbscript|about|chrome):/i', $url) ? '' : $url;
    }

    /** slug 清洗：仅保留字母数字与短横线。 */
    private function safeSlug(string $slug): string
    {
        $slug = preg_replace('/[^a-zA-Z0-9-]/', '', $slug) ?? '';
        return trim($slug, '-');
    }

    /**
     * 多行图片地址转 JSON 数组：按换行/逗号拆分，过滤空值与伪协议，去重。
     */
    private function linesToJson(string $text): string
    {
        $lines = preg_split('/[\r\n,]+/', $text) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^\s*(javascript|vbscript|data|about|chrome):/i', $line)) {
                continue;
            }
            if (!in_array($line, $out, true)) {
                $out[] = $line;
            }
        }
        return $out === [] ? '' : (string) json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** 安全删除图片（本地 uploads 路径或 R2 公开 URL）。 */
    private function deleteImage(?string $imagePath): void
    {
        if ($imagePath === null || $imagePath === '') {
            return;
        }
        $this->upload->deleteImage($imagePath);
    }

    private function json(Response $response, bool $success, string $message, array $data = []): Response
    {
        $response->getBody()->write((string) json_encode(
            array_merge(['success' => $success, 'message' => $message], $data),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
