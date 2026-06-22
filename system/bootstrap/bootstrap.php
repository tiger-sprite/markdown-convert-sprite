<?php

namespace system\bootstrap;
?>
<?php
/**
 * Business initialization handler
 * Request format: module + request file
 * Supports unlimited directory depth
 * The request URL is essentially directory + file
 * $path
 * For security, you can specify a base directory; $url_router will use $path as the file root.
 * Default (null) starts from the project root, though this is strongly discouraged.
 *  
 * $url_router
 * Route address for API requests; can directly pass $_GET
 * 
 * Example
 *  policy/login/verify => policy/login/verify.php
 *  login/verify => login/verify.php
 *  policy/module/submodule/action => policy/module/submodule/action.php
 *
 * Fallback strategy
 *  /policy/board/list?ga=1 => policy/board/list.php
 *  /policy/board/list/?ga=1 => policy/board/list.php
 *  /policy/board/list/&ga=1 => policy/board/list.php
 *  /policy/board/list&ga=1 => policy/board/list.php
 *  /policy/board/list/#ga=1 => policy/board/list.php
 *  /policy/board/list#ga=1 => policy/board/list.php
 */
class bootstrap
{
    public static function init($url_router, $path = null)
    {
        //var_dump($url_router);
        $file_info = self::file_info($url_router);
        // Full path
        $load_file = $path . $file_info;
        if (is_file($load_file) == false) {
            $res['code'] = 0;
            $res['error'] = -1;
            $res['msg'] = "{$load_file}>请求文件不存在";
            return $res;
        }
        $res['code'] = 1;
        $res['data']['info'] = $file_info;
        $res['data']['local'] = $load_file;
        return $res;
    }
    /**
     * Folder initialization
     * Process paths with unlimited depth
     * If there is only one level, treat it as a file
     * If there are multiple levels, treat the last as a file and the rest as directories
     * Only process numerically-indexed array elements, ignore others
     *
     * @param array $url_router Path array (usually $_GET array)
     * @return string|false Processed path string, returns false on failure
     */
    private static function file_info($url_router)
    {
        // If path is empty, return false
        if (empty($url_router)) {
            return false;
        }

        // Only get numerically-indexed elements, which are typically path segments
        $numeric_keys = array_filter(array_keys($url_router), 'is_int');

        // If no numeric keys exist, return false
        if (empty($numeric_keys)) {
            return false;
        }

        // Create a new array to store path elements
        $url_routerElements = [];

        // Sort by key order
        sort($numeric_keys);

        // Only process numerically-indexed elements
        foreach ($numeric_keys as $key) {
            $value = $url_router[$key];

            // Skip non-string elements and empty strings
            if (!is_string($value) || trim($value) === '') {
                continue;
            }

            // Process various delimiters
            $processedItem = $value;

            // Handle question mark (query parameters)
            if (strpos($processedItem, '?') !== false) {
                $processedItem = explode('?', $processedItem)[0];
            }

            // Handle hash (anchor)
            if (strpos($processedItem, '#') !== false) {
                $processedItem = explode('#', $processedItem)[0];
            }

            // Handle ampersand (query parameters)
            if (strpos($processedItem, '&') !== false) {
                $processedItem = explode('&', $processedItem)[0];
            }

            // Handle slash (path separator)
            if (substr($processedItem, -1) === '/') {
                $processedItem = rtrim($processedItem, '/');
            }

            // If the processed item is not empty, add it to path elements
            if (trim($processedItem) !== '') {
                $url_routerElements[] = $processedItem;
            }
        }

        // If the processed path is empty, return false
        if (empty($url_routerElements)) {
            return false;
        }

        // If there is only one level, treat as a file
        if (count($url_routerElements) == 1) {
            return "{$url_routerElements[0]}.php";
        }

        // Handle multi-level paths: treat the last element as a file and the rest as directories
        $lastIndex = count($url_routerElements) - 1;
        $directories = array_slice($url_routerElements, 0, $lastIndex);
        $file = $url_routerElements[$lastIndex];

        return implode("/", $directories) . "/{$file}.php";
    }
}
