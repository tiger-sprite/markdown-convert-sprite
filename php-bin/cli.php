#!/usr/bin/env php
<?php
/**
 * cli.php
 *
 * CLI Entry File
 */

// Load system configuration
require_once __DIR__ . '/../system/system.php';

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
if (!class_exists('GAConvert\\ExportPDF\\Controller\\CLIController')) {
    echo "Error: Autoloader not found or classes not loaded correctly.\n";
    echo "Please run 'composer install' in the project root directory.\n";
    exit(1);
}

// Use namespace
use GAConvert\ExportPDF\Controller\CLIController;

// Create CLI controller and run
$controller = new CLIController($argv);
$exitCode = $controller->run();
exit($exitCode);
