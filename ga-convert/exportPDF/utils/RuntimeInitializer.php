<?php

namespace GAConvert\ExportPDF\utils;

/**
 * ExportPDF module runtime initialization
 *
 * Only handles runtime configuration required by the business module itself,
 * avoiding the introduction of business compatibility logic into system.php.
 */
class RuntimeInitializer
{
    /**
     * @var bool
     */
    private static $initialized = false;

    /**
     * Initialize the ExportPDF runtime environment
     */
    public static function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;
        self::initializeUtf8Locale();
    }

    /**
     * Set UTF-8 locale for shell escaping and external command execution
     *
     * Primarily used in Linux / Unix environments,
     * to prevent escapeshellarg from failing on Chinese paths due to incorrect locale settings.
     */
    private static function initializeUtf8Locale(): void
    {
        $candidates = [
            'zh_CN.UTF-8',
            'zh_CN.utf8',
            'C.UTF-8',
            'C.utf8',
            'en_US.UTF-8',
            'en_US.utf8',
        ];

        foreach ($candidates as $locale) {
            if (setlocale(LC_CTYPE, $locale) !== false) {
                return;
            }
        }
    }
}