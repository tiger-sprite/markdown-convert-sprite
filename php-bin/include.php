<?php
/**
 * include.php
 *
 * 简单的包含文件，提供基本函数接口
 */

namespace GAConvert\ExportPDF;

// 加载系统配置
require_once __DIR__ . '/../system/system.php';

use Exception;
use GAConvert\ExportPDF\Controller\APIController;

// 加载自动加载器
$autoloadPaths = [
    GA_COMPOSER_DIR . 'autoload.php',
    GA_PATH . 'vendor/autoload.php',
    dirname(GA_PATH) . '/vendor/autoload.php',
    dirname(dirname(GA_PATH)) . '/vendor/autoload.php',
];

foreach ($autoloadPaths as $autoloadPath) {
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        break;
    }
}

// 检查自动加载器是否加载成功
if (!class_exists('GAConvert\\ExportPDF\\Controller\\APIController')) {
    throw new Exception('Autoloader not found or classes not loaded correctly. Please run composer install.');
}

/**
 * 简单的统一接口处理函数
 *
 * @param string $action 操作类型
 * @param array $params 参数
 * @return mixed 处理结果
 * @throws Exception 如果发生错误
 */
function exportpdf_process($action, array $params = []) {
    $controller = new APIController();
    $params['action'] = $action;
    $result = $controller->handleRequest($params);

    if (!isset($result['success']) || $result['success'] === false) {
        throw new Exception($result['error'] ?? 'Unknown error');
    }

    return $result['data'] ?? true;
}

/**
 * 将Markdown转换为PDF的快捷函数
 */
function markdown_to_pdf($markdown, $outputPath = null, array $options = []) {
    return exportpdf_process('convert', [
        'markdown' => $markdown,
        'output_path' => $outputPath,
        'options' => $options
    ]);
}

/**
 * 将Markdown文件转换为PDF的快捷函数
 */
function markdown_file_to_pdf($inputPath, $outputPath = null, array $options = []) {
    return exportpdf_process('convert_file', [
        'input_path' => $inputPath,
        'output_path' => $outputPath,
        'options' => $options
    ]);
}

/**
 * 批量转换Markdown文件的快捷函数
 */
function batch_markdown_to_pdf($inputDir, $outputDir = null, array $options = []) {
    return exportpdf_process('batch_convert', [
        'input_dir' => $inputDir,
        'output_dir' => $outputDir,
        'options' => $options
    ]);
}

/**
 * 检查PDF生成器支持的快捷函数
 */
function check_pdf_generator_support() {
    return exportpdf_process('check_support', []);
}

/**
 * 将Markdown转换为HTML的快捷函数
 */
function markdown_to_html($markdown) {
    return exportpdf_process('markdown_to_html', ['markdown' => $markdown]);
}
