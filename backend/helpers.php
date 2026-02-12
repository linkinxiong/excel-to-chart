<?php
/**
 * 辅助函数
 */

/**
 * 初始化Session
 */
function initSession($config)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name($config['session']['name']);
        session_set_cookie_params([
            'lifetime' => $config['session']['lifetime'],
            'path' => '/',
            'secure' => false,  // 开发环境设为false
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

/**
 * JSON响应
 */
function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 成功响应
 */
function success($data = null, $message = '操作成功')
{
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * 错误响应
 */
function error($message = '操作失败', $statusCode = 400)
{
    jsonResponse([
        'success' => false,
        'message' => $message
    ], $statusCode);
}

/**
 * 获取当前登录用户
 */
function getCurrentUser()
{
    return $_SESSION['user'] ?? null;
}

/**
 * 检查是否已登录
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['user']);
}

/**
 * 检查是否是管理员
 */
function isAdmin()
{
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

/**
 * 要求登录
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        error('请先登录', 401);
    }
}

/**
 * 要求管理员权限
 */
function requireAdmin()
{
    requireLogin();
    if (!isAdmin()) {
        error('需要管理员权限', 403);
    }
}

/**
 * 生成随机邀请码
 */
function generateInviteCode($length = 8)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

/**
 * 获取POST JSON数据
 */
function getJsonInput()
{
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

/**
 * 安全输出HTML
 */
function htmlSafe($string)
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
