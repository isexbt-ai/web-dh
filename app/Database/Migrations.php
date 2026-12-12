<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * 数据库迁移：CREATE TABLE IF NOT EXISTS + ALTER ADD COLUMN 兜底。
 * 与生产 nav.db 表结构完全兼容，零数据迁移；只增不删不重构现有字段。
 */
final class Migrations
{
    public static function run(PDO $pdo): void
    {
        self::createTables($pdo);
        self::addColumns($pdo);
        self::seedDefaults($pdo);
        self::createIndexes($pdo);
    }

    private static function createTables(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_config (
            id INTEGER PRIMARY KEY,
            key TEXT UNIQUE NOT NULL,
            value TEXT,
            type TEXT DEFAULT 'text',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS ads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT,
            image TEXT,
            link TEXT,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER,
            title TEXT NOT NULL,
            image TEXT,
            link TEXT,
            detail TEXT DEFAULT '',
            card_type TEXT DEFAULT 'link',
            image_width INTEGER DEFAULT 0,
            image_height INTEGER DEFAULT 0,
            badge_text TEXT DEFAULT '',
            sort_order INTEGER DEFAULT 0,
            click_count INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS visit_stats (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            page TEXT,
            ip TEXT,
            user_agent TEXT,
            visit_date DATE,
            visit_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS links (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            url TEXT NOT NULL,
            icon TEXT DEFAULT '',
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nickname TEXT DEFAULT '',
            content TEXT NOT NULL,
            ip TEXT,
            user_agent TEXT,
            is_active INTEGER DEFAULT 1,
            reply TEXT DEFAULT '',
            replied_at TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS showcase (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            image TEXT,
            media_type TEXT DEFAULT 'image',
            video_url TEXT DEFAULT '',
            poster_url TEXT DEFAULT '',
            imgbed_url TEXT DEFAULT '',
            imgbed_status INTEGER DEFAULT 0,
            imgbed_filename TEXT DEFAULT '',
            imgbed_uploaded_at TIMESTAMP,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            gallery_id INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS galleries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT DEFAULT '',
            cover_image TEXT DEFAULT '',
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS product_categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER DEFAULT 0,
            title TEXT NOT NULL,
            subtitle TEXT DEFAULT '',
            cover TEXT DEFAULT '',
            images TEXT DEFAULT '',
            price TEXT DEFAULT '0',
            orig_price TEXT DEFAULT '',
            badge TEXT DEFAULT '',
            tags TEXT DEFAULT '',
            summary TEXT DEFAULT '',
            content TEXT DEFAULT '',
            delivery_note TEXT DEFAULT '',
            buy_url TEXT DEFAULT '',
            sort_order INTEGER DEFAULT 0,
            click_count INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS articles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            slug TEXT UNIQUE,
            summary TEXT,
            content TEXT NOT NULL,
            cover_image TEXT,
            keywords TEXT,
            category TEXT DEFAULT '',
            click_count INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            attempts INTEGER DEFAULT 0,
            locked_until TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS ip_location_cache (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT UNIQUE NOT NULL,
            country TEXT,
            region TEXT,
            city TEXT,
            isp TEXT,
            org TEXT,
            loc TEXT,
            timezone TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    private static function addColumns(PDO $pdo): void
    {
        // 兼容性兜底：老库缺失字段时补列
        $checks = [
            ['admin_users', 'role', "TEXT DEFAULT 'admin'"],
            ['cards', 'detail', "TEXT DEFAULT ''"],
            ['cards', 'card_type', "TEXT DEFAULT 'link'"],
            ['cards', 'image_width', 'INTEGER DEFAULT 0'],
            ['cards', 'image_height', 'INTEGER DEFAULT 0'],
            ['cards', 'badge_text', "TEXT DEFAULT ''"],
            ['articles', 'category', "TEXT DEFAULT ''"],
            ['articles', 'click_count', 'INTEGER DEFAULT 0'],
            ['messages', 'reply', "TEXT DEFAULT ''"],
            ['messages', 'replied_at', 'TIMESTAMP'],
            ['showcase', 'media_type', "TEXT DEFAULT 'image'"],
            ['showcase', 'gallery_id', 'INTEGER DEFAULT 1'],
            ['showcase', 'video_url', "TEXT DEFAULT ''"],
            ['showcase', 'poster_url', "TEXT DEFAULT ''"],
        ];
        foreach ($checks as [$table, $column, $def]) {
            try {
                $pdo->exec("ALTER TABLE $table ADD COLUMN $column $def");
            } catch (\PDOException $e) {
                // 列已存在，忽略
            }
        }
    }

    private static function seedDefaults(PDO $pdo): void
    {
        // 默认相册合集（同样只播种一次）
        $count = (int) $pdo->query('SELECT COUNT(*) FROM galleries')->fetchColumn();
        if (!self::seedDone($pdo, 'seed_galleries') && $count === 0) {
            $stmt = $pdo->prepare('INSERT INTO galleries (title, sort_order) VALUES (?, ?)');
            foreach (['默认相册', '精选推荐', '最新上传'] as $i => $name) {
                $stmt->execute([$name, $i]);
            }
        }
        self::markSeeded($pdo, 'seed_galleries');

        // 默认分类（只播种一次：标记写入后即使被删空也不再重建）
        $count = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        if (!self::seedDone($pdo, 'seed_categories') && $count === 0) {
            $stmt = $pdo->prepare('INSERT INTO categories (name, sort_order) VALUES (?, ?)');
            foreach (['目录一', '目录二', '目录三'] as $i => $name) {
                $stmt->execute([$name, $i]);
            }
        }
        self::markSeeded($pdo, 'seed_categories');

        // 默认商品分类（商城首次启用时用，后台可改名/删除）
        $count = (int) $pdo->query('SELECT COUNT(*) FROM product_categories')->fetchColumn();
        if (!self::seedDone($pdo, 'seed_product_categories') && $count === 0) {
            $stmt = $pdo->prepare('INSERT INTO product_categories (name, sort_order) VALUES (?, ?)');
            foreach (['小说文本', '写真图集', '游戏资源', '软件工具', '课程资料', '生活素材'] as $i => $name) {
                $stmt->execute([$name, $i]);
            }
        }
        self::markSeeded($pdo, 'seed_product_categories');

        // 示例商品：仅当商品表为空、且从未播种过时插入；后台删空后不再自动重建
        $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if (!self::seedDone($pdo, 'seed_products') && $count === 0) {
            $ids = [];
            foreach ($pdo->query('SELECT id, name FROM product_categories') as $row) {
                $ids[(string) $row['name']] = (int) $row['id'];
            }
            $demo = [
                [
                    'cat' => '小说文本', 'title' => '示例 · 全本小说合集', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-novel.jpg',
                    'subtitle' => 'TXT / EPUB 双格式，已校对排版',
                    'tags' => '自动发货,持续更新', 'price' => '9.9', 'orig_price' => '19.9',
                    'summary' => '示例条目，用来说明商城的展示效果，正式上架前请删除或改写。',
                    'content' => '包含：全本正文 TXT、带目录 EPUB、阅读说明。',
                    'delivery' => '付款后自动发货，网盘链接 7 天内有效。',
                ],
                [
                    'cat' => '写真图集', 'title' => '示例 · 高清写真图集', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-photo.jpg',
                    'subtitle' => '原图打包，无水印',
                    'tags' => '高清原图', 'price' => '12', 'orig_price' => '',
                    'summary' => '示例条目，展示图集类商品的排版效果。',
                    'content' => '包含：原图 120 张，按拍摄场景分文件夹整理。',
                    'delivery' => '付款后自动发货，网盘链接 7 天内有效。',
                ],
                [
                    'cat' => '软件工具', 'title' => '示例 · 常用工具包', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-soft.jpg',
                    'subtitle' => '免安装版，双击即用',
                    'tags' => '自动发货,附教程', 'price' => '', 'orig_price' => '',
                    'summary' => '示例条目，价格留空时详情页显示「咨询」。',
                    'content' => '包含：工具本体、使用说明、常见问题。',
                    'delivery' => '咨询后人工发送，通常十分钟内回复。',
                ],
                [
                    'cat' => '课程资料', 'title' => '示例 · 系统课程资料', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-course.jpg',
                    'subtitle' => '讲义 + 实操素材，持续补充',
                    'tags' => '持续更新', 'price' => '29', 'orig_price' => '59',
                    'summary' => '示例条目，展示带原价划线价的价格排版。',
                    'content' => '包含：PDF 讲义、练习素材、更新记录。',
                    'delivery' => '付款后自动发货，更新内容追加到同一链接。',
                ],
                [
                    'cat' => '游戏资源', 'title' => '示例 · 游戏资源包', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-game.jpg',
                    'subtitle' => '汉化版 + 存档修改工具',
                    'tags' => '自动发货,附教程', 'price' => '15', 'orig_price' => '',
                    'summary' => '示例条目，游戏资源类商品的展示效果。',
                    'content' => '包含：游戏本体、汉化补丁、存档修改工具、安装说明。',
                    'delivery' => '付款后自动发货，网盘链接 7 天内有效。',
                ],
                [
                    'cat' => '生活素材', 'title' => '示例 · 生活素材包', 'badge' => '示例',
                    'cover' => '/uploads/products/demo-life.jpg',
                    'subtitle' => '壁纸 / 头像 / 模板，持续更新',
                    'tags' => '持续更新,可商用', 'price' => '6.6', 'orig_price' => '12',
                    'summary' => '示例条目，生活素材类商品的展示效果。',
                    'content' => '包含：手机壁纸 200 张、头像 80 张、可编辑模板 12 套。',
                    'delivery' => '付款后自动发货，更新内容追加到同一链接。',
                ],
            ];
            $stmt = $pdo->prepare('INSERT INTO products
                (category_id, title, subtitle, cover, images, price, orig_price, badge, tags,
                 summary, content, delivery_note, buy_url, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($demo as $i => $item) {
                $stmt->execute([
                    $ids[$item['cat']] ?? 0,
                    $item['title'],
                    $item['subtitle'],
                    $item['cover'] ?? '',
                    $item['images'] ?? '',
                    $item['price'],
                    $item['orig_price'],
                    $item['badge'],
                    $item['tags'],
                    $item['summary'],
                    $item['content'],
                    $item['delivery'],
                    '',
                    $i,
                    1,
                ]);
            }
        }
        self::markSeeded($pdo, 'seed_products');
    }

    /** 是否已经完成某次初始播种（site_config 里留痕，删空数据也不会再被重建）。 */
    private static function seedDone(PDO $pdo, string $key): bool
    {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM site_config WHERE key = ? LIMIT 1');
            $stmt->execute([$key]);
            return (bool) $stmt->fetchColumn();
        } catch (\PDOException $e) {
            return false;
        }
    }

    /** 写入播种标记（已存在则忽略）。 */
    private static function markSeeded(PDO $pdo, string $key): void
    {
        try {
            $stmt = $pdo->prepare('INSERT OR IGNORE INTO site_config (key, value) VALUES (?, ?)');
            $stmt->execute([$key, '1']);
        } catch (\PDOException $e) {
            error_log('Seed mark failed: ' . $e->getMessage());
        }
    }

    private static function createIndexes(PDO $pdo): void
    {
        $sqls = [
            'CREATE INDEX IF NOT EXISTS idx_cards_category ON cards(category_id)',
            'CREATE INDEX IF NOT EXISTS idx_cards_active ON cards(is_active)',
            'CREATE INDEX IF NOT EXISTS idx_cards_sort ON cards(sort_order)',
            'CREATE INDEX IF NOT EXISTS idx_cards_click ON cards(click_count)',
            'CREATE INDEX IF NOT EXISTS idx_visit_stats_ip_date ON visit_stats(ip, visit_date)',
            'CREATE INDEX IF NOT EXISTS idx_visit_stats_date ON visit_stats(visit_date)',
            'CREATE INDEX IF NOT EXISTS idx_messages_ip ON messages(ip)',
            'CREATE INDEX IF NOT EXISTS idx_messages_created ON messages(created_at)',
            'CREATE INDEX IF NOT EXISTS idx_showcase_gallery ON showcase(gallery_id)',
            'CREATE INDEX IF NOT EXISTS idx_showcase_active ON showcase(is_active)',
            'CREATE INDEX IF NOT EXISTS idx_articles_click ON articles(is_active, click_count DESC, created_at DESC)',
            'CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip)',
            'CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id)',
            'CREATE INDEX IF NOT EXISTS idx_products_active ON products(is_active)',
            'CREATE INDEX IF NOT EXISTS idx_products_sort ON products(sort_order)',
            'CREATE INDEX IF NOT EXISTS idx_products_click ON products(is_active, click_count DESC)',
        ];
        foreach ($sqls as $sql) {
            try {
                $pdo->exec($sql);
            } catch (\PDOException $e) {
                error_log('Index creation failed: ' . $e->getMessage());
            }
        }
    }
}
