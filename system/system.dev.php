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

// 项目根路径
define('GA_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// 缓存目录
define('GA_CACHE_DIR', GA_PATH . 'cache' . DIRECTORY_SEPARATOR);

// 应用程序目录
define('GA_BIN_DIR', GA_PATH . 'php-bin' . DIRECTORY_SEPARATOR);

// 项目核心类目录
define('GA_CORE_DIR', GA_PATH . 'ga-convert' . DIRECTORY_SEPARATOR);

// Composer目录
define('GA_COMPOSER_DIR', GA_PATH . 'composer' . DIRECTORY_SEPARATOR . 'ga' . DIRECTORY_SEPARATOR);

// 小工具目录
define('GA_UTILS_DIR', GA_PATH . 'utils' . DIRECTORY_SEPARATOR);

// 插件目录
define('GA_PLUGINS_DIR', GA_PATH . 'plugins' . DIRECTORY_SEPARATOR);

// 第三方工具目录
define('GA_3RDPARTY_DIR', GA_PATH . '3rdparty' . DIRECTORY_SEPARATOR);

// 网站名称
define('GA_WEBNAME', "markdown-convert-sprite");

// 日志调试级别配置
// 1: 只记录致命错误和转码失败
// 2: 记录警告 + 1级内容
// 3: 记录所有转码信息 + 1+2级内容
define('GA_DEBUG_LEVEL', 2);

// 系统的版本号
define('EBF_VER', "2.1");

