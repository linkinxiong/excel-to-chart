<?php
/**
 * PHP内置服务器路由文件
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 静态资源请求
if (strpos($uri, '/public/') === 0) {
    $file = __DIR__ . $uri;
    if (file_exists($file)) {
        // 设置正确的Content-Type
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $mimeTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($file);
        return true;
    }
}

// API请求：backend/
if (strpos($uri, '/backend/') === 0) {
    $file = __DIR__ . $uri;
    if (file_exists($file)) {
        require $file;
        return true;
    }
}

// 模板文件请求
if (strpos($uri, '/templates/') === 0) {
    $file = __DIR__ . $uri;
    if (file_exists($file)) {
        header('Content-Type: application/json');
        readfile($file);
        return true;
    }
}

// 默认：返回 index.html
$file = __DIR__ . '/public/index.html';
if (file_exists($file)) {
    require $file;
    return true;
}

// 404
http_response_code(404);
echo "404 - Not Found: " . $uri;
return true;
