<?php

namespace system\bootstrap;
?>
<?php
/**
 * 业务初始化处理
 * 业务请求形式：模块+请求文件
 * 支持不限层级的业务路径
 * 请求URL其实就是目录+文件
 * $path
 * 为了安全，可以指定的目录，$url_router 会从$path的位置作为文件根目录。默认(null)时候从项目根目录起。但强烈不建议这么做
 *  
 * $url_router
 * api请求的路由地址，当然可以直接填写$_GET
 * 
 * 示例
 *  policy/login/verify => policy/login/verify.php
 *  login/verify => login/verify.php
 *  policy/module/submodule/action => policy/module/submodule/action.php
 *
 * 容错策略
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
        // 完整路径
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
     * folder初始化
     * 处理不限层级的路径
     * 如果只有一层，视为是文件
     * 如果有多层，最后一层视为文件，其余视为目录
     * 只处理数字键的数组元素，忽略其他元素
     *
     * @param array $url_router 路径数组（通常是 $_GET 数组）
     * @return string|false 处理后的路径字符串，失败返回false
     */
    private static function file_info($url_router)
    {
        // 如果路径为空，返回false
        if (empty($url_router)) {
            return false;
        }

        // 只获取数字键的数组元素，这些通常是路径部分
        $numeric_keys = array_filter(array_keys($url_router), 'is_int');

        // 如果没有数字键，返回false
        if (empty($numeric_keys)) {
            return false;
        }

        // 创建一个新数组来存储路径元素
        $url_routerElements = [];

        // 按照键的顺序排序
        sort($numeric_keys);

        // 只处理数字键的元素
        foreach ($numeric_keys as $key) {
            $value = $url_router[$key];

            // 跳过非字符串元素和空字符串
            if (!is_string($value) || trim($value) === '') {
                continue;
            }

            // 处理各种分隔符
            $processedItem = $value;

            // 处理问号（查询参数）
            if (strpos($processedItem, '?') !== false) {
                $processedItem = explode('?', $processedItem)[0];
            }

            // 处理井号（锚点）
            if (strpos($processedItem, '#') !== false) {
                $processedItem = explode('#', $processedItem)[0];
            }

            // 处理和号（查询参数）
            if (strpos($processedItem, '&') !== false) {
                $processedItem = explode('&', $processedItem)[0];
            }

            // 处理斜杠（路径分隔符）
            if (substr($processedItem, -1) === '/') {
                $processedItem = rtrim($processedItem, '/');
            }

            // 如果处理后的项目不为空，则添加到路径元素中
            if (trim($processedItem) !== '') {
                $url_routerElements[] = $processedItem;
            }
        }

        // 如果处理后的路径为空，返回false
        if (empty($url_routerElements)) {
            return false;
        }

        // 如果只有一层，视为文件
        if (count($url_routerElements) == 1) {
            return "{$url_routerElements[0]}.php";
        }

        // 处理多层路径：将最后一个元素作为文件，其余作为目录
        $lastIndex = count($url_routerElements) - 1;
        $directories = array_slice($url_routerElements, 0, $lastIndex);
        $file = $url_routerElements[$lastIndex];

        return implode("/", $directories) . "/{$file}.php";
    }
}
