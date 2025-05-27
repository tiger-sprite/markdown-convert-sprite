<?php
/**
 * PDFGeneratorFactory.php
 *
 * PDF生成器工厂类 - ExportPDF模块的生成器创建工厂
 *
 * 功能概述：
 * 负责创建和管理不同类型的PDF生成器实例。提供统一的创建接口，
 * 支持自动选择最佳生成器或手动指定生成器类型。
 *
 * 支持的生成器类型：
 * - dompdf: 基于DOMPDF库的纯PHP实现（推荐，稳定性好）
 * - wkhtmltopdf: 基于wkhtmltopdf的高质量渲染（需要外部程序）
 * - auto: 自动选择最佳可用的生成器
 *
 * 设计模式：
 * 采用工厂模式，封装了生成器的创建逻辑，提供了：
 * - 环境兼容性检查
 * - 自动回退机制
 * - 统一的错误处理
 *
 * 使用示例：
 * ```php
 * // 自动选择最佳生成器
 * $generator = PDFGeneratorFactory::create('auto');
 *
 * // 指定使用DOMPDF
 * $generator = PDFGeneratorFactory::create('dompdf', ['format' => 'A4']);
 *
 * // 指定使用wkhtmltopdf
 * $generator = PDFGeneratorFactory::create('wkhtmltopdf', ['orientation' => 'landscape']);
 * ```
 *
 * @package GAConvert\ExportPDF\module
 * @author tiger
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

/**
 * PDF生成器工厂类
 *
 * 提供统一的PDF生成器创建接口，支持多种生成器类型的创建和管理。
 * 包含环境检查和自动选择功能。
 */
class PDFGeneratorFactory
{
    /**
     * 创建PDF生成器 - 工厂核心方法
     *
     * 根据指定的类型创建相应的PDF生成器实例。支持自动选择最佳生成器
     * 或手动指定特定类型的生成器。
     *
     * 自动选择策略（type='auto'时）：
     * 1. 优先选择DOMPDF（纯PHP实现，稳定性好，无外部依赖）
     * 2. 回退到wkhtmltopdf（高质量渲染，需要外部程序）
     * 3. 如果都不可用则抛出异常
     *
     * @param string $type 生成器类型，支持以下值：
     *   - 'auto': 自动选择最佳可用的生成器（推荐）
     *   - 'dompdf': 强制使用DOMPDF生成器
     *   - 'wkhtmltopdf': 强制使用wkhtmltopdf生成器
     *
     * @param array $options 生成器配置选项，支持以下参数：
     *   - format: 页面格式 (默认: 'A4')
     *   - orientation: 页面方向 (默认: 'portrait')
     *   - margin: 页边距数组 [top, right, bottom, left]
     *   - font_dir: 字体目录路径
     *   - 其他生成器特定选项
     *
     * @return PDFGeneratorInterface 创建的PDF生成器实例
     *
     * @throws \RuntimeException 当指定的生成器不支持或没有可用生成器时
     * @throws \InvalidArgumentException 当提供无效的生成器类型时
     *
     * @example
     * ```php
     * // 自动选择（推荐）
     * $generator = PDFGeneratorFactory::create('auto');
     *
     * // 指定DOMPDF并配置选项
     * $generator = PDFGeneratorFactory::create('dompdf', [
     *     'format' => 'A4',
     *     'orientation' => 'portrait',
     *     'margin' => [10, 10, 10, 10]
     * ]);
     *
     * // 指定wkhtmltopdf
     * $generator = PDFGeneratorFactory::create('wkhtmltopdf', [
     *     'format' => 'A3',
     *     'orientation' => 'landscape'
     * ]);
     * ```
     */
    public static function create(string $type = 'auto', array $options = []): PDFGeneratorInterface
    {
        // 自动选择最佳生成器
        if ($type === 'auto') {
            // 首先尝试 Dompdf（推荐，稳定性好）
            $dompdf = new DompdfGenerator($options);
            if ($dompdf->isSupported()) {
                return $dompdf;
            }

            // 然后尝试 Wkhtmltopdf
            $wkhtmltopdf = new WkhtmltopdfGenerator($options);
            if ($wkhtmltopdf->isSupported()) {
                return $wkhtmltopdf;
            }

            throw new \RuntimeException('No supported PDF generator found');
        }

        // 根据类型创建生成器
        switch (strtolower($type)) {
            case 'wkhtmltopdf':
                $generator = new WkhtmltopdfGenerator($options);
                if (!$generator->isSupported()) {
                    throw new \RuntimeException('Wkhtmltopdf is not supported in this environment');
                }
                return $generator;

            case 'dompdf':
                $generator = new DompdfGenerator($options);
                if (!$generator->isSupported()) {
                    throw new \RuntimeException('Dompdf is not supported in this environment');
                }
                return $generator;

            default:
                throw new \InvalidArgumentException("Unsupported PDF generator type: {$type}. Supported types: 'dompdf', 'wkhtmltopdf'");
        }
    }
}
