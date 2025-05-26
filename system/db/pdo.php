<?php

namespace system\db;

/**
 * 数据库异常类
 */
class DatabaseException extends \Exception {}

/**
 * PDO 数据库连接类
 *
 * 支持数组形式插入，修改，删除批量操作
 * 插入返回lastID
 * 支持MySQL和SQLite数据库
 *
 * @version 3.0
 */
class pdo_db
{
    /**
     * PDO实例
     * @var \PDO
     */
    protected $_dbh = null;

    /**
     * 数据库类型
     * @var string
     */
    protected $_dbType = 'mysql';

    /**
     * 是否使用长连接
     * @var bool
     */
    protected $_pconnect = true;

    /**
     * 数据库主机
     * @var string
     */
    protected $_host = 'localhost';

    /**
     * 数据库端口
     * @var int
     */
    protected $_port = 3306;

    /**
     * 数据库用户名
     * @var string
     */
    protected $_user = 'root';

    /**
     * 数据库密码
     * @var string
     */
    protected $_pass = '';

    /**
     * 数据库名
     * @var string
     */
    protected $_dbName = null;

    /**
     * 最后一条SQL语句
     * @var string
     */
    protected $_sql = '';

    /**
     * 排序条件
     * @var string
     */
    protected $_order = '';

    /**
     * 查询条件
     * @var string
     */
    protected $_where = '';

    /**
     * 限制条件
     * @var string
     */
    protected $_limit = '';

    /**
     * 查询字段
     * @var string
     */
    protected $_field = '*';

    /**
     * 状态，0表示查询条件干净，1表示查询条件污染
     * @var int
     */
    protected $_clear = 0;

    /**
     * 事务指令数
     * @var int
     */
    protected $_trans = 0;

    /**
     * 字符集
     * @var string
     */
    protected $_charset = 'utf8mb4';

    /**
     * 初始化类
     * @param array $conf 数据库配置
     * @throws DatabaseException 如果PDO类不存在
     */
    public function __construct(array $conf)
    {
        if (!class_exists('PDO')) {
            throw new DatabaseException("PDO: class not exists.");
        }

        $default_conf = [
            'host' => 'localhost',
            'type' => 'mysql',
            'port' => 3306,
            'user' => 'root',
            'password' => null,
            'charset' => 'utf8mb4'
        ];

        $match_conf = array_merge($default_conf, $conf);

        $this->_host = $match_conf['host'];
        $this->_port = $match_conf['port'];
        $this->_user = $match_conf['user'];
        $this->_pass = $match_conf['password'];
        $this->_dbName = $match_conf['dbname'];
        $this->_dbType = $match_conf['type'];

        if (isset($match_conf['charset'])) {
            $this->_charset = $match_conf['charset'];
        }

        // 连接数据库
        $this->_connect();
    }

    /**
     * 连接数据库的方法
     * @throws DatabaseException 如果连接失败
     */
    protected function _connect()
    {
        try {
            if ($this->_dbType == 'sqlite') {
                // 数据库文件路径
                $dsn = $this->_dbType . ":" . $this->_host;
                // 创建 PDO 实例
                $this->_dbh = new \PDO($dsn);
            } else {
                $dsn = $this->_dbType . ':host=' . $this->_host . ';port=' . $this->_port . ';dbname=' . $this->_dbName;
                //持久化连接
                $options = $this->_pconnect ? array(\PDO::ATTR_PERSISTENT => true) : array();
                $this->_dbh = new \PDO($dsn, $this->_user, $this->_pass, $options);

                // 设置字符集
                $this->_dbh->exec("SET NAMES {$this->_charset}");
            }

            //设置如果sql语句执行错误则抛出异常，事务会自动回滚
            $this->_dbh->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            //禁用prepared statements的仿真效果(防SQL注入)
            $this->_dbh->setAttribute(\PDO::ATTR_EMULATE_PREPARES, false);
        } catch (\PDOException $e) {
            throw new DatabaseException('Database connection failed: ' . $e->getMessage());
        }
    }

    /**
     * 字段和表名添加 `符号
     * 保证指令中使用关键字不出错 针对mysql
     *
     * @param string $value 字段或表名
     * @return string 添加了反引号的字段或表名
     */
    protected function _addChar($value)
    {
        if ('*' == $value || false !== strpos($value, '(') || false !== strpos($value, '.') || false !== strpos($value, '`')) {
            //如果包含* 或者 使用了sql方法 则不作处理
        } elseif (false === strpos($value, '`')) {
            $value = '`' . trim($value) . '`';
        }
        return $value;
    }

    /**
     * 执行查询 主要针对 SELECT, SHOW 等指令
     *
     * @param string $sql SQL指令
     * @param array $params 参数绑定数组
     * @return array 查询结果
     * @throws DatabaseException 如果查询失败
     */
    protected function _doQuery($sql = '', $params = [])
    {
        $this->_sql = $sql;
        try {
            // prepare或者query 返回一个PDOStatement
            $pdostmt = $this->_dbh->prepare($this->_sql);
            $pdostmt->execute($params);
            return $pdostmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw new DatabaseException('Query failed: ' . $e->getMessage() . ' SQL: ' . $this->_sql);
        }
    }

