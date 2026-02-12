<?php
/**
 * Excel数据解析
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$config = require __DIR__ . '/config.php';

// 检查是否已安装 PhpSpreadsheet
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => '依赖未安装，请先运行: composer install'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require $autoload;

use PhpOffice\PhpSpreadsheet\IOFactory;

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['filename'])) {
        throw new Exception('缺少文件名参数');
    }

    $filepath = $config['upload_dir'] . $input['filename'];

    // 获取原始文件名（如果前端传了的话）
    $originalName = isset($input['originalName']) ? $input['originalName'] : $input['filename'];

    if (!file_exists($filepath)) {
        throw new Exception('文件不存在');
    }

    // 读取Excel文件
    $spreadsheet = IOFactory::load($filepath);
    $worksheet = $spreadsheet->getActiveSheet();

    // 获取所有数据
    $rowData = $worksheet->toArray(null, true, true, true);

    if (empty($rowData)) {
        throw new Exception('Excel文件为空');
    }

    // 解析数据
    $result = parseExcelData($rowData, $originalName);

    // 清理当前上传的临时文件
    @unlink($filepath);

    // 清理旧的临时文件（保留最近5个）
    cleanOldTempFiles($config['upload_dir']);

    echo json_encode([
        'success' => true,
        'data' => $result
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * 解析Excel数据为图表格式
 * 支持转置格式（行是系列，列是月份）
 */
function parseExcelData($rowData, $filename)
{
    // 移除完全空白的行
    $rowData = array_values(array_filter($rowData, function($row) {
        return !empty(array_filter($row, function($cell) {
            return $cell !== null && $cell !== '';
        }));
    }));

    if (empty($rowData)) {
        throw new Exception('没有有效数据');
    }

    // 尝试从文件名提取标题
    $title = pathinfo($filename, PATHINFO_FILENAME);
    $title = str_replace(['_', '-'], ' ', $title);

    // 检测数据格式
    return parseTransposedFormat($rowData, $title);
}

/**
 * 解析转置格式（行是系列，列是月份）
 * 示例：
 *   | 1月 | 2月 | 3月 | ...
 *   2024年单量 | 0 | 1 | 0 | ...
 *   2025年单量 | 0 | 0 | 2 | ...
 */
function parseTransposedFormat($rowData, $title)
{
    // 第一行是月份（表头）
    $headerRow = array_values(array_shift($rowData));

    // 跳过第一列（通常是空的或者行标题）
    $months = [];
    for ($i = 1; $i < count($headerRow); $i++) {
        $month = trim((string)$headerRow[$i]);
        if ($month) {
            $months[] = $month;
        }
    }

    // 后续每一行是一个数据系列
    $series = [];
    foreach ($rowData as $row) {
        $rowValues = array_values($row);

        // 第一列是系列名称
        $seriesName = trim((string)$rowValues[0]);
        if (empty($seriesName) || $seriesName === 'NULL') {
            continue;
        }

        // 后续列是该系列的数据
        $data = [];
        for ($i = 1; $i < count($rowValues); $i++) {
            $value = $rowValues[$i];

            if (is_numeric($value)) {
                $data[] = (float)$value;
            } else {
                $data[] = 0;
            }
        }

        $series[] = [
            'name' => $seriesName,
            'data' => $data
        ];
    }

    // 如果没有解析到系列，返回空数据
    if (empty($series)) {
        throw new Exception('未找到有效数据系列');
    }

    // 提取年份信息用于标题
    $years = array_map(function($s) {
        return $s['name'];
    }, $series);

    return [
        'title' => $title,
        'years' => $years,
        'months' => $months,
        'series' => $series,
        'summary' => ''
    ];
}

/**
 * 清理旧的临时文件，保留最近N个
 */
function cleanOldTempFiles($uploadDir, $keep = 5) {
    $files = glob($uploadDir . 'excel_*.xlsx');
    if ($files === false || count($files) <= $keep) {
        return;
    }

    // 按修改时间排序
    usort($files, function($a, $b) {
        return filemtime($b) - filemtime($a);
    });

    // 删除旧的文件
    for ($i = $keep; $i < count($files); $i++) {
        @unlink($files[$i]);
    }
}
