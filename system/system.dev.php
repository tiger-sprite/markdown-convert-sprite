<?php

namespace markdown_convert_sprite;

setlocale(LC_ALL, 'Chinese-simplified');
header("content-type:text/html;charset=UTF-8");
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Etc/GMT-8');

/**
	debug
 */
/**/
ini_set('display_errors', 'On');
error_reporting(E_ALL & ~E_NOTICE);

// Project root path
define('GA_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Cache directory
define('GA_CACHE_DIR', GA_PATH . 'cache' . DIRECTORY_SEPARATOR);

// Application directory
define('GA_BIN_DIR', GA_PATH . 'php-bin' . DIRECTORY_SEPARATOR);

// Project core class directory
define('GA_CORE_DIR', GA_PATH . 'ga-convert' . DIRECTORY_SEPARATOR);

// Composer directory
define('GA_COMPOSER_DIR', GA_PATH . 'composer' . DIRECTORY_SEPARATOR . 'ga' . DIRECTORY_SEPARATOR);

// Utilities directory
define('GA_UTILS_DIR', GA_PATH . 'utils' . DIRECTORY_SEPARATOR);

// Plugins directory
define('GA_PLUGINS_DIR', GA_PATH . 'plugins' . DIRECTORY_SEPARATOR);

// Third-party tools directory
define('GA_3RDPARTY_DIR', GA_PATH . '3rdparty' . DIRECTORY_SEPARATOR);

// Website name
define('GA_WEBNAME', "markdown-convert-sprite");

// Log debug level configuration
// 1: Only log fatal errors and transcoding failures
// 2: Log warnings + level 1 content
// 3: Log all transcoding info + level 1+2 content
define('GA_DEBUG_LEVEL', 2);


// Underlying framework version (internal use only — do not use for project versioning)
define('EBF_VER', "2.1");
