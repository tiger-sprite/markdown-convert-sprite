<?php

namespace Plugins\Monolog;

require_once dirname(dirname(dirname(__FILE__))) . '/system/system.php';

// 引入必要的文件
require_once GA_COMPOSER_DIR . 'autoload.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;

/**
 * 日志管理类
 *
 * 封装了日志记录功能，支持自定义日志名称、文件名和日志级别
 * 支持根据不同的日志级别生成不同的日志文件
 *
 * 使用示例:
 *
 * 1. 创建一个默认的日志管理器实例:
 * ```php
 * $logger = new LogManager();
 * $logger->debug('这是一条调试日志');
 * $logger->info('这是一条信息日志');
 * $logger->warning('这是一条警告日志');
 * $logger->error('这是一条错误日志', ['error_code' => 123]);
 * ```
 *
 * 2. 创建一个自定义的日志管理器实例，指定名称、文件名和日志级别:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'warning');
 * ```
 *
 * 3. 创建一个自定义的日志管理器实例，为每个日志级别创建单独的日志文件:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'debug', true);
 * // 将生成 api.debug.log, api.info.log, api.warning.log, api.error.log 等文件
 * ```
 *
 * 4. 创建一个自定义的日志管理器实例，指定最大保留的日志文件数量:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'info', false, 30);
 * // 最多保留30个日志文件，超过后会自动删除最旧的文件
 * ```
 */
class LogManager
{
    /**
     * @var Logger Monolog日志实例
     */
    private $logger;

    /**
     * @var array 日志级别映射
     */
    private static $levelMap = [
        'debug' => Level::Debug,
        'info' => Level::Info,
        'notice' => Level::Notice,
        'warning' => Level::Warning,
        'error' => Level::Error,
        'critical' => Level::Critical,
        'alert' => Level::Alert,
        'emergency' => Level::Emergency
    ];

    /**
     * 构造函数
     *
     * @param string $loggerName 日志记录器名称，默认为 'normal'
     * @param string $logFileName 日志文件名，默认为 'error.log'
     * @param string|Level $level 日志级别，默认为 'info'
     * @param bool $separateLogFiles 是否根据日志级别生成不同的日志文件，默认为 false
     * @param int $maxFiles 最大保留的日志文件数量，默认为 7
     */
    public function __construct(
        $loggerName = 'normal',
        $logFileName = 'error.log',
        $level = 'info',
        $separateLogFiles = false,
        $maxFiles = 7
    ) {
        $this->logger = new Logger($loggerName);
        $dateFormat = "Y-m-d H:i:s";
        $output = "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";
        $formatter = new LineFormatter($output, $dateFormat);

        $this->prepareLogDirectory();
        $this->fixExistingLogPermissions($logFileName);

        // 将字符串级别转换为 Monolog\Level 对象
        if (is_string($level)) {
            $level = strtolower($level);
            $level = self::$levelMap[$level] ?? Level::Info;
        }

        if ($separateLogFiles) {
            // 为每个日志级别创建单独的处理器
            foreach (self::$levelMap as $levelName => $levelObj) {
                $logFile = GA_CACHE_DIR . pathinfo($logFileName, PATHINFO_FILENAME) . '.' . $levelName . '.log';
                $handler = new StreamHandler($logFile, $levelObj, true, 0666);
                $handler->setFormatter($formatter);

                // 只处理特定级别的日志
                $handler->setLevel($levelObj);

                $this->logger->pushHandler($handler);
            }
        } else {
            // 使用单一日志文件
            $logFile = GA_CACHE_DIR . $logFileName;

            // 使用 RotatingFileHandler 实现日志文件轮转
            $handler = new RotatingFileHandler($logFile, $maxFiles, $level, true, 0666);
            $handler->setFormatter($formatter);

            $this->logger->pushHandler($handler);
        }
    }

    /**
     * 准备日志目录权限
     */
    private function prepareLogDirectory(): void
    {
        if (!is_dir(GA_CACHE_DIR)) {
            @mkdir(GA_CACHE_DIR, 0777, true);
        }

        @chmod(GA_CACHE_DIR, 0777);
    }

    /**
     * 尽量修复已有日志文件权限，便于 Apache / CLI 混合使用
     */
    private function fixExistingLogPermissions(string $logFileName): void
    {
        $baseName = pathinfo($logFileName, PATHINFO_FILENAME);
        $patterns = [
            GA_CACHE_DIR . $baseName . '.log',
            GA_CACHE_DIR . $baseName . '-*.log',
            GA_CACHE_DIR . $baseName . '.*.log',
        ];

        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                @chmod($file, 0666);
            }
        }
    }

    /**
     * 获取日志记录器实例
     *
     * @return Logger
     */
    public function getLogger()
    {
        return $this->logger;
    }

    /**
     * 记录日志
     *
     * @param string|Level $level 日志级别
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function log($level, $message, $context = [])
    {
        // 获取调用者的信息
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $caller = $trace[1] ?? $trace[0];

        // 添加文件名和行号到上下文
        $context['file'] = $caller['file'] ?? 'unknown';
        $context['line'] = $caller['line'] ?? 'unknown';

        // 将字符串级别转换为 Monolog\Level 对象
        if (is_string($level)) {
            $level = strtolower($level);
            $level = self::$levelMap[$level] ?? Level::Info;
        }

        $this->logger->log($level, $message, $context);
    }

    /**
     * 记录调试日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function debug($message, $context = [])
    {
        $this->log(Level::Debug, $message, $context);
    }

    /**
     * 记录信息日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function info($message, $context = [])
    {
        $this->log(Level::Info, $message, $context);
    }

    /**
     * 记录通知日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function notice($message, $context = [])
    {
        $this->log(Level::Notice, $message, $context);
    }

    /**
     * 记录警告日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function warning($message, $context = [])
    {
        $this->log(Level::Warning, $message, $context);
    }

    /**
     * 记录错误日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function error($message, $context = [])
    {
        $this->log(Level::Error, $message, $context);
    }

    /**
     * 记录严重错误日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function critical($message, $context = [])
    {
        $this->log(Level::Critical, $message, $context);
    }

    /**
     * 记录警报日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function alert($message, $context = [])
    {
        $this->log(Level::Alert, $message, $context);
    }

    /**
     * 记录紧急日志
     *
     * @param string $message 日志消息
     * @param array $context 上下文信息
     * @return void
     */
    public function emergency($message, $context = [])
    {
        $this->log(Level::Emergency, $message, $context);
    }
}
