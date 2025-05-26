<?php

namespace system\db;
// 引入system\common命名空间下的函数
use function system\common\file_read as cache_read;
use function system\common\file_write as cache_write;

require_once(__DIR__ . '/../function.php');
?>
<?php
/**
	文本数据库封装类
	2019.11.11
	v 1.0
	-------
	2022.08.09
	v 1.20
	针对php8.1.8做兼容处理
	-------
	2024.12.12
	v 1.25
	新增了命名空间
	-------
	操作流程
	！ 必须先通过init()函数初始化一个是数据库，即表结构
	通过句柄get，set方式读写数据。set可操作新增或者修改x数据
	drop可删除数据
	by adam
 */
class fl_db
{
    /**
		数据库详细配置
		没有必要可以不做修改
		--------------
		FL_DB_BASE 数据库扩展名
		FL_DB_TABLE_FIELD 数据库格式/每行分隔符
		FL_DB_TABLE_ROW   数据库格式/每列分隔符
		FL_DB_BREAK  PHP 分隔符
     */
    function __construct($info = [])
    {
        //默认配置
        $normal = array("FL_DB_BASE" => '.db.php', "FL_DB_TABLE_FIELD" => "\t\t", "FL_DB_TABLE_ROW" => PHP_EOL, "FL_DB_BREAK" => '<?php die("forbidden");?>');
        //如果外部有配置系统mearge一下		
        $result = @array_merge($normal, $info);
        //
        // 数据库扩展名
        //
        @define("FL_DB_BASE", $result['FL_DB_BASE']);
        //
        // 数据库格式
        // 每行&每列的分隔符
        //
        @define("FL_DB_TABLE_FIELD", $result['FL_DB_TABLE_FIELD']);
        @define("FL_DB_TABLE_ROW", $result['FL_DB_TABLE_ROW']);
        //
        // PHP 分隔符
        //
        @define("FL_DB_BREAK", $result['FL_DB_BREAK']);
    }
    /**
     * 创建数据库工具
		 $folders 数据库目录
		 $db 数据库名称
		 $data 初始化数据库内容（通常是数据库表头）
		 -------------
		 ！数据库默认创建两个字段 index和ext，后期写入句柄也会默认处理这两个字段的值
     */
    public function init($request)
    {
        $folders = trim($request['folders']);
        $db = trim($request['db']);
        $data = $request['data'];
        $db_file = $folders . '/' . fl::TBL($db) . FL_DB_BASE;
        // 如果项目不存在则创建        
        if (!is_dir($folders)) {
            mkdir($folders);
        }
        // 初始化数据库		
        if (is_file($db_file) == true) {
            $res['res'] = 0;
            $res['data'] = '数据库[<b>' . $db_file . '</b>]已存在，请手动删除后再次创建';
            return $res;
        }
        // index和ext默认创建，在这里剔除
        unset($data['index'], $data['ext']);
        //拼接字符串
        $header = FL_DB_BREAK . FL_DB_TABLE_ROW;
        $str = 'index' . FL_DB_TABLE_FIELD . implode(FL_DB_TABLE_FIELD, $data) . FL_DB_TABLE_FIELD . 'ext' . FL_DB_TABLE_ROW;
        // 保存数据
        $data_res = cache_write(array(
            'path' => $db_file,
            'str' => $header . $str,
            'type' => 'w+'
        ));
        if ($data_res == false) {
            $res['res'] = 0;
            $res['data'] = '数据初始化失败';
            return $res;
        }
        $res['res'] = 1;
        $res['data'] = '数据初始化成功';
        return $res;
    }
    /**
     * 读取数据库
		folders 项目目录
     * db 数据库
		$filter 字段过滤漆 array ('uid'=>1) 查询uid=1的数据
		! filter 后期需要优化支持二维数组进行多个条件过滤
     */
    public function get_DB($request, $filter = null)
    {
        $folders = $request['folders'];
        $db = trim($request['db']);
        $base = [];
        // 数据库文件
        $db_file = $folders . '/' . fl::TBL($db) . FL_DB_BASE;
        // 初始化数据库
        if (is_file($db_file) == false) {
            $res['res'] = 0;
            $res['data'] = $db_file . '数据库不存在';
            return $res;
        }
        $data = $this->db_engine($db_file);
        // 通过筛选条件
        if (is_array($filter) && is_array($data['data']) &&  count($data['data']) > 0) {
            foreach ($data['data'] as $k => $v) {
                if ($v[array_keys($filter)[0]] == array_values($filter)[0]) {
                    $base[] = $v;
                }
            }
        } else {
            $base = $data['data'];
        }
        // 无数据
        if (!is_array($base) || count($base) < 1) {
            $res['res'] = 0;
            $res['data'] = [];
            return $res;
        }
        $res['res'] = 1;
        $res['data'] = $base;
        return $res;
    }

