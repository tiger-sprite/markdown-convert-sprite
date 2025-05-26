<?php

/**
 * 定义项目根目录常量
 * 可以在任何文件中使用 ROOT_PATH 来引用项目根目录
 */

//define('ROOT_PATH', dirname(__DIR__) . '/');

/**
 * 跨域策略
 */
/*
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE');
header('Access-Control-Allow-Headers: DNT, X-Mx-ReqToken, Keep-Alive, User-Agent, X-Requested-With, If-Modified-Since, Cache-Control, Content-Type, Accept-Language, Origin, Accept-Encoding, Authorization');
*/

/**
 * 载入类
 */
/*
require_once(ROOT_PATH . "system/system.php");
require_once(GA_PATH . "system/function.php");
require_once(GA_PATH . "system/bootstrap/bootstrap.php");
use \system\common as common;
*/
/**
 * === 请求参数处理 ===
 * 请求数据使用post传输
 * 请求业务使用get传输
 */
/*
$raw = file_get_contents('php://input');
$_P = json_decode($raw, true) ?: $_POST;
$_G = is_array($_GET) ? $_GET : null;

if ($_G == null) {
    die('业务参数错误');
}
*/
?>
<?php
/**
 * 加载引导文件
 */
/**
 * 
 $bootstrap = system\bootstrap\bootstrap::init($_G, GA_CORE_DIR . 'controller/');
if ($bootstrap['code'] == 0) {
    common\trace($bootstrap['msg']);
    die();
}
include($bootstrap['data']['local']);
 * 
 */
