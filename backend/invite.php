<?php
/**
 * 邀请码管理API - 创建、列表、删除、使用记录
 * 仅管理员可用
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

// 要求管理员权限
requireAdmin();

// 初始化数据库
$db = \MCN\Database::getInstance($config['database']);

// 获取请求动作
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            createInviteCode($db, $config);
            break;
        case 'list':
            listInviteCodes($db);
            break;
        case 'delete':
            deleteInviteCode($db);
            break;
        case 'toggle':
            toggleInviteCode($db);
            break;
        case 'logs':
            getUsageLogs($db);
            break;
        default:
            error('无效的操作', 400);
    }
} catch (Exception $e) {
    error($e->getMessage(), 500);
}

/**
 * 创建邀请码
 */
function createInviteCode($db, $config)
{
    $input = getJsonInput();
    $maxUses = intval($input['max_uses'] ?? 1);
    $expireDays = intval($input['expire_days'] ?? $config['invite_code']['default_expire_days']);

    if ($maxUses < 1) {
        error('可使用次数至少为1');
    }

    if ($expireDays < 1) {
        error('有效期至少为1天');
    }

    if ($expireDays > $config['invite_code']['max_expire_days']) {
        error('有效期最长为' . $config['invite_code']['max_expire_days'] . '天');
    }

    // 生成唯一邀请码
    $code = generateUniqueCode($db, $config['invite_code']['length']);

    $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expireDays} days"));

    $codeId = $db->insert('invite_codes', [
        'code' => $code,
        'max_uses' => $maxUses,
        'used_count' => 0,
        'expires_at' => $expiresAt,
        'created_by' => $_SESSION['user_id'],
        'is_active' => 1
    ]);

    success([
        'id' => $codeId,
        'code' => $code,
        'max_uses' => $maxUses,
        'expires_at' => $expiresAt
    ], '邀请码创建成功');
}

/**
 * 生成唯一邀请码
 */
function generateUniqueCode($db, $length)
{
    $maxAttempts = 10;
    for ($i = 0; $i < $maxAttempts; $i++) {
        $code = generateInviteCode($length);
        $exists = $db->fetchOne('SELECT id FROM invite_codes WHERE code = ?', [$code]);
        if (!$exists) {
            return $code;
        }
    }
    throw new Exception('生成邀请码失败，请重试');
}

/**
 * 获取邀请码列表
 */
function listInviteCodes($db)
{
    $codes = $db->fetchAll(
        'SELECT ic.*, u.username as created_by_name
         FROM invite_codes ic
         LEFT JOIN users u ON ic.created_by = u.id
         ORDER BY ic.created_at DESC'
    );

    // 格式化数据
    foreach ($codes as &$code) {
        $code['is_expired'] = strtotime($code['expires_at']) < time();
        $code['is_used_up'] = $code['used_count'] >= $code['max_uses'];
        $code['status_text'] = getStatusText($code);
    }

    success(['codes' => $codes]);
}

/**
 * 获取状态文本
 */
function getStatusText($code)
{
    if (!$code['is_active']) {
        return '已禁用';
    }
    if ($code['is_expired']) {
        return '已过期';
    }
    if ($code['is_used_up']) {
        return '已用完';
    }
    return '可用';
}

/**
 * 删除邀请码
 */
function deleteInviteCode($db)
{
    $input = getJsonInput();
    $id = intval($input['id'] ?? 0);

    if ($id < 1) {
        error('无效的邀请码ID');
    }

    // 检查邀请码是否存在
    $code = $db->fetchOne('SELECT id FROM invite_codes WHERE id = ?', [$id]);
    if (!$code) {
        error('邀请码不存在');
    }

    $db->delete('invite_codes', 'id = ?', [$id]);
    success(null, '邀请码已删除');
}

/**
 * 切换邀请码状态（启用/禁用）
 */
function toggleInviteCode($db)
{
    $input = getJsonInput();
    $id = intval($input['id'] ?? 0);

    if ($id < 1) {
        error('无效的邀请码ID');
    }

    $code = $db->fetchOne('SELECT id, is_active FROM invite_codes WHERE id = ?', [$id]);
    if (!$code) {
        error('邀请码不存在');
    }

    $newStatus = $code['is_active'] ? 0 : 1;
    $db->update('invite_codes', ['is_active' => $newStatus], 'id = ?', [$id]);

    success(['is_active' => $newStatus], $newStatus ? '邀请码已启用' : '邀请码已禁用');
}

/**
 * 获取使用记录
 */
function getUsageLogs($db)
{
    $input = getJsonInput();
    $codeId = intval($input['code_id'] ?? 0);

    if ($codeId > 0) {
        // 获取指定邀请码的使用记录
        $logs = $db->fetchAll(
            'SELECT icl.*, u.username, ic.code
             FROM invite_code_logs icl
             LEFT JOIN users u ON icl.user_id = u.id
             LEFT JOIN invite_codes ic ON icl.code_id = ic.id
             WHERE icl.code_id = ?
             ORDER BY icl.used_at DESC',
            [$codeId]
        );
    } else {
        // 获取所有使用记录
        $logs = $db->fetchAll(
            'SELECT icl.*, u.username, ic.code
             FROM invite_code_logs icl
             LEFT JOIN users u ON icl.user_id = u.id
             LEFT JOIN invite_codes ic ON icl.code_id = ic.id
             ORDER BY icl.used_at DESC
             LIMIT 100'
        );
    }

    success(['logs' => $logs]);
}