    /**
     * 新增&修改数据
     * folders 项目目录
     * db 数据库
		method new / update （默认new）
		data 存储的数据内容 (array)
     */
    public function set_DB($request)
    {
        $folders = trim($request['folders']);
        $db = trim($request['db']);
        $method = isset($request['method']) && trim($request['method']) == 'update' ? 'update' : 'new';
        $data = $request['data'];
        // 数据库文件
        $db_file = $folders . '/' . fl::TBL($db) . FL_DB_BASE;
        // 初始化数据库
        if (is_file($db_file) == false) {
            $res['res'] = 0;
            $res['data'] = $db_file . '数据库不存在';
            return $res;
        }
        $base = $this->db_engine($db_file);

        //
        // data 数据必须是二维数组
        //
        if (count($data) == count($data, 1)) {
            $res['res'] = 0;
            $res['data'] = '写入数据[ $data ]必须是二维数组';
            return $res;
        }

        //
        // 修改数据
        //
        if ($method == 'update') {
            $is_match = false;
            if (count($base['data']) > 0) {
                foreach ($base['data'] as $k => $v) {
                    foreach ($data as $x => $y) {
                        if ($v['index'] == $y['index']) {
                            $y['ext'] = isset($y['ext']) ? $y['ext'] : 'NULL';
                            $v = $y;
                            $is_match = true;
                        }
                    }
                    $new_data[] = $v;
                }
                $new_array = $new_data;
            }
            if ($is_match == false) {
                $res['res'] = 0;
                $res['data'] = '查无结果';
                return $res;
            }
        }
        //
        // 新增数据
        //
        else {
            // 给index降序排列，获取当前最大的index值
            $index_by = 0;
            if (is_array($base['data']) && count($base['data']) > 0) {
                array_multisort(array_column($base['data'], 'index'), SORT_DESC, SORT_NUMERIC, $base['data']);
                $index_by = intval($base['data'][0]['index']);
            }
            foreach ($data as $k => $v) {
                // 将新数据补充字段				
                $v['index'] = $index_by + 1 + $k;
                $v['ext'] = isset($v['ext']) ? $v['ext'] : 'NULL';
                $new_data[] = $v;
            }
            // 数据库已有数据，合并数组即可
            if (is_array($base['data']) && count($base['data']) > 0) {
                $new_array = array_merge($base['data'], $new_data);
            }
            // 数据库没有数据，直接添加
            else {
                $new_array = $new_data;
            }
        }

        //
        // 校验插入数据的有效性       
        //
        $equal_res = $this->array_equal($base['header'], $new_array);
        if ($equal_res == false) {
            $res['res'] = 0;
            $res['data'] = '写入数组的索引键值与数据库字段不相符';
            return $res;
        }
        //
        // 内部处理
        //
        $res = $this->AS_DB(
            array(
                "folders" => $folders,
                "db" => $db
            ),
            array(
                'header' => $base['header'],
                'data' => $equal_res
            )
        );
        return $res;
    }

    /**
     * 删除数据（支持数组）
     */
    public function drop_DB($request)
    {
        $folders = trim($request['folders']);
        $db = trim($request['db']);
        $id_arr = $request['data'];
        // 数据库文件
        $db_file = $folders . '/' . fl::TBL($db) . FL_DB_BASE;
        // 初始化数据库
        if (is_file($db_file) == false) {
            $res['res'] = 0;
            $res['data'] = $db_file . '数据库不存在';
            return $res;
        }
        // 查找数据
        $db_info = $this->db_engine($db_file);
        $is_match = false;
        if (count($db_info['data']) > 0) {
            foreach ($db_info['data'] as $k => $v) {
                foreach ($id_arr as $a) {
                    if ($v['index'] == $a) {
                        unset($db_info['data'][$k]);
                        $is_match = true;
                    }
                }
            }
        }
        if ($is_match == false) {
            $res['res'] = 0;
            $res['data'] = '查无结果';
            return $res;
        }
        //
        // 内部处理
        //
        $res = $this->AS_DB(
            array(
                "folders" => $folders,
                "db" => $db
            ),
            array(
                'header' => $db_info['header'],
                'data' => $db_info['data']
            )
        );
        return $res;
    }

