<?php

/**
 * Logger.php
 *
 * ExportPDF module log manager - Unified logging utility
 *
 * Overview:
 * Provides ExportPDF module-specific logging functionality, built on the Monolog library.
 * Supports tiered logging, automatically adjusting verbosity based on the system-configured debug level.
 *
 * Log Level System:
 * - Level 1: Fatal errors and conversion failures only
 * - Level 2: Warnings + Level 1 content
 * - Level 3: All conversion info + Level 1+2 content
 *
 * Features:
 * - Automatically adjusts log level based on the GA_DEBUG_LEVEL constant
 * - Provides dedicated log methods for the conversion process
 * - Singleton pattern ensures logger consistency
 * - Supports structured logging (context information)
 *
 * Log Files:
 * - File name: pdf-converter-YYYY-MM-DD.log
 * - Location: cache/ directory
 * - Retention: 30 historical files
 *
 * Usage Examples:
 * ```php
 * // Log conversion start
 * Logger::conversionStarted('input.md', 'output.pdf', 'DompdfGenerator');
 *
 * // Log a warning
 * Logger::warning('Font cache not ready', ['font' => 'simhei']);
 *
 * // Log conversion success
 * Logger::conversionSucceeded('input.md', 'output.pdf', 1.23);
 *
 * // Log a fatal error
 * Logger::fatal('PDF generation failed', ['error' => $exception->getMessage()]);
 * ```
 *
 * @package GAConvert\ExportPDF\utils
 * @author adam
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\utils;

// Load system configuration
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// Load LogManager class
require_once dirname(dirname(dirname(__DIR__))) . '/plugins/monolog/LogManager.class.php';

use Plugins\Monolog\LogManager;

/**
 * Logger Manager Factory Class
 */
class Logger
{
    /**
     * @var LogManager|null Logger manager instance
     */
    private static $instance = null;

    /**
     * @var array Debug level to Monolog level mapping
     */
    private static $levelMapping = [
        1 => 'error',    // Log fatal errors and conversion failures only
        2 => 'warning',  // Log warnings + level 1 content
        3 => 'info'      // Log all conversion info + level 1+2 content
    ];

    /**
     * Safely execute log writes; fall back to error_log on failure without interrupting the main flow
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
     * Get the logger manager instance (singleton pattern)
     *
     * @return LogManager
     */
    public static function getInstance(): LogManager
    {
        if (self::$instance === null) {
            $debugLevel = defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
            $monologLevel = self::$levelMapping[$debugLevel] ?? 'warning';

            self::$instance = new LogManager(
                'pdf-converter',           // Logger name
                'pdf-converter.log',       // Log file name
                $monologLevel,             // Log level
                false,                     // Do not split log files
                30                         // Retain 30 log files
            );
        }

        return self::$instance;
    }

    /**
     * Log a fatal error (Level 1)
     *
     * @param string $message Error message
     * @param array $context Context information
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
     * Log a conversion failure (Level 1)
     *
     * @param string $message Error message
     * @param array $context Context information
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
     * Log a warning message (Level 2)
     *
     * @param string $message Warning message
     * @param array $context Context information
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
     * Log conversion start info (Level 3)
     *
     * @param string $inputFile Input file
     * @param string $outputFile Output file
     * @param string $generator Generator type
     * @param array $context Context information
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
     * Log conversion success info (Level 3)
     *
     * @param string $inputFile Input file
     * @param string $outputFile Output file
     * @param float $duration Conversion duration (seconds)
     * @param array $context Context information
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
     * Log general info (Level 3)
     *
     * @param string $message Info message
     * @param array $context Context information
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
     * Log debug info (Level 3)
     *
     * @param string $message Debug message
     * @param array $context Context information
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
     * Get the current debug level
     *
     * @return int
     */
    public static function getDebugLevel(): int
    {
        return defined('GA_DEBUG_LEVEL') ? GA_DEBUG_LEVEL : 2;
    }

    /**
     * Get the debug level description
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
