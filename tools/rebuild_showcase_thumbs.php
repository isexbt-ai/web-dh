<?php

declare(strict_types=1);

/**
 * 为「效果展示」生成首页画廊用的本地缩略图（首页不走 R2）。
 * 用法:
 *   php tools/rebuild_showcase_thumbs.php             # 仅使用本地原件
 *   php tools/rebuild_showcase_thumbs.php --download  # 本地缺失时尝试从 R2 下载一次
 *
 * 生成目录: uploads/showcase/home/，首页会自动读取；相册页仍使用原图/R2。
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Service\ShowcaseThumbService;
use App\Support\Config;
use App\Support\Env;

Env::load(base_path('.env'));
Config::load(base_path('config'));

$download = in_array('--download', $argv, true);
$pdo = new PDO('sqlite:' . (string) config('database.path'));
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$service = new ShowcaseThumbService();
$rows = $pdo->query('SELECT * FROM showcase ORDER BY sort_order ASC, id ASC')->fetchAll();
$ok = 0;
$skip = 0;

foreach ($rows as $row) {
    $url = $service->build($row);

    if ($url === null && $download) {
        $remote = '';
        foreach (['imgbed_url', 'image', 'poster_url'] as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if (preg_match('#^https?://#i', $value)) {
                $remote = $value;
                break;
            }
        }
        if ($remote !== '') {
            $base = basename((string) parse_url($remote, PHP_URL_PATH));
            if ($base !== '') {
                $dir = base_path('uploads/showcase');
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $local = $dir . '/' . $base;
                if (!is_file($local)) {
                    $context = stream_context_create(['http' => ['timeout' => 20]]);
                    $data = @file_get_contents($remote, false, $context);
                    if ($data !== false && $data !== '') {
                        @file_put_contents($local, $data);
                    }
                }
                if (is_file($local)) {
                    $url = $service->generateFromPath($local);
                }
            }
        }
    }

    if ($url !== null && $url !== '') {
        $ok++;
        echo "✅ #{$row['id']} {$row['title']} -> {$url}\n";
    } else {
        $skip++;
        echo "⚠️  #{$row['id']} {$row['title']} 跳过（没有可用的本地图片）\n";
    }
}

// 首页缓存需失效，否则仍会看到旧图
foreach (glob(storage_path('cache/*.cache')) ?: [] as $file) {
    @unlink($file);
}

echo "\n完成：生成 {$ok} 张，跳过 {$skip} 张。\n";
if ($skip > 0 && !$download) {
    echo "提示：如本地原件已被清理，可加 --download 从 R2 下载一次后再生成（国内可能较慢）。\n";
}