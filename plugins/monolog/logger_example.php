<?php
// 引入必要的文件
require_once dirname(dirname(dirname(__FILE__))) . '/system/system.php';
require_once __DIR__ . '/LogManager.class.php';

use Plugins\Monolog\LogManager;

// 创建一个默认的日志管理器实例
$logger = new LogManager('example');

// 1. 调试日志 - 用于开发过程中的详细信息，通常在生产环境中禁用
$logger->debug('数据库连接已建立', [
    'host' => 'localhost',
    'database' => 'example_db',
    'user' => 'db_user'
]);

// 2. 信息日志 - 记录正常操作的信息
$logger->info('用户已登录', [
    'user_id' => 123,
    'username' => 'john_doe',
    'ip' => '192.168.1.1'
]);

// 3. 通知日志 - 记录重要但不是错误的事件
$logger->notice('用户密码将在7天后过期', [
    'user_id' => 123,
    'username' => 'john_doe',
    'expiry_date' => '2023-07-01'
]);

// 4. 警告日志 - 记录可能导致问题的事件，但不是错误
$logger->warning('API请求速率接近限制', [
    'current_rate' => 95,
    'limit' => 100,
    'api' => 'example_api'
]);

// 5. 错误日志 - 记录运行时错误，不需要立即处理
$logger->error('数据库查询失败', [
    'query' => 'SELECT * FROM users WHERE id = ?',
    'params' => [123],
    'error_code' => 1045,
    'error_message' => 'Access denied for user'
]);

// 6. 严重错误日志 - 记录需要立即处理的错误
$logger->critical('支付处理失败', [
    'order_id' => 'ORD-12345',
    'amount' => 99.99,
    'payment_method' => 'credit_card',
    'error_code' => 'PAYMENT_FAILED'
]);

// 7. 警报日志 - 记录需要立即处理的错误，通常会触发通知
$logger->alert('检测到未授权的数据库访问', [
    'ip' => '203.0.113.1',
    'user_agent' => 'Mozilla/5.0...',
    'attempted_query' => 'DROP TABLE users'
]);

// 8. 紧急日志 - 记录系统不可用的情况
$logger->emergency('网站已宕机', [
    'error' => 'Cannot connect to database server',
    'server' => 'db-master-01',
    'timestamp' => time()
]);

// 9. 使用通用的log方法，指定日志级别
$logger->log('error', '自定义错误消息', [
    'custom_data' => 'some value'
]);

// 10. 创建一个为每个日志级别生成单独文件的日志管理器
$separateLogger = new LogManager(
    'separate_example',  // 日志记录器名称
    'app.log',           // 基础日志文件名
    'debug',             // 最低日志级别
    true                 // 为每个级别创建单独的文件
);

// 现在日志会写入到不同的文件中:
// - app.debug.log
// - app.info.log
// - app.notice.log
// - app.warning.log
// - app.error.log
// - app.critical.log
// - app.alert.log
// - app.emergency.log

$separateLogger->debug('这条消息会写入到 app.debug.log');
$separateLogger->error('这条消息会写入到 app.error.log');

// 11. 创建一个带有日志文件轮转的日志管理器
$rotatingLogger = new LogManager(
    'rotating_example',  // 日志记录器名称
    'rotating.log',      // 日志文件名
    'info',              // 最低日志级别
    false,               // 不为每个级别创建单独的文件
    30                   // 最多保留30个日志文件
);

// 当日志文件达到一定大小时，会自动创建新的日志文件:
// - rotating.log
// - rotating.log.1
// - rotating.log.2
// ...
// - rotating.log.30

$rotatingLogger->info('这条消息会写入到当前的轮转日志文件中');

echo "日志示例已完成，请查看日志文件。\n";
