<?php

namespace Plugins\Monolog;

require_once dirname(dirname(dirname(__FILE__))) . '/system/system.php';

// Include necessary files
require_once GA_COMPOSER_DIR . 'autoload.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;

/**
 * Log Manager Class
 *
 * Encapsulates logging functionality with support for custom log names, filenames, and log levels
 * Supports generating separate log files for different log levels
 *
 * Usage Examples:
 *
 * 1. Create a default log manager instance:
 * ```php
 * $logger = new LogManager();
 * $logger->debug('这是一条调试日志');
 * $logger->info('这是一条信息日志');
 * $logger->warning('这是一条警告日志');
 * $logger->error('这是一条错误日志', ['error_code' => 123]);
 * ```
 *
 * 2. Create a custom log manager instance with a specified name, filename, and log level:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'warning');
 * ```
 *
 * 3. Create a custom log manager instance that creates separate log files per log level:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'debug', true);
 * // Will generate api.debug.log, api.info.log, api.warning.log, api.error.log, etc.
 * ```
 *
 * 4. Create a custom log manager instance with a maximum number of retained log files:
 * ```php
 * $logger = new LogManager('api', 'api.log', 'info', false, 30);
 * // Retains a maximum of 30 log files; the oldest files are automatically deleted when exceeded
 * ```
 */
class LogManager
{
    /**
     * @var Logger Monolog logger instance
     */
    private $logger;

    /**
     * @var array Log level mapping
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
     * Constructor
     *
     * @param string $loggerName Logger name, defaults to 'normal'
     * @param string $logFileName Log filename, defaults to 'error.log'
     * @param string|Level $level Log level, defaults to 'info'
     * @param bool $separateLogFiles Whether to generate separate log files per log level, defaults to false
     * @param int $maxFiles Maximum number of retained log files, defaults to 7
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

        // Convert string level to Monolog\Level object
        if (is_string($level)) {
            $level = strtolower($level);
            $level = self::$levelMap[$level] ?? Level::Info;
        }

        if ($separateLogFiles) {
            // Create separate handlers for each log level
            foreach (self::$levelMap as $levelName => $levelObj) {
                $logFile = GA_CACHE_DIR . pathinfo($logFileName, PATHINFO_FILENAME) . '.' . $levelName . '.log';
                $handler = new StreamHandler($logFile, $levelObj, true, 0666);
                $handler->setFormatter($formatter);

                // Only process logs of the specified level
                $handler->setLevel($levelObj);

                $this->logger->pushHandler($handler);
            }
        } else {
            // Use a single log file
            $logFile = GA_CACHE_DIR . $logFileName;

            // Use RotatingFileHandler for log file rotation
            $handler = new RotatingFileHandler($logFile, $maxFiles, $level, true, 0666);
            $handler->setFormatter($formatter);

            $this->logger->pushHandler($handler);
        }
    }

    /**
     * Prepare log directory permissions
     */
    private function prepareLogDirectory(): void
    {
        if (!is_dir(GA_CACHE_DIR)) {
            @mkdir(GA_CACHE_DIR, 0777, true);
        }

        @chmod(GA_CACHE_DIR, 0777);
    }

    /**
     * Attempt to fix existing log file permissions for mixed Apache/CLI usage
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
     * Get the logger instance
     *
     * @return Logger
     */
    public function getLogger()
    {
        return $this->logger;
    }

    /**
     * Log a message
     *
     * @param string|Level $level Log level
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function log($level, $message, $context = [])
    {
        // Get caller information
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $caller = $trace[1] ?? $trace[0];

        // Add filename and line number to context
        $context['file'] = $caller['file'] ?? 'unknown';
        $context['line'] = $caller['line'] ?? 'unknown';

        // Convert string level to Monolog\Level object
        if (is_string($level)) {
            $level = strtolower($level);
            $level = self::$levelMap[$level] ?? Level::Info;
        }

        $this->logger->log($level, $message, $context);
    }

    /**
     * Log a debug message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function debug($message, $context = [])
    {
        $this->log(Level::Debug, $message, $context);
    }

    /**
     * Log an info message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function info($message, $context = [])
    {
        $this->log(Level::Info, $message, $context);
    }

    /**
     * Log a notice message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function notice($message, $context = [])
    {
        $this->log(Level::Notice, $message, $context);
    }

    /**
     * Log a warning message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function warning($message, $context = [])
    {
        $this->log(Level::Warning, $message, $context);
    }

    /**
     * Log an error message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function error($message, $context = [])
    {
        $this->log(Level::Error, $message, $context);
    }

    /**
     * Log a critical message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function critical($message, $context = [])
    {
        $this->log(Level::Critical, $message, $context);
    }

    /**
     * Log an alert message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function alert($message, $context = [])
    {
        $this->log(Level::Alert, $message, $context);
    }

    /**
     * Log an emergency message
     *
     * @param string $message Log message
     * @param array $context Context information
     * @return void
     */
    public function emergency($message, $context = [])
    {
        $this->log(Level::Emergency, $message, $context);
    }
}
