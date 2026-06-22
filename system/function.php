<?php

namespace system\common;

/**
	Print array with newlines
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
Batch retrieve GET & POST data
 */
function request($var, $type = 'get')
{
	// Convert string to array
	$arr = explode('|', $var);
	// No request parameters
	if ($arr < 1) {
		return false;
	}
	// Iterate to retrieve data
	foreach ($arr as $k => $v) {
		$v = addslashes(trim($v));
		// POST
		if ($type == 'post') {
			$res[$v] = isset($_POST[$v]) == true ? $_POST[$v] : null;
		}
		// GET
		else {
			$res[$v] = isset($_GET[$v]) == true ? $_GET[$v] : null;
		}
	}
	return $res;
}
/**
Redirect to a specified URL
 */
function goURL($url)
{
	return '<script>window.location.href="' . $url . '";</script>';
}
/**
	Fix the bug where pathinfo prepends "-" before Chinese characters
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
	Get directory listing, this method returns an array
 */
function getDir($path)
{
	$dirArray[] = NULL;
	if (false != ($handle = opendir($path))) {
		$i = 0;
		while (false !== ($file = readdir($handle))) {
			// Remove ".", "..", and files with ".xxx" extensions
			if ($file != "." && $file != ".." && !strpos($file, ".")) {
				$dirArray[$i] = $file;
				$i++;
			}
		}
		// Close handle
		closedir($handle);
	}
	return $dirArray;
}

/**
Create multi-level directories
 */
function mkdirs($dir, $mode = 0777)
{
	return is_dir($dir) or (mkdirs(dirname($dir)) and mkdir($dir, $mode));
}
/**
Delete a specified file
 */
function file_drop($cache_forder)
{
	foreach (glob($cache_forder) as $files_name) {
		unlink($files_name);
	}
	return true;
}
/***
Read cache content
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
	Write to a cache file
	$path Path to the cache file to write
	$str Content to write to the cache
	$type File open mode, supports a, a+, r, r+, w, w+, rb; defaults to a+ if invalid
	Returns true on success
 */
function file_write($request)
{
	$path = trim($request['path']);
	$str = trim($request['str']);
	$type = trim($request['type']);
	//
	// Check if the file directory exists
	// If it does not exist, create it automatically
	//
	$path_info = path_info($path);
	if (is_dir($path_info['dirname']) == false) {
		mkdirs($path_info['dirname'], $mode = 0777);
	}
	//
	// Initialize operation mode
	//
	$type_arr = array('a', 'a+', 'r', 'r+', 'w', 'w+', 'rb');
	$is_match = array_search($type, $type_arr, true);
	if ($is_match === false) {
		$type = $type_arr[1];
	}
	//
	// Process file
	//
	$strom = @fopen($path, $type);
	$res = fwrite($strom, $str);
	@fclose($strom);
	//
	// Return result
	//
	if ($res) {
		return true;
	}
}
/**
	Generate activation code
	Randomly generate an N-character string
	Defaults to 13 characters
 */
function key_code($r = 13)
{
	$new_code = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z', 0, 1, 2, 3, 4, 5, 6, 7, 8, 9);
	$res = null;
	// Generate string
	for ($i = 0; $i < $r; $i++) {
		$res .= $new_code[rand(0, 35)];
	}
	return $res;
}
/**
 * Triple MD5 encryption
 * Encrypt a string with triple MD5
 *
 * @param string $string The string to encrypt
 * @return string The triple-MD5-encrypted string
 */
function md5_3($string)
{
    return md5(md5(md5($string)));
}