    /**
     * 执行语句 针对 INSERT, UPDATE 以及DELETE,exec结果返回受影响的行数
     *
     * @param string $sql SQL指令
     * @param array $params 参数绑定数组
     * @return integer 受影响的行数
     * @throws DatabaseException 如果执行失败
     */
    protected function _doExec($sql = '', $params = [])
    {
        $this->_sql = $sql;
        try {
            if (empty($params)) {
                // 无参数，直接执行
                return $this->_dbh->exec($this->_sql);
            } else {
                // 有参数，使用prepare和execute
                $stmt = $this->_dbh->prepare($this->_sql);
                $stmt->execute($params);
                return $stmt->rowCount();
            }
        } catch (\PDOException $e) {
            throw new DatabaseException('Execute failed: ' . $e->getMessage() . ' SQL: ' . $this->_sql);
        }
    }

    /**
     * 执行SQL语句，自动判断进行查询或者执行操作
     *
     * @param string $sql SQL指令
     * @param array $params 参数绑定数组
     * @return mixed 查询结果或受影响的行数
     * @throws DatabaseException 如果执行失败
     */
    public function doSql($sql = '', $params = [])
    {
        $queryIps = 'INSERT|UPDATE|DELETE|REPLACE|CREATE|DROP|LOAD DATA|SELECT .* INTO|COPY|ALTER|GRANT|REVOKE|LOCK|UNLOCK';
        if (preg_match('/^\s*"?(' . $queryIps . ')\s+/i', $sql)) {
            return $this->_doExec($sql, $params);
        } else {
            // 查询操作
            return $this->_doQuery($sql, $params);
        }
    }

    /**
     * 获取最近一次查询的SQL语句
     *
     * @return string 执行的SQL
     */
    public function getLastSql()
    {
        return $this->_sql;
    }

    /**
     * 获取最后一次插入的ID
     *
     * @return string 最后插入的ID
     */
    public function getLastInsertId()
    {
        return $this->_dbh->lastInsertId();
    }

    /**
     * 插入方法
     *
     * @param string $tbName 操作的数据表名
     * @param array $data 字段-值的一维数组
     * @return array [受影响的行数,最后插入的ID]
     * @throws DatabaseException 如果执行失败
     *
     * @example
     * $str = array('age'=>13, 'sex'=>'man', 'job'=>'嘎');
     * $json = json_encode($str, JSON_UNESCAPED_UNICODE);
     * $arr = array('title'=>'嘎嘎', 'docu'=>'<p>你好</p>', 'capp'=>$json, 'time'=>time());
     * $res = $db->insert('ga', $arr);
     */
    public function insert($tbName, array $data)
    {
        try {
            $sql = $this->sqlCreate("insert", $tbName, $data);
            $result = $this->_doExec($sql);
            return array($result, $this->getLastInsertId());
        } catch (\PDOException $e) {
            throw new DatabaseException('Insert failed: ' . $e->getMessage() . ' SQL: ' . $this->_sql);
        }
    }
    /**
     * 删除方法
     *
     * @param string $tbName 操作的数据表名
     * @param string $where 删除条件,不允许为空. 如果要清空表,使用truncate
     * @param array $params 参数绑定数组 (可选)
     * @return int 受影响的行数
     * @throws DatabaseException 如果条件为空或执行失败
     *
     * @example
     * $res = $db->delete('ga', 'id=?', [5]);
     */
    public function delete($tbName, $where, $params = [])
    {
        // 安全考虑
        if (!trim($where)) {
            throw new DatabaseException('Delete condition cannot be empty');
        }

        try {
            $sql = $this->sqlCreate("delete", $tbName, "", $where);
            return $this->_doExec($sql, $params);
        } catch (\PDOException $e) {
            throw new DatabaseException('Delete failed: ' . $e->getMessage() . ' SQL: ' . $this->_sql);
        }
    }

    /**
     * 更新函数
     *
     * @param string $tbName 操作的数据表名
     * @param array $data 参数数组
     * @param string $where 更新条件
     * @param array $whereParams 条件参数绑定数组 (可选)
     * @return int 受影响的行数
     * @throws DatabaseException 如果条件为空或执行失败
     *
     * @example
     * $arr = array('title'=>'新标题');
     * $res = $db->update('ga', $arr, 'id=?', [4]);
     */
    public function update($tbName, $data, $where, $whereParams = [])
    {
        // where 不能为空
        if (!trim($where)) {
            throw new DatabaseException('Update condition cannot be empty');
        }

        try {
            $sql = $this->sqlCreate("update", $tbName, $data, $where);
            return $this->_doExec($sql, $whereParams);
        } catch (\PDOException $e) {
            throw new DatabaseException('Update failed: ' . $e->getMessage() . ' SQL: ' . $this->_sql);
        }
    }