    /**
     * 数据库独有标识
     */
    private function TBL($str)
    {
        return '[' . $str . ']';
    }
    /**
     * 生活激活码
     * 随机生成一个 N位的随机字符串
     * 默认为13位
     */
    private function noise_code($r = 13)
    {
        $new_code = array(0, 1, 2, 3, 4, 5, 6, 7, 8, 9);
        // 生成字符串
        for ($i = 0; $i < $r; $i++) {
            $res .= $new_code[rand(0, 9)];
        }
        return $res;
    }
    /**
     * 按照数据库存储格式将数据录入
     * $db_arr
     * folders 项目名称
     * db 数据库名称
	 -------
     * $data_arr
     * break   文件头
     * header	数据表
     * data	 存储数据
     */
    private function AS_DB($db_arr, $data_arr)
    {
        $folders = $db_arr['folders'];
        $db = $db_arr['db'];
        $header = $data_arr['header'];
        $data = $data_arr['data'];
        $str_data = null;
        // 数据库文件
        $db_file = $folders . '/' . fl::TBL($db) . FL_DB_BASE;
        // 升序排列数据
        asort($header);
        if (count($data) > 0) {
            //按照index索引正序排列（看数据库时候顺眼点）
            array_multisort(array_column($data, 'index'), SORT_ASC, SORT_NUMERIC, $data);
            //
            //合并数据并转换成字符串	
            //
            foreach ($data as $k => $v) {
                // 升序排列数据
                ksort($v);
                //转换成字符串
                $str_data .= implode(FL_DB_TABLE_FIELD, $v) . FL_DB_TABLE_ROW;
            }
        }
        // 整理成据存储格式
        $str =
            // PHP 分隔符
            FL_DB_BREAK . FL_DB_TABLE_ROW .
            // 表头
            implode(FL_DB_TABLE_FIELD, $header) . FL_DB_TABLE_ROW .
            // 数据
            $str_data;
        // 保存数据
        $data_res = cache_write(array(
            'path' => $db_file,
            'str' => $str,
            'type' => 'w+'
        ));
        if ($data_res == true) {
            $res['res'] = 1;
            $res['data'] = '数据保存成功';
            return $res;
        }
        $res['res'] = 0;
        $res['data'] = '数据保存失败';
        return $res;
    }
    /**
		针对字段含有的敏感字做转义处理
		去除每个字段的两边空格，数据为空系统使用 NULL 补充。（注意NULL存入文本时实际是字符串）		
		校验数据库表头与插入数组的索引是否完全一致 / false
		数据验证无误系统返回重新整理的数据
     */
    private function array_equal($header, $arr)
    {
        //敏感字符串
        $bad_str = array(FL_DB_BASE => '&php', FL_DB_TABLE_FIELD => '&#32;', FL_DB_TABLE_ROW => '&#32;', FL_DB_BREAK => '&#32;', '<' => '&#60;', '>' => '&#62;', '\'' => '&#39;', '\"' => '&#34;');
        foreach ($arr as $k => $v) {
            //
            // 去除每个字段的两边空格
            // 数据为空系统使用 NULL 补充
            //
            $v = array_map(function ($arr) {
                $arr = trim($arr);
                if ($arr == '') {
                    $arr = 'NULL';
                }
                return $arr;
            }, $v);

            //
            // 校验数据库表头与插入数组的索引是否完全一致 
            //
            $tmp_k = array_keys($v);
            $is_match = false;
            if (is_array($header) && is_array($tmp_k) && count($header) == count($tmp_k) && array_diff($header, $tmp_k) === array_diff($tmp_k, $header)) {
                $is_match = true;
            }
            if ($is_match == false) {
                return false;
            }
            //
            // 针对字段含有的敏感字做转义处理
            //
            $new_arr[] = str_replace(array_keys($bad_str), array_values($bad_str), $v);
        }
        return $new_arr;
    }
    /**
     * 数据结构引擎
     */
    private function db_engine($db)
    {
        // 
        // 初始化数据库内容
        $str = cache_read($db);
        // 
        // 去除php定界符
        // 转换成可用数据
        $str = str_replace(FL_DB_BREAK . FL_DB_TABLE_ROW, '', $str);
        $h_tmp = explode(FL_DB_TABLE_ROW, $str);
        $db_tmp = $base = [];
        // 遍历数据
        foreach ($h_tmp as $k => $v) {
            // 第一行为表头
            if ($k == 0) {
                $r_tmp = explode(FL_DB_TABLE_FIELD, $v);
            } else {
                $db_tmp[] = explode(FL_DB_TABLE_FIELD, $v);
            }
        }
        // 组合新格式数据
        if (count($db_tmp) > 0) {
            foreach ($db_tmp as $v) {
                $base[] = @array_combine($r_tmp, $v);
            }
        }
        // 数据库表头
        $res['header'] = $r_tmp;
        // 存储数据
        $res['data'] = $base;
        return $res;
    }
}
?>