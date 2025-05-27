#!/usr/bin/env php
<?php
/**
 * cli.php
 *
 * 命令行入口文件
 */

// 加载系统配置
require_once __DIR__ . '/../system/system.php';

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
if (!class_exists('GAConvert\\ExportPDF\\Controller\\CLIController')) {
    echo "Error: Autoloader not found or classes not loaded correctly.\n";
    echo "Please run 'composer install' in the project root directory.\n";
    exit(1);
}

// 使用命名空间
use GAConvert\ExportPDF\Controller\CLIController;

// 创建CLI控制器并运行
$controller = new CLIController($argv);
$exitCode = $controller->run();
exit($exitCode);