    /**
     * 服务于insert,update,delete，生成SQL语句
     *
     * @param string $action 操作类型 (insert, update, delete)
     * @param string $table 表名
     * @param mixed $row 数据行 (用于insert和update)
     * @param string $where 条件 (用于update和delete)
     * @return string 生成的SQL语句
     */
    private function sqlCreate($action, $table, $row = "", $where = "")
    {
        $actionArr = array(
            "insert" => "insert into ",
            "update" => "update ",
            "delete" => "delete from "
        );

        $row = empty($row) ? "" : $this->rowCreate($row);
        $where = empty($where) ? "" : " where " . $where;
        $sql = $actionArr[$action] . $table . $row . $where;

        return $sql;
    }

    /**
     * 转义字符串，防止SQL注入
     *
     * @param mixed $value 需要转义的值
     * @return string 转义后的值
     */
    public function escape($value)
    {
        if (is_null($value)) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        // 使用PDO的quote方法转义字符串
        $quoted = $this->_dbh->quote($value);

        // 如果quote失败，使用addslashes作为备选方案
        if ($quoted === false) {
            return "'" . addslashes($value) . "'";
        }

        return $quoted;
    }

    /**
     * 构建SET子句
     *
     * @param array $row 数据行
     * @return string 构建的SET子句
     */
    private function rowCreate($row)
    {
        $sql_row = " set";
        foreach ($row as $key => $val) {
            if ($val === NULL) {
                // 如果值为NULL，则不加引号
                $sql_row .= " " . $key . "=NULL,";
            } else {
                // 其他值加引号，并进行安全处理
                $escapedVal = $this->escape($val);
                // 移除escape方法添加的引号，因为我们会自己添加
                if (substr($escapedVal, 0, 1) === "'" && substr($escapedVal, -1) === "'") {
                    $escapedVal = substr($escapedVal, 1, -1);
                }
                $sql_row .= " " . $key . "='" . $escapedVal . "',";
            }
        }
        return trim($sql_row, ",");
    }


    /**
     * 设置排序
     * @param mixed $option 排序条件数组 例:array('sort'=>'desc')
     * @return $this
     */
    public function order($option)
    {
        if ($this->_clear > 0)
            $this->_clear();
        $this->_order = ' order by ';
        if (is_string($option)) {
            $this->_order .= $option;
        } elseif (is_array($option)) {
            foreach ($option as $k => $v) {
                $order = $this->_addChar($k) . ' ' . $v;
                $this->_order .= isset($mark) ? ',' . $order : $order;
                $mark = 1;
            }
        }
        return $this;
    }

    /**
     * 取得数据表的字段信息
     * @param string $tbName 表名
     * @return array
     */
    protected function _tbFields($tbName)
    {
        $sql = 'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME="' . $tbName . '" AND TABLE_SCHEMA="' . $this->_dbName . '"';
        $stmt = $this->_dbh->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $ret = array();
        foreach ($result as $key => $value) {
            $ret[$value['COLUMN_NAME']] = 1;
        }
        return $ret;
    }

    /**
     * 设置查询字段
     * @param mixed $field 字段数组
     * @return $this
     */
    public function field($field)
    {
        if ($this->_clear > 0)
            $this->_clear();
        if (is_string($field)) {
            $field = explode(',', $field);
        }
        $nField = array_map(array($this, '_addChar'), $field);
        $this->_field = implode(',', $nField);
        return $this;
    }

    /**
     * 清理标记函数
     */
    protected function _clear()
    {
        $this->_where = '';
        $this->_order = '';
        $this->_limit = '';
        $this->_field = '*';
        $this->_clear = 0;
    }

    /**
     * 手动清理标记
     * @return $this
     */
    public function clearKey()
    {
        $this->_clear();
        return $this;
    }

    /**
     * 启动事务
     *
     * @return void
     * @throws DatabaseException 如果开启事务失败
     */
    public function startTrans()
    {
        try {
            // 数据rollback支持
            if ($this->_trans == 0) {
                $this->_dbh->beginTransaction();
            }
            $this->_trans++;
        } catch (\PDOException $e) {
            throw new DatabaseException('Start transaction failed: ' . $e->getMessage());
        }
    }

    /**
     * 用于非自动提交状态下面的查询提交
     *
     * @return boolean 提交成功返回true
     * @throws DatabaseException 如果提交失败
     */
    public function commit()
    {
        if ($this->_trans > 0) {
            try {
                $result = $this->_dbh->commit();
                $this->_trans = 0;
                return $result;
            } catch (\PDOException $e) {
                throw new DatabaseException('Commit failed: ' . $e->getMessage());
            }
        }
        return true;
    }

    /**
     * 事务回滚
     *
     * @return boolean 回滚成功返回true
     * @throws DatabaseException 如果回滚失败
     */
    public function rollback()
    {
        if ($this->_trans > 0) {
            try {
                $result = $this->_dbh->rollBack();
                $this->_trans = 0;
                return $result;
            } catch (\PDOException $e) {
                throw new DatabaseException('Rollback failed: ' . $e->getMessage());
            }
        }
        return true;
    }

    /**
     * 关闭连接
     * PHP 在脚本结束时会自动关闭连接。
     *
     * @return void
     */
    public function close()
    {
        $this->_dbh = null;
    }
}
