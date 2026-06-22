<?php
/**
 * include.php
 *
 * Simple include file providing basic function interfaces
 */

namespace GAConvert\ExportPDF;

// Load system configuration
require_once __DIR__ . '/../system/system.php';

use Exception;
use GAConvert\ExportPDF\Controller\APIController;

// Load autoloader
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

// Check if autoloader loaded successfully
if (!class_exists('GAConvert\\ExportPDF\\Controller\\APIController')) {
    throw new Exception('Autoloader not found or classes not loaded correctly. Please run composer install.');
}

/**
 * Simple unified interface handler
 *
 * @param string $action Action type
 * @param array $params Parameters
 * @return mixed Processing result
 * @throws Exception If an error occurs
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
 * Quick function to convert Markdown to PDF
 */
function markdown_to_pdf($markdown, $outputPath = null, array $options = []) {
    return exportpdf_process('convert', [
        'markdown' => $markdown,
        'output_path' => $outputPath,
        'options' => $options
    ]);
}

/**
 * Quick function to convert a Markdown file to PDF
 */
function markdown_file_to_pdf($inputPath, $outputPath = null, array $options = []) {
    return exportpdf_process('convert_file', [
        'input_path' => $inputPath,
        'output_path' => $outputPath,
        'options' => $options
    ]);
}

/**
 * Quick function to batch convert Markdown files
 */
function batch_markdown_to_pdf($inputDir, $outputDir = null, array $options = []) {
    return exportpdf_process('batch_convert', [
        'input_dir' => $inputDir,
        'output_dir' => $outputDir,
        'options' => $options
    ]);
}

/**
 * Quick function to check PDF generator support
 */
function check_pdf_generator_support() {
    return exportpdf_process('check_support', []);
}

/**
 * Quick function to convert Markdown to HTML
 */
function markdown_to_html($markdown) {
    return exportpdf_process('markdown_to_html', ['markdown' => $markdown]);
}
