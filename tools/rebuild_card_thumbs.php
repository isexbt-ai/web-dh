<?php

declare(strict_types=1);

/**
 * 为导航卡片生成列表用本地缩略图（800px WebP）。
 * 用法: php tools/rebuild_card_thumbs.php
 * 生成目录: uploads/cards/home/；详情页仍使用原图。
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Service\CardThumbService;
use App\Support\Config;
use App\Support\Env;

Env::load(base_path('.env'));
Config::load(base_path('config'));

$pdo = new PDO('sqlite:' . (string) config('database.path'));
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$service = new CardThumbService();
$rows = $pdo->query('SELECT * FROM cards ORDER BY sort_order ASC, id ASC')->fetchAll();
$ok = 0;
$skip = 0;

foreach ($rows as $row) {
    $url = $service->build($row);
    if ($url !== null && $url !== '') {
        $ok++;
        echo "✅ #{$row['id']} {$row['title']} -> {$url}\n";
    } else {
        $skip++;
        echo "⚠️  #{$row['id']} {$row['title']} 跳过（不是本地图片或 GD 不可用）\n";
    }
}

foreach (glob(storage_path('cache/*.cache')) ?: [] as $file) {
    @unlink($file);
}

echo "\n完成：生成 {$ok} 张，跳过 {$skip} 张。\n";