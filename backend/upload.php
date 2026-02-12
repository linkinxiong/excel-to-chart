<?php
/**
 * 文件上传处理
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$config = require __DIR__ . '/config.php';

try {
    if (!isset($_FILES['file'])) {
        throw new Exception('未选择文件');
    }

    $file = $_FILES['file'];

    // 验证文件大小
    if ($file['size'] > $config['max_file_size']) {
        throw new Exception('文件大小超过限制 (最大20MB)');
    }

    // 验证文件类型
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $config['allowed_extensions'])) {
        throw new Exception('只支持 .xlsx 和 .xls 格式的Excel文件');
    }

    // 生成唯一文件名
    $filename = uniqid('excel_') . '.' . $ext;
    $filepath = $config['upload_dir'] . $filename;

    // 确保上传目录存在
    if (!is_dir($config['upload_dir'])) {
        mkdir($config['upload_dir'], 0755, true);
    }

    // 移动文件
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('文件上传失败');
    }

    // 返回文件信息
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'original_name' => $file['name'],
        'filepath' => $filepath
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
