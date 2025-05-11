<?php
/**
 * include.php
 *
 * 包含文件，提供基本函数接口
 */

namespace GAConvert\ExportPDF;

use Exception;
use GAConvert\ExportPDF\Controller\APIController;

// 加载自动加载器
$autoloadPaths = [
    __DIR__ . '/../composer/ga/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
];

$autoloaderLoaded = false;
foreach ($autoloadPaths as $autoloadPath) {
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        $autoloaderLoaded = true;
        break;
    }
}

// 检查自动加载器是否加载成功
if (!$autoloaderLoaded || !class_exists('GAConvert\\ExportPDF\\module\\PDFGeneratorFactory')) {
    throw new Exception('Autoloader not found or classes not loaded correctly. Please run composer install.');
}

/**
 * 提供统一的接口处理函数
 * 
 * @param string $action 操作类型
 * @param array $params 参数
 * @return mixed 处理结果
 * @throws Exception 如果发生错误
 */
function exportpdf_process($action, array $params = []) {
    $params['action'] = $action;
    
    // 统一使用APIController处理所有请求
    $controller = new APIController();
    $result = $controller->handleRequest($params);
    
    // 统一处理错误
    if (!isset($result['success']) || $result['success'] === false) {
        throw new Exception(isset($result['error']) ? $result['error'] : 'Unknown error');
    }
    
    return $result['data'] ?? true;
}

/**
 * 将Markdown转换为PDF的快捷函数
 * 
 * @param string $markdown Markdown内容
 * @param string|null $outputPath 输出路径
 * @param array $options 选项
 * @return mixed 处理结果
 */
function markdown_to_pdf($markdown, $outputPath = null, array $options = []) {
    $params = [
        'markdown' => $markdown,
        'output_path' => $outputPath,
        'options' => $options
    ];
    
    return exportpdf_process('convert', $params);
}

/**
 * 将Markdown文件转换为PDF的快捷函数
 * 
 * @param string $inputPath 输入文件路径
 * @param string|null $outputPath 输出路径
 * @param array $options 选项
 * @return mixed 处理结果
 */
function markdown_file_to_pdf($inputPath, $outputPath = null, array $options = []) {
    // 如果未指定输出路径，则使用输入文件名 + .pdf
    if ($outputPath === null) {
        $pathInfo = pathinfo($inputPath);
        $outputPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.pdf';
    }
    
    $params = [
        'file_path' => $inputPath,
        'output_path' => $outputPath,
        'options' => $options
    ];
    
    return exportpdf_process('convert_file', $params);
}

/**
 * 批量转换Markdown文件的快捷函数
 *
 * @param string $inputDir 输入目录
 * @param string|null $outputDir 输出目录
 * @param array $options 选项
 * @return mixed 处理结果
 */
function batch_markdown_to_pdf($inputDir, $outputDir = null, array $options = []) {
    $params = [
        'input_dir' => $inputDir,
        'output_dir' => $outputDir,
        'options' => $options
    ];
    
    return exportpdf_process('batch_convert', $params);
}

/**
 * 检查PDF生成器支持的快捷函数
 * 
 * @return array 支持信息
 */
function check_pdf_generator_support() {
    return exportpdf_process('check_support');
}

/**
 * 将Markdown转换为HTML的快捷函数
 * 
 * @param string $markdown Markdown内容
 * @return array 包含html和title的数组
 */
function markdown_to_html($markdown) {
    $params = [
        'markdown' => $markdown
    ];
    
    return exportpdf_process('markdown_to_html', $params);
}
