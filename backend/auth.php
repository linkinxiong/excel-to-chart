<?php
/**
 * 认证API - 登录、注册、登出、检查状态
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/src/Database.php';

$config = require __DIR__ . '/config.php';
initSession($config);

// 初始化数据库
$db = \MCN\Database::getInstance($config['database']);

// 获取请求动作
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'login':
            handleLogin($db, $config);
            break;
        case 'register':
            handleRegister($db, $config);
            break;
        case 'logout':
            handleLogout();
            break;
        case 'check':
            handleCheck();
            break;
        default:
            error('无效的操作', 400);
    }
} catch (Exception $e) {
    error($e->getMessage(), 500);
}

/**
 * 处理登录
 */
function handleLogin($db, $config)
{
    $input = getJsonInput();
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        error('用户名和密码不能为空');
    }

    $user = $db->fetchOne(
        'SELECT id, username, password_hash, role FROM users WHERE username = ?',
        [$username]
    );

    if (!$user || !password_verify($password, $user['password_hash'])) {
        error('用户名或密码错误');
    }

    // 设置Session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role']
    ];

    success([
        'user' => $_SESSION['user']
    ], '登录成功');
}

/**
 * 处理注册
 */
function handleRegister($db, $config)
{
    $input = getJsonInput();
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $inviteCode = trim($input['invite_code'] ?? '');

    if (empty($username) || empty($password)) {
        error('用户名和密码不能为空');
    }

    if (strlen($username) < 3 || strlen($username) > 50) {
        error('用户名长度需在3-50个字符之间');
    }

    if (strlen($password) < 6) {
        error('密码长度至少6个字符');
    }

    if (empty($inviteCode)) {
        error('请输入邀请码');
    }

    // 验证邀请码
    $code = $db->fetchOne(
        'SELECT id, code, max_uses, used_count, expires_at, is_active FROM invite_codes WHERE code = ?',
        [$inviteCode]
    );

    if (!$code) {
        error('邀请码不存在');
    }

    if (!$code['is_active']) {
        error('邀请码已被禁用');
    }

    if ($code['used_count'] >= $code['max_uses']) {
        error('邀请码已用完');
    }

    if (strtotime($code['expires_at']) < time()) {
        error('邀请码已过期');
    }

    // 检查用户名是否存在
    $existing = $db->fetchOne('SELECT id FROM users WHERE username = ?', [$username]);
    if ($existing) {
        error('用户名已存在');
    }

    // 开始事务
    $db->beginTransaction();

    try {
        // 创建用户
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $userId = $db->insert('users', [
            'username' => $username,
            'password_hash' => $passwordHash,
            'role' => 'user'
        ]);

        // 更新邀请码使用次数
        $db->update(
            'invite_codes',
            ['used_count' => $code['used_count'] + 1],
            'id = ?',
            [$code['id']]
        );

        // 记录使用日志
        $db->insert('invite_code_logs', [
            'code_id' => $code['id'],
            'user_id' => $userId
        ]);

        $db->commit();

        // 自动登录
        $_SESSION['user_id'] = $userId;
        $_SESSION['user'] = [
            'id' => $userId,
            'username' => $username,
            'role' => 'user'
        ];

        success([
            'user' => $_SESSION['user']
        ], '注册成功');

    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * 处理登出
 */
function handleLogout()
{
    session_destroy();
    success(null, '已退出登录');
}

/**
 * 检查登录状态
 */
function handleCheck()
{
    if (isLoggedIn()) {
        success([
            'logged_in' => true,
            'user' => $_SESSION['user']
        ]);
    } else {
        success([
            'logged_in' => false,
            'user' => null
        ]);
    }
}
