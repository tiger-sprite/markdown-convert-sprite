<?php
/**
 * cli.php
 *
 * 命令行入口文件
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 加载自动加载器
$autoloadPaths = [
    __DIR__ . '/../composer/ga/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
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
