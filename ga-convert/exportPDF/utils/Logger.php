<?php

/**
 * Logger.php
 *
 * ExportPDF模块日志管理器 - 统一的日志记录工具
 *
 * 功能概述：
 * 提供ExportPDF模块专用的日志记录功能，基于Monolog库实现。
 * 支持分级日志记录，根据系统配置的调试级别自动调整日志详细程度。
 *
 * 日志级别系统：
 * - 级别1: 只记录致命错误和转换失败
 * - 级别2: 记录警告信息 + 级别1内容
 * - 级别3: 记录所有转换信息 + 级别1+2内容
 *
 * 特色功能：
 * - 自动根据GA_DEBUG_LEVEL常量调整日志级别
 * - 提供转换过程专用的日志方法
 * - 单例模式确保日志记录器的一致性
 * - 支持结构化日志记录（上下文信息）
 *
 * 日志文件：
 * - 文件名: pdf-converter-YYYY-MM-DD.log
 * - 位置: cache/目录
 * - 保留: 30个历史文件
 *
 * 使用示例：
 * ```php
 * // 记录转换开始
 * Logger::conversionStarted('input.md', 'output.pdf', 'DompdfGenerator');
 *
 * // 记录警告
 * Logger::warning('Font cache not ready', ['font' => 'simhei']);
 *
 * // 记录转换成功
 * Logger::conversionSucceeded('input.md', 'output.pdf', 1.23);
 *
 * // 记录致命错误
 * Logger::fatal('PDF generation failed', ['error' => $exception->getMessage()]);
 * ```
 *
 * @package GAConvert\ExportPDF\utils
 * @author tiger
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\utils;

// 加载系统配置
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// 加载 LogManager 类
require_once dirname(dirname(dirname(__DIR__))) . '/plugins/monolog/LogManager.class.php';

use Plugins\Monolog\LogManager;

/**
 * 日志管理器工厂类
 */
class Logger
{
    /**
     * @var LogManager|null 日志管理器实例
     */
    private static $instance = null;

    /**
     * @var array 调试级别对应的 Monolog 级别映射
     */
    private static $levelMapping = [
        1 => 'error',    // 只记录致命错误和转码失败
        2 => 'warning',  // 记录警告 + 1级内容
        3 => 'info'      // 记录所有转码信息 + 1+2级内容
    ];

    /**
     * 安全执行日志写入；失败时降级到 error_log，不中断主流程
     */
    private static function safeWrite(callable $callback, string $fallbackMessage, array $context = []): void
    {
        try {
            $callback(self::getInstance());
        } catch (\Throwable $e) {
            $contextText = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            error_log('[pdf-converter logger fallback] ' . $fallbackMessage . $contextText . ' | logger error: ' . $e->getMessage());
        }
    }

    /**
     * 获取日志管理器实例（单例模式）
     *
     * @return LogManager
     */
    public static function getInstance(): LogManager
    {
        if (self::$instance === null) {
            $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
            $monologLevel = self::$levelMapping[$debugLevel] ?? 'warning';

            self::$instance = new LogManager(
                'pdf-converter',           // 日志记录器名称
                'pdf-converter.log',       // 日志文件名
                $monologLevel,             // 日志级别
                false,                     // 不分离日志文件
                30                         // 保留30个日志文件
            );
        }

        return self::$instance;
    }

    /**
     * 记录致命错误（级别1）
     *
     * @param string $message 错误消息
     * @param array $context 上下文信息
     */
    public static function fatal(string $message, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 1) {
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->error($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 记录转码失败（级别1）
     *
     * @param string $message 错误消息
     * @param array $context 上下文信息
     */
    public static function conversionFailed(string $message, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 1) {
            $formattedMessage = "[CONVERSION_FAILED] " . $message;
            self::safeWrite(function (LogManager $logger) use ($formattedMessage, $context) {
                $logger->error($formattedMessage, $context);
            }, $formattedMessage, $context);
        }
    }

    /**
     * 记录警告信息（级别2）
     *
     * @param string $message 警告消息
     * @param array $context 上下文信息
     */
    public static function warning(string $message, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 2) {
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->warning($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 记录转码开始信息（级别3）
     *
     * @param string $inputFile 输入文件
     * @param string $outputFile 输出文件
     * @param string $generator 生成器类型
     * @param array $context 上下文信息
     */
    public static function conversionStarted(string $inputFile, string $outputFile, string $generator, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 3) {
            $message = "[CONVERSION_STARTED] Converting {$inputFile} to {$outputFile} using {$generator}";
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->info($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 记录转码成功信息（级别3）
     *
     * @param string $inputFile 输入文件
     * @param string $outputFile 输出文件
     * @param float $duration 转换耗时（秒）
     * @param array $context 上下文信息
     */
    public static function conversionSucceeded(string $inputFile, string $outputFile, float $duration = 0, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 3) {
            $message = "[CONVERSION_SUCCEEDED] Successfully converted {$inputFile} to {$outputFile}";
            if ($duration > 0) {
                $message .= " in {$duration}s";
            }
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->info($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 记录一般信息（级别3）
     *
     * @param string $message 信息消息
     * @param array $context 上下文信息
     */
    public static function info(string $message, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 3) {
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->info($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 记录调试信息（级别3）
     *
     * @param string $message 调试消息
     * @param array $context 上下文信息
     */
    public static function debug(string $message, array $context = []): void
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        if ($debugLevel >= 3) {
            self::safeWrite(function (LogManager $logger) use ($message, $context) {
                $logger->debug($message, $context);
            }, $message, $context);
        }
    }

    /**
     * 获取当前调试级别
     *
     * @return int
     */
    public static function getDebugLevel(): int
    {
        return defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
    }

    /**
     * 获取调试级别描述
     *
     * @return string
     */
    public static function getDebugLevelDescription(): string
    {
        $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
        $descriptions = [
            1 => 'Level 1: Fatal errors and conversion failures only',
            2 => 'Level 2: Warnings + Level 1',
            3 => 'Level 3: All conversion info + Level 1+2'
        ];

        return $descriptions[$debugLevel] ?? 'Unknown level';
    }
}
