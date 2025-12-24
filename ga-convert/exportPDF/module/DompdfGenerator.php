<?php

/**
 * DompdfGenerator.php
 *
 * DOMPDF PDF生成器 - ExportPDF模块的核心组件
 *
 * 功能概述：
 * - 使用DOMPDF库将HTML内容转换为PDF文档（纯PHP实现，无需外部依赖）
 * - 支持中文字体自动检测、注册和缓存管理
 * - 提供强化的字体预热机制，解决首次转换中文乱码问题
 * - 支持复杂HTML结构和CSS样式渲染
 * - 提供表格优化和HTML结构修复功能
 *
 * 字体支持特性：
 * - 优先使用SimHei黑体（经过验证的稳定中文字体）
 * - 自动从assets/fonts目录加载字体文件
 * - 支持系统字体回退机制
 * - 强化的字体缓存预热和验证机制
 * - 字体子集化支持，控制PDF文件大小
 *
 * 核心解决方案：
 * - 多层字体缓存预热：通过多次迭代渲染确保字体缓存完整
 * - 内部缓存清理机制：清除DomPDF内部字体缓存避免状态不一致
 * - Dompdf实例重建：确保使用最新的字体配置
 * - 综合字体预加载：在实际转换前进行字体预热
 *
 * 使用示例：
 * ```php
 * // 基本使用
 * $generator = new DompdfGenerator(['format' => 'A4', 'orientation' => 'portrait']);
 * $success = $generator->convertFile('input.md', 'output.pdf');
 *
 * // 高级配置
 * $options = [
 *     'format' => 'A4',
 *     'orientation' => 'landscape',
 *     'margin' => [10, 10, 10, 10],
 *     'font_dir' => '/custom/fonts/path'
 * ];
 * $generator = new DompdfGenerator($options);
 * $result = $generator->generatePDF([
 *     'html' => '<h1>测试文档</h1><p>中文内容测试</p>',
 *     'title' => '测试PDF',
 *     'outputPath' => 'output.pdf'
 * ]);
 * ```
 *
 * @package GAConvert\ExportPDF\module
 * @author tiger
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

// 加载系统配置
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

use GAConvert\ExportPDF\utils\Logger;

class DompdfGenerator extends AbstractPDFGenerator
{
    /**
     * @var \Dompdf\Dompdf Dompdf核心实例
     *
     * 用于执行HTML到PDF的转换操作。
     * 该实例在初始化时会配置字体目录、缓存设置等关键参数。
     */
    private $dompdf;

    /**
     * @var \Dompdf\Options Dompdf配置选项对象
     *
     * 包含所有DOMPDF的配置参数，如：
     * - 字体目录和缓存设置
     * - HTML5解析器启用状态
     * - 字体子集化配置
     * - 安全相关设置（PHP代码执行、远程资源访问等）
     */
    private $dompdfOptions;

    /**
     * @var string|null 当前使用的中文字体名称
     *
     * 存储成功注册并验证的中文字体名称（如'simhei'）。
     * 该字体会用于所有中文内容的渲染。
     * null表示尚未检测到可用的中文字体。
     */
    private $usedChineseFont = null;

    /**
     * 构造函数 - 初始化DOMPDF生成器
     *
     * 创建DompdfGenerator实例并进行必要的初始化配置。
     * 会自动检测和注册中文字体，建立字体缓存机制。
     *
     * @param array $options 配置选项数组，支持以下参数：
     *   - format: 页面格式 (默认: 'A4')
     *   - orientation: 页面方向 (默认: 'portrait', 可选: 'landscape')
     *   - margin: 页边距 [top, right, bottom, left] (默认: [10, 10, 10, 10])
     *   - font_dir: 自定义字体目录路径 (默认: cache/fonts)
     *   - dompdf_options: DOMPDF特定选项数组
     *   - simplified_mode: 简化模式 (强制启用，避免字体嵌入问题)
     *
     * @throws \Exception 当DOMPDF库不可用时抛出异常
     *
     * @example
     * ```php
     * // 基本使用
     * $generator = new DompdfGenerator();
     *
     * // 自定义配置
     * $generator = new DompdfGenerator([
     *     'format' => 'A4',
     *     'orientation' => 'landscape',
     *     'margin' => [15, 15, 15, 15],
     *     'font_dir' => '/custom/fonts/path'
     * ]);
     * ```
     */
    public function __construct(array $options = [])
    {
        // 对于Dompdf生成器，始终启用简化模式，避免字体嵌入相关问题
        $options['simplified_mode'] = true;

        parent::__construct($options);

        // 检查 Dompdf 是否可用
        if ($this->isSupported()) {
            $this->initDompdf();
        }
    }

    /**
     * 从HTML生成PDF - 核心转换方法
     *
     * 这是DompdfGenerator的核心方法，负责将HTML内容转换为PDF文档。
     * 包含完整的字体预处理、HTML优化和PDF生成流程。
     *
     * 处理流程：
     * 1. 验证输入参数和环境支持
     * 2. 设置执行时间限制（5分钟）
     * 3. 预处理HTML（表格优化、CSS修复）
     * 4. 添加中文字体样式和编码声明
     * 5. 执行字体预加载（解决首次转换乱码问题）
     * 6. 加载HTML到DOMPDF并设置页面参数
     * 7. 渲染PDF并输出到文件或返回内容
     *
     * @param array $data 转换参数数组，包含以下字段：
     *   - html (string, 必需): 要转换的HTML内容
     *   - title (string, 可选): PDF文档标题
     *   - outputPath (string, 可选): 输出文件路径，如果不提供则返回PDF内容
     *
     * @return bool|string 转换结果：
     *   - 当提供outputPath时：成功返回true，失败返回false
     *   - 当不提供outputPath时：成功返回PDF二进制内容，失败返回false
     *
     * @throws \RuntimeException 当无法创建输出目录或写入文件时抛出异常
     *
     * @example
     * ```php
     * // 保存到文件
     * $result = $generator->generatePDF([
     *     'html' => '<h1>测试文档</h1><p>中文内容</p>',
     *     'title' => '测试PDF',
     *     'outputPath' => 'output.pdf'
     * ]);
     *
     * // 获取PDF内容
     * $pdfContent = $generator->generatePDF([
     *     'html' => '<h1>测试文档</h1><p>中文内容</p>',
     *     'title' => '测试PDF'
     * ]);
     * ```
     */
    public function generatePDF(array $data)
    {
        if (!$this->isSupported()) {
            return false;
        }

        if (!isset($data['html'])) {
            return false;
        }

        try {
            // 设置最大执行时间避免超时
            $originalTimeout = ini_get('max_execution_time');
            set_time_limit(300); // 设置为5分钟

            // 预处理 HTML，修复表格问题
            $html = $this->preprocessHtml($data['html']);

            // 准备 HTML，处理中文字体
            $html = $this->prepareHtml(
                $html,
                $data['title'] ?? $this->options['title']
            );

            // 强制指定文档编码
            if (strpos($html, '<meta charset') === false && strpos($html, 'Content-Type') === false) {
                $html = preg_replace('/<head>/i', '<head><meta charset="UTF-8">', $html);
            }

            // 使用简化版的字体样式（不嵌入字体）
            $html = $this->addSimplifiedChineseFontStyles($html);

            // 为 Dompdf 设置页面边距，避免内容紧贴纸张边缘导致右侧被裁剪
            $html = $this->addPageMarginStyles($html);

            // 如果是首次使用字体，进行字体预加载
            $this->ensureFontPreloaded($html);

            // 加载 HTML，确保正确的编码
            $this->dompdf->loadHtml($html, 'UTF-8');

            // 设置纸张大小和方向
            $this->dompdf->setPaper($this->options['format'], $this->options['orientation']);

            // 渲染 PDF
            $this->dompdf->render();

            // 恢复原始超时设置
            set_time_limit($originalTimeout);

            // 输出 PDF
            if (isset($data['outputPath'])) {
                // 将相对路径转换为绝对路径
                $outputPath = $this->getAbsolutePath($data['outputPath']);

                // 确保目录存在
                $outputDir = dirname($outputPath);
                if (!is_dir($outputDir)) {
                    if (!mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
                        throw new \RuntimeException("无法创建目录: " . $outputDir);
                    }
                }

                // 保存到文件
                $pdfContent = $this->dompdf->output();
                $bytes = file_put_contents($outputPath, $pdfContent);

                if ($bytes === false) {
                    throw new \RuntimeException("无法写入文件: " . $outputPath);
                }

                return true;
            } else {
                // 返回 PDF 内容
                return $this->dompdf->output();
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 将相对路径转换为绝对路径
     *
     * @param string $path 输入路径
     * @return string 绝对路径
     */
    private function getAbsolutePath(string $path): string
    {
        $path = $this->fixPath($path);

        // 如果已经是绝对路径，直接返回
        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        // 获取当前工作目录
        $cwd = getcwd();
        if ($cwd === false) {
            $cwd = dirname(dirname(dirname(__DIR__)));
        }

        // 组合路径，但避免在Windows系统上重复驱动器号
        if (DIRECTORY_SEPARATOR === '\\' && preg_match('/^[A-Z]:/i', $cwd) && !preg_match('/^[A-Z]:/i', $path)) {
            // Windows下处理相对路径，确保不重复添加驱动器
            $absolutePath = $cwd . DIRECTORY_SEPARATOR . $path;
        } else {
            $absolutePath = $path;
        }

        return $absolutePath;
    }

    /**
     * 判断路径是否为绝对路径
     *
     * @param string $path 路径
     * @return bool 是否为绝对路径
     */
    private function isAbsolutePath(string $path): bool
    {
        // Windows路径判断
        if (DIRECTORY_SEPARATOR === '\\') {
            return (strlen($path) > 1 && preg_match('/^[A-Z]:/i', $path)) || substr($path, 0, 2) === '\\\\';
        }

        // Unix路径判断
        return $path[0] === '/';
    }

    /**
     * 规范化路径
     *
     * @param string $path 路径
     * @return string 规范化后的路径
     */
    private function normalizePath(string $path): string
    {
        // 替换所有反斜杠为正斜杠
        $path = str_replace('\\', '/', $path);

        // 分割路径
        $parts = explode('/', $path);
        $absolutes = [];

        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                array_pop($absolutes);
            } else {
                $absolutes[] = $part;
            }
        }

        // 重新组合路径
        $path = implode('/', $absolutes);

        // 添加驱动器前缀（Windows）
        if (preg_match('/^[A-Z]:(.*)/', $parts[0], $matches)) {
            $path = $parts[0] . '/' . $path;
        } else if (substr($path, 0, 2) === '//') {
            // UNC路径
            $path = '//' . $path;
        } else if ($path[0] !== '/') {
            // 添加根路径标识
            $path = '/' . $path;
        }

        // 转换回系统分隔符
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);

        return $path;
    }



    /**
     * 检查环境是否支持 Dompdf
     *
     * @return bool 环境是否支持
     */
    public function isSupported(): bool
    {
        return class_exists('\\Dompdf\\Dompdf');
    }

    /**
     * 初始化 Dompdf
     */
    private function initDompdf(): void
    {
        try {
            // 创建 Dompdf 选项
            $this->dompdfOptions = new \Dompdf\Options();
            $this->dompdfOptions->set('isHtml5ParserEnabled', true);
            $this->dompdfOptions->set('isPhpEnabled', false);
            $this->dompdfOptions->set('isRemoteEnabled', true);

            // 启用 UTF-8 支持，并使用 print 媒体类型，
            // 这样 assets/css/github.css 中的 @media print 样式
            // （例如将 .markdown-body 的 max-width 设为 100%）
            // 会在生成 PDF 时生效，避免右侧内容被裁剪
            $this->dompdfOptions->set('defaultMediaType', 'print');
            // 重新启用字体子集化以减小PDF文件大小
            $this->dompdfOptions->set('isFontSubsettingEnabled', true);
            $this->dompdfOptions->set('tempDir', sys_get_temp_dir());
            // 允许访问整个项目目录下的本地资源（包括 assets/fonts 中的字体），
            // 同时保留 Dompdf 自身的 rootDir 作为额外的安全根目录
            $this->dompdfOptions->set('chroot', GA_PATH);

            // 设置字体缓存相关选项
            $this->dompdfOptions->set('fontHeightRatio', 1.1);
            $this->dompdfOptions->set('isJavascriptEnabled', false);

            // 尝试增加内存限制到512M (可能会受到服务器配置限制)
            ini_set('memory_limit', '512M');

            // 设置字体工作目录 - 使用 cache/fonts 存放生成的字体文件
            $fontDir = $this->options['font_dir'] ?? GA_CACHE_DIR . 'fonts';
            $fontDir = $this->fixPath($fontDir);
            if (!is_dir($fontDir)) {
                // 创建目录时使用 777 权限确保 CLI 和 Web 都能正常写入
                mkdir($fontDir, 0777, true);
                // 在某些系统上，mkdir 可能不会设置正确的权限，所以再次确保
                chmod($fontDir, 0777);
            }
            $this->dompdfOptions->setFontDir($fontDir);

            // 设置字体缓存目录 - 与字体目录相同
            $fontCache = $fontDir;
            $this->dompdfOptions->setFontCache($fontCache);

            // 创建 Dompdf 实例
            $this->dompdf = new \Dompdf\Dompdf($this->dompdfOptions);

            // 注册字体并确保缓存建立
            $this->ensureFontCacheReady();

            // 设置默认字体，优先使用成功注册的中文字体
            if ($this->usedChineseFont) {
                $this->dompdfOptions->set('defaultFont', $this->usedChineseFont);
            } else {
                // 如果没找到中文字体，使用默认
                $this->dompdfOptions->set('defaultFont', 'DejaVu Sans');
            }

            // 设置自定义选项
            if (isset($this->options['dompdf_options']) && is_array($this->options['dompdf_options'])) {
                foreach ($this->options['dompdf_options'] as $key => $value) {
                    $this->dompdfOptions->set($key, $value);
                }
            }
        } catch (\Exception $e) {
            // 捕获异常但不记录日志
        }
    }





    /**
     * 添加简化版的中文字体样式（不嵌入字体，仅声明字体族）
     *
     * @param string $html 原始HTML
     * @return string 处理后的HTML
     */
    private function addSimplifiedChineseFontStyles(string $html): string
    {
        // 使用通用中文字体族，不嵌入字体，并添加表格样式
        $fontStyle = "<style>
            body, p, div, span, h1, h2, h3, h4, h5, h6, table, td, th, ul, ol, li, dl, dt, dd, pre, code, blockquote {
                font-family: 'Microsoft YaHei', 'SimHei', 'SimSun', 'NSimSun', 'FangSong', 'STFangsong',
                             'STSong', 'STHeiti', 'STKaiti', 'Arial Unicode MS', 'PingFang SC',
                             sans-serif !important;
            }

            /* 表格样式优化，避免 DomPDF 问题 */
            table {
                border-collapse: separate !important;
                border-spacing: 0 !important;
                width: 100% !important;
                margin: 10px 0 !important;
            }

            table.dompdf-table {
                border: 1px solid #ddd !important;
            }

            table.dompdf-table th,
            table.dompdf-table td {
                border: 1px solid #ddd !important;
                padding: 8px !important;
                text-align: left !important;
                vertical-align: top !important;
            }

            table.dompdf-table th {
                background-color: #f5f5f5 !important;
                font-weight: bold !important;
            }

            /* 确保表格内容不会溢出 */
            table.dompdf-table td,
            table.dompdf-table th {
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                max-width: 200px !important;
            }
        </style>";

        // 插入到HTML的head部分
        if (strpos($html, '</head>') !== false) {
            $html = str_replace('</head>', $fontStyle . '</head>', $html);
        } else {
            // 如果没有</head>标签，尝试在开头添加完整的head标签
            if (strpos($html, '<html') !== false && strpos($html, '<head>') === false) {
                $html = preg_replace('/(<html[^>]*>)/i', '$1<head>' . $fontStyle . '</head>', $html);
            } else {
                // 如果没有html标签，添加基本HTML结构
                $html = "<!DOCTYPE html><html><head><meta charset=\"UTF-8\">" . $fontStyle . "</head><body>" . $html . "</body></html>";
            }
        }

        return $html;
    }

    /**
     *  e7 bd ae Dompdf  e7 9a 84 e9 a1 b5 e9 a1 be e8 bf 93 e5 8f 00 ef bc 9a @page  a0 a1 aeb 46 ef bc 8c
     *  e6 8c b5 e7 94 a8 e5 8f a3 e6 af a2 12 e9 a1 b5 e8 be 93 e5 8f 02 ef bc 8c e7 94 a8 e9 a1 b5 e5 8f b3 e5 82 00 e7 94 a8 e5 8f a3 e8 bf 87 e9 a6 b5 e5 8f 00
     */
    private function addPageMarginStyles(string $html): string
    {
        $margin = $this->options['margin'] ?? 20;

        if (is_array($margin)) {
            $top = (float)($margin[0] ?? 20);
            $right = (float)($margin[1] ?? $top);
            $bottom = (float)($margin[2] ?? $top);
            $left = (float)($margin[3] ?? $right);
        } else {
            $top = $right = $bottom = $left = (float)$margin;
        }

        $style = "<style>@page { margin: {$top}mm {$right}mm {$bottom}mm {$left}mm; }</style>";

        if (strpos($html, '</head>') !== false) {
            return str_replace('</head>', $style . '</head>', $html);
        }

        return $style . $html;
    }

    /**
     * 修复路径，确保路径格式正确并适用于当前平台
     *
     * @param string $path 需要修复的路径
     * @return string 修复后的路径
     */
    private function fixPath(string $path): string
    {
        // 统一替换所有正斜杠为当前系统的目录分隔符
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);

        // 在Windows系统上修复驱动器字母问题
        if (DIRECTORY_SEPARATOR === '\\') {
            // 修复缺少冒号的Windows驱动器字母格式 (比如 F\path 变成 F:\path)
            if (preg_match('/^([A-Za-z])\\\\/', $path) && strpos($path, ':') === false) {
                $path = substr($path, 0, 1) . ':' . substr($path, 1);
            }

            // 确保路径使用正确的目录分隔符
            $path = str_replace('/', '\\', $path);
        }

        return $path;
    }

    /**
     * 预处理 HTML，修复表格和其他 DomPDF 兼容性问题
     *
     * @param string $html 原始 HTML
     * @return string 处理后的 HTML
     */
    private function preprocessHtml(string $html): string
    {
        // 由于 DomPDF 2.0 在处理表格时存在严重 bug，我们将表格转换为简单格式
        $html = $this->convertTablesToSimpleFormat($html);

        // 移除可能导致问题的 CSS 属性
        $html = $this->removeProblematicCss($html);

        return $html;
    }

    /**
     * 将表格转换为简单格式，避免 DomPDF 的表格 bug
     *
     * @param string $html 原始 HTML
     * @return string 处理后的 HTML
     */
    private function convertTablesToSimpleFormat(string $html): string
    {
        // 使用正则表达式查找并替换表格
        return preg_replace_callback('/<table[^>]*>(.*?)<\/table>/s', function ($matches) {
            return $this->convertSingleTableToSimpleFormat($matches[0]);
        }, $html);
    }

    /**
     * 将单个表格转换为简单的 div 格式
     *
     * @param string $tableHtml 表格 HTML
     * @return string 转换后的 HTML
     */
    private function convertSingleTableToSimpleFormat(string $tableHtml): string
    {
        // 使用 DOMDocument 解析表格
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);

        // 包装表格以便正确解析
        $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $tableHtml . '</body></html>';
        $dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $table = $dom->getElementsByTagName('table')->item(0);
        if (!$table) {
            return $tableHtml; // 如果解析失败，返回原始内容
        }

        $result = '<div class="table-container" style="margin: 15px 0; border: 1px solid #ddd; padding: 10px;">';

        // 查找所有行
        $xpath = new \DOMXPath($dom);
        $rows = $xpath->query('.//tr', $table);

        $isFirstRow = true;
        foreach ($rows as $row) {
            $cells = $xpath->query('.//td | .//th', $row);

            if ($isFirstRow) {
                $result .= '<div class="table-header" style="font-weight: bold; background-color: #f5f5f5; padding: 8px; border-bottom: 2px solid #ddd; margin-bottom: 5px;">';
            } else {
                $result .= '<div class="table-row" style="padding: 5px 8px; border-bottom: 1px solid #eee;">';
            }

            $cellContents = [];
            foreach ($cells as $cell) {
                $cellContent = trim($cell->textContent);
                if (!empty($cellContent)) {
                    $cellContents[] = $cellContent;
                }
            }

            if ($isFirstRow) {
                $result .= implode(' | ', $cellContents);
            } else {
                $result .= implode(' | ', $cellContents);
            }

            $result .= '</div>';
            $isFirstRow = false;
        }

        $result .= '</div>';

        return $result;
    }

    /**
     * 修复表格结构，确保符合 DomPDF 的要求
     *
     * @param string $html 原始 HTML
     * @return string 修复后的 HTML
     */
    private function fixTableStructure(string $html): string
    {
        // 使用 DOMDocument 来正确处理 HTML 结构
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        // 抑制 HTML 解析警告
        libxml_use_internal_errors(true);

        // 加载 HTML，添加必要的编码声明
        $htmlWithEncoding = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $dom->loadHTML($htmlWithEncoding, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        // 查找所有表格
        $tables = $dom->getElementsByTagName('table');

        foreach ($tables as $table) {
            $this->fixSingleTable($table);
        }

        // 获取 body 内容
        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body) {
            $result = '';
            foreach ($body->childNodes as $node) {
                $result .= $dom->saveHTML($node);
            }
            return $result;
        }

        // 如果处理失败，返回原始 HTML
        return $html;
    }

    /**
     * 修复单个表格的结构
     *
     * @param \DOMElement $table 表格元素
     */
    private function fixSingleTable(\DOMElement $table): void
    {
        $dom = $table->ownerDocument;

        // 确保表格有 tbody
        $tbody = null;

        // 查找现有的 tbody
        foreach ($table->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                if ($child->nodeName === 'tbody') {
                    $tbody = $child;
                    break;
                }
            }
        }

        // 如果没有 tbody，创建一个
        if (!$tbody) {
            $tbody = $dom->createElement('tbody');

            // 将所有直接的 tr 元素移动到 tbody 中
            $trs = [];
            foreach ($table->childNodes as $child) {
                if ($child->nodeType === XML_ELEMENT_NODE && $child->nodeName === 'tr') {
                    $trs[] = $child;
                }
            }

            foreach ($trs as $tr) {
                $table->removeChild($tr);
                $tbody->appendChild($tr);
            }

            $table->appendChild($tbody);
        }

        // 确保每个 tr 都有足够的 td/th
        $this->normalizeTableRows($table);

        // 添加表格样式类
        $class = $table->getAttribute('class');
        if (empty($class)) {
            $table->setAttribute('class', 'dompdf-table');
        } else {
            $table->setAttribute('class', $class . ' dompdf-table');
        }
    }

    /**
     * 标准化表格行，确保每行都有相同数量的单元格
     *
     * @param \DOMElement $table 表格元素
     */
    private function normalizeTableRows(\DOMElement $table): void
    {
        $dom = $table->ownerDocument;
        $maxCols = 0;
        $rows = [];

        // 收集所有行并计算最大列数
        $xpath = new \DOMXPath($dom);
        $trNodes = $xpath->query('.//tr', $table);

        foreach ($trNodes as $tr) {
            $cols = 0;
            foreach ($tr->childNodes as $cell) {
                if (
                    $cell->nodeType === XML_ELEMENT_NODE &&
                    ($cell->nodeName === 'td' || $cell->nodeName === 'th') &&
                    $cell instanceof \DOMElement
                ) {
                    $colspan = $cell->getAttribute('colspan');
                    $cols += $colspan ? (int)$colspan : 1;
                }
            }
            $maxCols = max($maxCols, $cols);
            $rows[] = ['tr' => $tr, 'cols' => $cols];
        }

        // 为列数不足的行添加空单元格
        foreach ($rows as $rowData) {
            $tr = $rowData['tr'];
            $currentCols = $rowData['cols'];

            if ($currentCols < $maxCols) {
                $cellsToAdd = $maxCols - $currentCols;
                $isHeaderRow = false;

                // 检查是否是表头行
                foreach ($tr->childNodes as $cell) {
                    if ($cell->nodeType === XML_ELEMENT_NODE && $cell->nodeName === 'th') {
                        $isHeaderRow = true;
                        break;
                    }
                }

                $cellTag = $isHeaderRow ? 'th' : 'td';

                for ($i = 0; $i < $cellsToAdd; $i++) {
                    $emptyCell = $dom->createElement($cellTag, '&nbsp;');
                    $tr->appendChild($emptyCell);
                }
            }
        }
    }

    /**
     * 简化表格样式，移除 DomPDF 不支持的复杂样式
     *
     * @param string $html 原始 HTML
     * @return string 处理后的 HTML
     */
    private function simplifyTableStyles(string $html): string
    {
        // 移除复杂的 CSS 选择器和属性
        $html = preg_replace('/style\s*=\s*["\'][^"\']*border-collapse[^"\']*["\']/', '', $html);
        $html = preg_replace('/style\s*=\s*["\'][^"\']*table-layout[^"\']*["\']/', '', $html);

        return $html;
    }

    /**
     * 移除可能导致 DomPDF 问题的 CSS 属性
     *
     * @param string $html 原始 HTML
     * @return string 处理后的 HTML
     */
    private function removeProblematicCss(string $html): string
    {
        // 移除可能导致问题的 CSS 属性
        $problematicProperties = [
            'transform',
            'transition',
            'animation',
            'filter',
            'backdrop-filter',
            'clip-path',
            'mask',
            'mix-blend-mode'
        ];

        foreach ($problematicProperties as $property) {
            $html = preg_replace('/\b' . preg_quote($property) . '\s*:[^;]+;?/', '', $html);
        }

        return $html;
    }

    /**
     * 确保字体缓存已准备就绪
     * 在转换前检查并建立字体缓存，避免初次使用时的中文乱码问题
     */
    private function ensureFontCacheReady(): void
    {
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // 检查是否已有字体缓存
        if ($this->isFontCacheReady($fontDir)) {
            Logger::info("Font cache already exists, loading existing fonts");
            $this->loadExistingFonts();
            return;
        }

        Logger::info("Font cache not ready, initializing fonts...");

        // 注册字体并建立缓存
        $this->registerFonts();

        // 如果成功注册了字体，进行预热处理
        if ($this->usedChineseFont) {
            $this->warmupFontCache();
        }
    }

    /**
     * 检查字体缓存是否已准备就绪
     */
    private function isFontCacheReady(string $fontDir): bool
    {
        // 检查关键文件是否存在
        $installedFontsFile = $fontDir . DIRECTORY_SEPARATOR . 'installed-fonts.json';

        if (!file_exists($installedFontsFile)) {
            Logger::info("installed-fonts.json not found, cache not ready");
            return false;
        }

        // 检查 installed-fonts.json 内容
        $installedFonts = json_decode(file_get_contents($installedFontsFile), true);
        if (!isset($installedFonts['simhei'])) {
            Logger::info("simhei font not found in installed-fonts.json, cache not ready");
            return false;
        }

        // 检查 installed-fonts.json 中的路径是否有效
        // 如果路径是绝对路径但文件不存在，说明项目目录已改变，需要重新生成
        $needRegenerate = false;
        foreach ($installedFonts['simhei'] as $variant => $path) {
            // 如果是绝对路径（包含盘符或以 / 开头）
            if (preg_match('/^[A-Za-z]:/', $path) || strpos($path, '/') === 0) {
                // 检查文件是否存在（需要添加扩展名）
                $possibleExtensions = ['', '.ttf', '.ufm'];
                $fileExists = false;
                foreach ($possibleExtensions as $ext) {
                    if (file_exists($path . $ext)) {
                        $fileExists = true;
                        break;
                    }
                }

                if (!$fileExists) {
                    Logger::info("Font path in installed-fonts.json is invalid (old absolute path)", [
                        'variant' => $variant,
                        'path' => $path
                    ]);
                    $needRegenerate = true;
                    break;
                }
            }
        }

        if ($needRegenerate) {
            Logger::info("installed-fonts.json contains invalid paths, deleting and will regenerate");
            // 删除无效的缓存文件，让系统重新生成
            @unlink($installedFontsFile);
            return false;
        }

        // 检查是否有中文字体的所有必要缓存文件
        $requiredFiles = [
            'simhei_normal_*.ufm',
            'simhei_normal_*.ttf',
            'simhei_normal_*.ufm.json'
        ];

        foreach ($requiredFiles as $pattern) {
            $fullPattern = $fontDir . DIRECTORY_SEPARATOR . $pattern;
            $files = glob($fullPattern);
            if (empty($files)) {
                Logger::info("Required font cache file not found: {$pattern}");
                return false;
            }
        }

        Logger::info("Font cache is ready");
        return true;
    }

    /**
     * 加载现有的字体配置
     */
    private function loadExistingFonts(): void
    {
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // 检查已安装的字体
        $installedFontsFile = $fontDir . DIRECTORY_SEPARATOR . 'installed-fonts.json';
        if (file_exists($installedFontsFile)) {
            $installedFonts = json_decode(file_get_contents($installedFontsFile), true);
            if (isset($installedFonts['simhei'])) {
                $this->usedChineseFont = 'simhei';
                Logger::info("Loaded existing Chinese font: simhei");
            }
        }
    }

    /**
     * 预热字体缓存
     * 通过多次渲染包含各种中文字符的测试文档来确保字体缓存完全建立
     */
    private function warmupFontCache(): void
    {
        try {
            Logger::info("Warming up font cache with comprehensive Chinese characters...");

            $fontDir = $this->dompdfOptions->getFontDir();
            if (is_array($fontDir)) {
                $fontDir = $fontDir[0];
            }

            // 创建包含更全面中文字符的测试HTML，确保字体度量文件完整生成
            $testHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">
                <style>
                    body { font-family: ' . $this->usedChineseFont . ', serif; }
                    .test { font-size: 12pt; line-height: 1.5; }
                </style>
                </head><body>
                <div class="test">
                    <h1>测试标题 ExportPDF 模块使用手册</h1>
                    <p>常用汉字：中华人民共和国北京上海广州深圳天津重庆成都西安南京杭州苏州武汉长沙</p>
                    <p>标点符号：，。！？；：""（）【】《》〈〉「」</p>
                    <p>数字混合：2024年5月27日下午3点30分第1章第2节</p>
                    <p>特殊字符：￥€$¥%&*@#★☆○●◎◇◆□■△▲▽▼</p>
                    <p>英文混合：Hello World API PDF HTML CSS JavaScript PHP</p>
                    <p>技术词汇：编程开发测试部署运维监控日志配置优化性能</p>
                    <p>业务词汇：用户客户订单支付商品服务管理系统平台</p>
                </div>
                </body></html>';

            // 多次渲染以确保字体缓存完全建立
            for ($i = 0; $i < 5; $i++) {
                Logger::info("Font cache warmup iteration " . ($i + 1));

                // 创建新的 Dompdf 实例进行预热
                $tempDompdf = new \Dompdf\Dompdf($this->dompdfOptions);
                $tempDompdf->loadHtml($testHtml);
                $tempDompdf->setPaper('A4', 'portrait');
                $tempDompdf->render();

                // 强制保存字体缓存
                $this->forceFontCacheSave($tempDompdf);

                // 等待字体缓存文件写入
                usleep(300000); // 0.3秒

                // 验证字体缓存文件是否已生成
                if ($this->validateFontCacheFiles($fontDir)) {
                    Logger::info("Font cache files validated successfully after iteration " . ($i + 1));

                    // 额外进行一次验证渲染
                    $verifyDompdf = new \Dompdf\Dompdf($this->dompdfOptions);
                    $verifyDompdf->loadHtml($testHtml);
                    $verifyDompdf->setPaper('A4', 'portrait');
                    $verifyDompdf->render();

                    Logger::info("Font cache verification render completed");
                    break;
                }
            }

            // 最终验证
            if (!$this->validateFontCacheFiles($fontDir)) {
                Logger::warning("Font cache files validation failed after warmup");
            } else {
                Logger::info("Font cache warmup completed successfully");
            }
        } catch (\Exception $e) {
            Logger::warning("Font cache warmup failed, but continuing", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 强制保存字体缓存
     */
    private function forceFontCacheSave(\Dompdf\Dompdf $dompdf): void
    {
        try {
            // 获取字体度量对象
            $fontMetrics = $dompdf->getFontMetrics();

            // 强制保存字体家族缓存
            $fontMetrics->saveFontFamilies();

            // 强制清除内部字体缓存，确保下次使用时重新加载
            $this->clearInternalFontCache($dompdf);

            Logger::info("Font cache forcibly saved and internal cache cleared");
        } catch (\Exception $e) {
            Logger::warning("Failed to force save font cache", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 清除DomPDF内部字体缓存
     */
    private function clearInternalFontCache(\Dompdf\Dompdf $dompdf): void
    {
        try {
            // 获取Canvas对象
            $canvas = $dompdf->getCanvas();

            // 如果是CPDF canvas，清除其字体缓存
            if (method_exists($canvas, 'get_cpdf')) {
                $cpdf = $canvas->get_cpdf();
                if (is_object($cpdf) && property_exists($cpdf, 'fonts')) {
                    $cpdf->fonts = [];
                    Logger::info("CPDF internal font cache cleared");
                }
            }

            // 强制重新加载字体度量
            $fontMetrics = $dompdf->getFontMetrics();
            $fontMetrics->loadFontFamilies();

            Logger::info("Internal font cache cleared and font families reloaded");
        } catch (\Exception $e) {
            Logger::warning("Failed to clear internal font cache", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 验证字体缓存文件是否完整
     */
    private function validateFontCacheFiles(string $fontDir): bool
    {
        try {
            // 检查必要的字体缓存文件
            $requiredPatterns = [
                'simhei_normal_*.ufm',
                'simhei_normal_*.ufm.json'
            ];

            foreach ($requiredPatterns as $pattern) {
                $files = glob($fontDir . DIRECTORY_SEPARATOR . $pattern);
                if (empty($files)) {
                    Logger::info("Missing font cache file: {$pattern}");
                    return false;
                }

                // 检查文件是否为空
                foreach ($files as $file) {
                    if (filesize($file) < 100) { // 字体缓存文件应该有一定大小
                        Logger::info("Font cache file too small: {$file}");
                        return false;
                    }
                }
            }

            // 检查 installed-fonts.json 文件
            $installedFontsFile = $fontDir . DIRECTORY_SEPARATOR . 'installed-fonts.json';
            if (!file_exists($installedFontsFile)) {
                Logger::info("installed-fonts.json not found");
                return false;
            }

            $installedFonts = json_decode(file_get_contents($installedFontsFile), true);
            if (!isset($installedFonts['simhei'])) {
                Logger::info("simhei not found in installed-fonts.json");
                return false;
            }

            return true;
        } catch (\Exception $e) {
            Logger::warning("Font cache validation failed", ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 等待字体缓存文件生成
     */
    private function waitForFontCacheGeneration(string $fontFamily, string $fontDir): void
    {
        $maxWaitTime = 5; // 最大等待5秒
        $checkInterval = 0.1; // 每0.1秒检查一次
        $waited = 0;

        Logger::info("Waiting for font cache generation for {$fontFamily}...");

        while ($waited < $maxWaitTime) {
            // 检查字体缓存文件是否已生成
            $patterns = [
                $fontFamily . '_normal_*.ufm',
                $fontFamily . '_normal_*.ufm.json'
            ];

            $allFilesExist = true;
            foreach ($patterns as $pattern) {
                $files = glob($fontDir . DIRECTORY_SEPARATOR . $pattern);
                if (empty($files)) {
                    $allFilesExist = false;
                    break;
                }

                // 检查文件大小
                foreach ($files as $file) {
                    if (filesize($file) < 50) {
                        $allFilesExist = false;
                        break 2;
                    }
                }
            }

            // 同时检查 installed-fonts.json 文件
            $installedFontsFile = $fontDir . DIRECTORY_SEPARATOR . 'installed-fonts.json';
            if (!file_exists($installedFontsFile)) {
                $allFilesExist = false;
            } else {
                $installedFonts = json_decode(file_get_contents($installedFontsFile), true);
                if (!isset($installedFonts[$fontFamily])) {
                    $allFilesExist = false;
                }
            }

            if ($allFilesExist) {
                Logger::info("Font cache files generated successfully for {$fontFamily} after {$waited}s");
                return;
            }

            usleep($checkInterval * 1000000); // 转换为微秒
            $waited += $checkInterval;
        }

        Logger::warning("Font cache generation timeout for {$fontFamily} after {$maxWaitTime}s");
    }

    /**
     * 确保字体预加载
     * 在实际转换前进行字体预加载，避免首次使用时的乱码问题
     */
    private function ensureFontPreloaded(string $html): void
    {
        if (!$this->usedChineseFont) {
            return; // 没有中文字体，跳过
        }

        try {
            Logger::info("Performing comprehensive font preload...");

            // 强制重新创建 Dompdf 实例，确保使用最新的字体缓存
            $this->recreateDompdfInstance();

            // 创建一个包含实际内容样本的预加载HTML
            $preloadHtml = $this->createPreloadHtml($html);

            // 使用当前的 Dompdf 实例进行预加载（而不是临时实例）
            $this->dompdf->loadHtml($preloadHtml, 'UTF-8');
            $this->dompdf->setPaper($this->options['format'], $this->options['orientation']);

            // 渲染但不输出，只是为了触发字体度量计算
            $this->dompdf->render();

            // 重新创建 Dompdf 实例用于实际转换
            $this->recreateDompdfInstance();

            Logger::info("Font preload completed successfully");
        } catch (\Exception $e) {
            Logger::warning("Font preload failed, but continuing", [
                'error' => $e->getMessage()
            ]);
            // 如果预加载失败，确保重新创建实例
            $this->recreateDompdfInstance();
        }
    }

    /**
     * 重新创建 Dompdf 实例
     * 确保使用最新的字体缓存和配置
     */
    private function recreateDompdfInstance(): void
    {
        try {
            // 保存当前使用的字体
            $currentFont = $this->usedChineseFont;

            // 重新创建 Dompdf 实例
            $this->dompdf = new \Dompdf\Dompdf($this->dompdfOptions);

            // 恢复字体设置
            $this->usedChineseFont = $currentFont;

            Logger::info("Dompdf instance recreated successfully");
        } catch (\Exception $e) {
            Logger::warning("Failed to recreate Dompdf instance", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 创建用于字体预加载的HTML
     */
    private function createPreloadHtml(string $originalHtml): string
    {
        // 提取原始HTML中的中文字符样本
        $chineseChars = $this->extractChineseCharacters($originalHtml);

        // 创建包含这些字符的简化HTML
        $preloadHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">
            <style>
                body { font-family: ' . $this->usedChineseFont . ', serif; font-size: 12pt; }
            </style>
            </head><body>
            <div>
                <h1>字体预加载测试</h1>
                <p>中文字符样本：' . $chineseChars . '</p>
                <p>常用标点：，。！？；：""（）【】</p>
                <p>数字混合：2024年5月27日</p>
            </div>
            </body></html>';

        return $preloadHtml;
    }

    /**
     * 从HTML中提取中文字符
     */
    private function extractChineseCharacters(string $html): string
    {
        // 移除HTML标签
        $text = strip_tags($html);

        // 提取中文字符
        preg_match_all('/[\x{4e00}-\x{9fff}]+/u', $text, $matches);

        $chineseChars = implode('', $matches[0]);

        // 限制长度，避免预加载HTML过大
        if (mb_strlen($chineseChars) > 200) {
            $chineseChars = mb_substr($chineseChars, 0, 200);
        }

        // 如果没有提取到中文字符，使用默认样本
        if (empty($chineseChars)) {
            $chineseChars = '中华人民共和国北京上海广州深圳天津重庆成都西安南京杭州';
        }

        return $chineseChars;
    }

    /**
     * 注册字体
     */
    private function registerFonts(): void
    {
        // 获取字体目录
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // 设置字体优先顺序 - 只保留经过验证的SimHei黑体
        $priorityFonts = [
            'simhei.ttf' => 'simhei'  // 使用经过验证的黑体字体
        ];

        // 从 assets/fonts 读取静态字体文件，生成的文件保存到 cache/fonts
        $assetsPath = $this->fixPath(GA_PATH . 'assets' . DIRECTORY_SEPARATOR . 'fonts');

        // 首先尝试注册 assets/fonts 目录中的静态字体文件
        foreach ($priorityFonts as $fontFile => $fontFamily) {
            // 检查 assets/fonts 目录中的静态字体文件
            $possiblePaths = [
                $assetsPath . DIRECTORY_SEPARATOR . $fontFile,
                $assetsPath . DIRECTORY_SEPARATOR . 'base' . DIRECTORY_SEPARATOR . $fontFile,
                $assetsPath . DIRECTORY_SEPARATOR . strtolower($fontFamily) . DIRECTORY_SEPARATOR . $fontFile
            ];

            foreach ($possiblePaths as $staticFontPath) {
                $staticFontPath = $this->fixPath($staticFontPath);
                if (file_exists($staticFontPath)) {
                    // 注册字体（DOMPDF 会自动在 fontDir 中生成处理后的文件）
                    if ($this->registerFont($fontFamily, $staticFontPath, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        Logger::info("Successfully registered font from assets", [
                            'font_family' => $fontFamily,
                            'source_path' => $staticFontPath,
                            'work_dir' => $fontDir
                        ]);
                        return; // 成功注册就返回
                    }
                }
            }
        }

        // 如果内部字体都不可用，尝试系统字体
        if (!$this->usedChineseFont) {
            $this->findAndRegisterSystemFonts();
        }
    }

    /**
     * 查找并注册系统字体
     */
    private function findAndRegisterSystemFonts(): void
    {
        // 获取字体目录
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // 尝试从系统字体目录复制中文字体
        $systemFontDirs = [
            'C:' . DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'local' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'Library' . DIRECTORY_SEPARATOR . 'Fonts'
        ];

        // 只查找SimHei黑体字体
        $chineseFonts = [
            'simhei.ttf' => 'simhei' // 黑体
        ];

        foreach ($systemFontDirs as $systemFontDir) {
            $systemFontDir = $this->fixPath($systemFontDir);
            if (!is_dir($systemFontDir)) {
                continue;
            }

            foreach ($chineseFonts as $fontFile => $fontFamily) {
                $systemFontPath = $this->fixPath($systemFontDir . DIRECTORY_SEPARATOR . $fontFile);

                if (file_exists($systemFontPath)) {
                    // 直接注册系统字体，DOMPDF 会在 fontDir 中生成处理后的文件
                    if ($this->registerFont($fontFamily, $systemFontPath, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        Logger::info("Successfully registered system font", [
                            'font_family' => $fontFamily,
                            'source_path' => $systemFontPath,
                            'work_dir' => $fontDir
                        ]);
                        return; // 成功注册一个字体就返回
                    }
                }
            }
        }
    }

    /**
     * 注册字体到Dompdf
     *
     * @param string $fontFamily 字体名称
     * @param string $fontPath 字体文件完整路径
     * @param string $fontDir 字体工作目录（生成的文件保存位置）
     * @return bool 是否成功注册
     */
    private function registerFont(string $fontFamily, string $fontPath, string $fontDir): bool
    {
        try {
            $fontPath = $this->fixPath($fontPath);
            $fontDir = $this->fixPath($fontDir);

            if (!file_exists($fontPath)) {
                return false;
            }

            // 使用fontlib注册字体
            if (class_exists('\\Dompdf\\FontMetrics')) {
                $fontMetrics = new \Dompdf\FontMetrics($this->dompdf->getCanvas(), $this->dompdfOptions);

                // 注册各种风格以确保全面支持
                $styles = [
                    ['family' => $fontFamily, 'style' => 'normal', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold', 'weight' => 'bold'],
                    ['family' => $fontFamily, 'style' => 'italic', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold_italic', 'weight' => 'bold']
                ];

                foreach ($styles as $style) {
                    // 注册字体，DOMPDF 会自动在 fontDir 中生成处理后的文件
                    $fontMetrics->registerFont($style, $fontPath);
                }

                // 等待字体缓存文件生成
                $this->waitForFontCacheGeneration($fontFamily, $fontDir);

                // 强制加载字体，确保字体度量信息立即可用
                try {
                    $fontMetrics->getFont($fontFamily, 'normal');
                    Logger::info("Font loaded and verified", ['font_family' => $fontFamily]);
                } catch (\Exception $e) {
                    Logger::warning("Font registered but failed to load", [
                        'font_family' => $fontFamily,
                        'error' => $e->getMessage()
                    ]);
                }

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Logger::warning("Failed to register font", [
                'font_family' => $fontFamily,
                'font_path' => $fontPath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
