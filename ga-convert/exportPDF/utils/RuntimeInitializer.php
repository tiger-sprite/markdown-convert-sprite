<?php

namespace GAConvert\ExportPDF\utils;

/**
 * ExportPDF 模块运行时初始化
 *
 * 仅处理业务模块自身需要的运行时配置，
 * 避免把业务兼容逻辑放进 system.php。
 */
class RuntimeInitializer
{
    /**
     * @var bool
     */
    private static $initialized = false;

    /**
     * 初始化 ExportPDF 运行时环境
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
     * 为 shell 转义和外部命令执行设置 UTF-8 locale
     *
     * 主要用于 Linux / Unix 环境下，
     * 避免 escapeshellarg 处理中文路径时因 locale 不正确而失败。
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