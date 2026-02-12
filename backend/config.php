<?php
// 配置文件

// 加载环境变量
function loadEnv($path) {
    if (!file_exists($path)) {
        return [];
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $env[trim($name)] = trim($value);
    }
    return $env;
}

$env = loadEnv(__DIR__ . '/../.env');

return [
    // 数据库配置（从环境变量读取）
    'database' => [
        'host' => $env['DB_HOST'] ?? '127.0.0.1',
        'port' => (int)($env['DB_PORT'] ?? 3306),
        'dbname' => $env['DB_NAME'] ?? 'mcn_chart',
        'username' => $env['DB_USER'] ?? 'root',
        'password' => $env['DB_PASS'] ?? '',
        'charset' => 'utf8mb4'
    ],

    // Session配置
    'session' => [
        'name' => 'mcn_session',
        'lifetime' => 86400 * 7  // 7天
    ],

    // 邀请码配置
    'invite_code' => [
        'length' => 8,
        'default_expire_days' => 7,
        'max_expire_days' => 365
    ],

    // 上传目录
    'upload_dir' => __DIR__ . '/../public/uploads/',

    // 允许的文件类型
    'allowed_extensions' => ['xlsx', 'xls'],

    // 最大文件大小 (20MB)
    'max_file_size' => 20 * 1024 * 1024,

    // 默认图表配置
    'default_chart_type' => 'line-area',

    // 支持的图表类型
    'chart_types' => ['line-area', 'bar-compare', 'pie-distribution'],

    // 配色方案
    'colors' => [
        'primary' => '#C8102E',   // 品牌红
        'blue' => '#2E75B6',      // 2024年蓝
        'orange' => '#F0A020',    // 2025年橙
        'bg' => '#FFFFFF',        // 背景白
        'text' => '#000000'       // 文字黑
    ]
];
