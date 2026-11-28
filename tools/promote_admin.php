<?php

declare(strict_types=1);

/**
 * 调整后台管理员角色（不改密码）。
 * 用法: php tools/promote_admin.php <用户名> [admin|superadmin]
 * 说明: 站点配置保存需要 superadmin；默认提升为 superadmin。
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Support\Config;
use App\Support\Env;

Env::load(base_path('.env'));
Config::load(base_path('config'));

if ($argc < 2) {
    echo "用法: php tools/promote_admin.php <用户名> [admin|superadmin]\n";
    exit(1);
}

$username = trim($argv[1]);
$role = $argv[2] ?? 'superadmin';

if ($username === '') {
    echo "❌ 用户名不能为空\n";
    exit(1);
}
if (!in_array($role, ['admin', 'superadmin'], true)) {
    echo "❌ 角色只能是 admin 或 superadmin\n";
    exit(1);
}

$pdo = new PDO('sqlite:' . (string) config('database.path'));
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$stmt = $pdo->prepare('UPDATE admin_users SET role = ? WHERE username = ?');
$stmt->execute([$role, $username]);

if ($stmt->rowCount() === 0) {
    echo "❌ 没有找到管理员: {$username}（密码未被修改）\n";
    exit(1);
}

echo "✅ 已将 {$username} 的角色调整为 {$role}\n";