<?php

namespace system\common;

/**
	换行打印数组
 */
function trace($data)
{
	if (is_array($data) || is_object($data)) {
		echo '<pre>';
		print_r($data);
		echo '</pre>';
	} else {
		var_dump($data . "<br>");
	}
}
/**
批量获取get&post信息
 */
function request($var, $type = 'get')
{
	//把字符串转换成数组
	$arr = explode('|', $var);
	//无请求参数
	if ($arr < 1) {
		return false;
	}
	//遍历取数据
	foreach ($arr as $k => $v) {
		$v = addslashes(trim($v));
		//POST
		if ($type == 'post') {
			$res[$v] = isset($_POST[$v]) == true ? $_POST[$v] : null;
		}
		//GET
		else {
			$res[$v] = isset($_GET[$v]) == true ? $_GET[$v] : null;
		}
	}
	return $res;
}
/**
跳转到一个指定的URL
 */
function goURL($url)
{
	return '<script>window.location.href="' . $url . '";</script>';
}
/**
	结果pathinfo 中文前有-的bug
 */
function path_info($filepath)
{
	$path_parts = array();
	$path_parts['dirname'] = rtrim(substr($filepath, 0, strrpos($filepath, '/')), "/") . "/";
	$path_parts['basename'] = ltrim(substr($filepath, strrpos($filepath, '/')), "/");
	$path_parts['extension'] = substr(strrchr($filepath, '.'), 1);
	$path_parts['filename'] = ltrim(substr($path_parts['basename'], 0, strrpos($path_parts['basename'], '.')), "/");
	return $path_parts;
}

/**
	获取文件目录列表,该方法返回数组
 */
function getDir($path)
{
	$dirArray[] = NULL;
	if (false != ($handle = opendir($path))) {
		$i = 0;
		while (false !== ($file = readdir($handle))) {
			//去掉"“.”、“..”以及带“.xxx”后缀的文件
			if ($file != "." && $file != ".." && !strpos($file, ".")) {
				$dirArray[$i] = $file;
				$i++;
			}
		}
		//关闭句柄
		closedir($handle);
	}
	return $dirArray;
}

/**
创建多级目录
 */
function mkdirs($dir, $mode = 0777)
{
	return is_dir($dir) or (mkdirs(dirname($dir)) and mkdir($dir, $mode));
}
/**
删除一个指定的文件
 */
function file_drop($cache_forder)
{
	foreach (glob($cache_forder) as $files_name) {
		unlink($files_name);
	}
	return true;
}
/***
读取缓存内容
 */
function file_read($files_path)
{
	if (is_file($files_path) === true) {
		$files_strom = @fopen($files_path, "r");
		$files_result = @fread($files_strom, @filesize($files_path));
		@fclose($files_strom);
		return $files_result;
	}
	return false;
}
/**
	写入一个缓存文件
	$path 写入缓存的文件的位置
	$str 写入缓存的内容
	$type 读取缓存的方式，支持a,a+,r,r+,w,w+,rb 七中模式，参数有误时系统默认采用a+方式处理
	系统操作成功返回true
 */
function file_write($request)
{
	$path = trim($request['path']);
	$str = trim($request['str']);
	$type = trim($request['type']);
	//
	// 检查文件目录是否存在
	// 如果不存在，系统自动创建
	//
	$path_info = path_info($path);
	if (is_dir($path_info['dirname']) == false) {
		mkdirs($path_info['dirname'], $mode = 0777);
	}
	//
	// 初始化操作方式
	//
	$type_arr = array('a', 'a+', 'r', 'r+', 'w', 'w+', 'rb');
	$is_match = array_search($type, $type_arr, true);
	if ($is_match === false) {
		$type = $type_arr[1];
	}
	//
	// 处理文件
	//
	$strom = @fopen($path, $type);
	$res = fwrite($strom, $str);
	@fclose($strom);
	//
	// 返回结果
	//
	if ($res) {
		return true;
	}
}
/**
	生活激活码
	随机生成一个 N位的随机字符串
	默认为13位
 */
function key_code($r = 13)
{
	$new_code = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z', 0, 1, 2, 3, 4, 5, 6, 7, 8, 9);
	$res = null;
	//生成字符串
	for ($i = 0; $i < $r; $i++) {
		$res .= $new_code[rand(0, 35)];
	}
	return $res;
}
/**
 * 三重MD5加密
 * 对字符串进行三次MD5加密
 *
 * @param string $string 需要加密的字符串
 * @return string 返回三重MD5加密后的字符串
 */
function md5_3($string)
{
    return md5(md5(md5($string)));
}
