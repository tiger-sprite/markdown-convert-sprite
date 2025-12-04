<?php

/**
 * AbstractPDFGenerator.php
 *
 * PDF 生成器抽象类
 */

namespace GAConvert\ExportPDF\module;

// 加载系统配置
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// 加载 Logger 类
require_once __DIR__ . '/../utils/Logger.php';

use GAConvert\ExportPDF\utils\Logger;

abstract class AbstractPDFGenerator implements PDFGeneratorInterface
{
    /**
     * @var array 配置选项
     */
    protected $options;

    /**
     * @var string 模板路径
     */
    protected $templatePath;

    /**
     * @var string CSS 路径
     */
    protected $cssPath;

    /**
     * @var MarkdownParser Markdown 解析器
     */
    protected $markdownParser;

    /**
     * @var string 最终输出路径
     */
    protected $finalOutputPath;

    /**
     * @var string 路径验证消息
     */
    protected $pathValidationMessage;

    /**
     * 构造函数
     *
     * @param array $options 配置选项
     */
    public function __construct(array $options = [])
    {
        $this->options = array_merge([
            'format' => 'A4',
            'orientation' => 'portrait',
            'margin' => 20,
            'title' => 'Markdown Document',
            // 默认覆盖已存在的文件，避免频繁生成 (1).pdf、(2).pdf 等
            'overwrite_existing' => true
        ], $options);

        $basePath = dirname(dirname(dirname(__DIR__)));
        $this->templatePath = $options['templatePath'] ?? $basePath . '/assets/templates/default.html';
        $this->cssPath = $options['cssPath'] ?? $basePath . '/assets/css/github.css';

        $this->markdownParser = new MarkdownParser();
    }

    /**
     * 从 Markdown 生成 PDF
     *
     * @param array $data 包含 markdown, title, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
     */
    public function generateFromMarkdown(array $data)
    {
        $startTime = microtime(true);
        $inputInfo = $data['inputFile'] ?? 'markdown content';
        $outputPath = $data['outputPath'] ?? 'memory';
        $generatorType = get_class($this);

        // 记录转换开始
        try {
            Logger::conversionStarted($inputInfo, $outputPath, $generatorType);
        } catch (\Exception $e) {
            // 如果日志记录失败，不影响转换过程
            error_log("Logger error: " . $e->getMessage());
        }

        if (!isset($data['markdown'])) {
            try {
                Logger::fatal('Missing required parameter: markdown', $data);
            } catch (\Exception $e) {
                error_log("Logger error: " . $e->getMessage());
            }
            return false;
        }

        try {
            // 验证输出路径
            if (isset($data['outputPath'])) {
                $validationResult = $this->validateOutputPath($data['outputPath']);
                if (!$validationResult['success']) {
                    Logger::conversionFailed('Output path validation failed: ' . $validationResult['message'], [
                        'input' => $inputInfo,
                        'output' => $data['outputPath']
                    ]);
                    return false;
                }
                // 更新为验证后的输出路径（可能已被重命名）
                $data['outputPath'] = $validationResult['path'];
                $this->finalOutputPath = $validationResult['path'];
                $this->pathValidationMessage = $validationResult['message'];

                // 如果路径被重命名，记录警告
                if ($data['outputPath'] !== $outputPath) {
                    Logger::warning('Output path was renamed: ' . $validationResult['message'], [
                        'original' => $outputPath,
                        'renamed' => $data['outputPath']
                    ]);
                }
            }

            // 解析 Markdown 为 HTML
            $result = $this->markdownParser->parse($data['markdown']);

            // 如果提供了输入文件路径，转换HTML中的相对图片路径为绝对路径
            if (isset($data['inputFile']) && file_exists($data['inputFile'])) {
                $result['html'] = $this->convertRelativeImagePaths($result['html'], $data['inputFile']);
            }

            // 生成 PDF
            $pdfResult = $this->generatePDF([
                'html' => $result['html'],
                'title' => $result['title'],
                'outputPath' => $data['outputPath'] ?? null
            ]);

            // 计算转换耗时
            $duration = microtime(true) - $startTime;

            if ($pdfResult !== false) {
                Logger::conversionSucceeded($inputInfo, $data['outputPath'] ?? 'memory', $duration);
            } else {
                Logger::conversionFailed('PDF generation failed', [
                    'input' => $inputInfo,
                    'output' => $data['outputPath'] ?? 'memory',
                    'duration' => $duration
                ]);
            }

            return $pdfResult;
        } catch (\Exception $e) {
            $duration = microtime(true) - $startTime;
            Logger::conversionFailed('Exception during conversion: ' . $e->getMessage(), [
                'input' => $inputInfo,
                'output' => $data['outputPath'] ?? 'memory',
                'duration' => $duration,
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return false;
        }
    }

    /**
     * 验证输出路径
     *
     * @param string $outputPath 输出文件路径
     * @return array 验证结果 ['success' => bool, 'message' => string, 'path' => string]
     */
    protected function validateOutputPath(string $outputPath): array
    {
        // 检查是否需要覆盖已存在的文件
        if ($this->options['overwrite_existing'] && file_exists($outputPath)) {
            return [
                'success' => true,
                'message' => "将覆盖已存在的文件",
                'path' => $outputPath
            ];
        }

        // 使用FileUtils验证输出路径
        return FileUtils::validateOutputPath($outputPath);
    }

    /**
     * 获取最终输出路径
     *
     * @return string|null 最终输出路径
     */
    public function getFinalOutputPath(): ?string
    {
        return $this->finalOutputPath ?? null;
    }

    /**
     * 获取路径验证消息
     *
     * @return string|null 路径验证消息
     */
    public function getPathValidationMessage(): ?string
    {
        return $this->pathValidationMessage ?? null;
    }

    /**
     * 准备 HTML 内容
     *
     * @param string $html HTML 内容
     * @param string $title 文档标题
     * @return string 完整的 HTML 文档
     */
    protected function prepareHtml(string $html, string $title): string
    {
        // 读取模板
        if (!file_exists($this->templatePath)) {
            throw new \RuntimeException("Template file not found: {$this->templatePath}");
        }
        $template = file_get_contents($this->templatePath);

        // 读取 CSS
        if (!file_exists($this->cssPath)) {
            throw new \RuntimeException("CSS file not found: {$this->cssPath}");
        }
        $css = file_get_contents($this->cssPath);

        // 替换模板中的占位符
        return str_replace(
            ['{{title}}', '{{content}}', '{{styles}}'],
            [$title, $html, $css],
            $template
        );
    }

    /**
     * 将HTML中的相对图片路径转换为可被 PDF 引擎正确访问的路径
     *
     * 当前策略：
     * 1. Markdown 中的相对路径（相对于 .md 文件所在目录）先解析为绝对文件路径
     * 2. 如果图片位于项目根目录（GA_PATH）内：
     *    - 使用 file:/// 形式的绝对路径，让 Dompdf / wkhtmltopdf 直接读取文件
     * 3. 如果图片位于项目目录外（例如 C:\2\imgs 下）：
     *    - 为避免 chroot 限制导致图片丢失，优先尝试将图片嵌入为 data:URI（base64）
     *
     * 这样可以兼顾：
     * - 项目内资源的直接访问效率
     * - 外部 Markdown / 图片（例如批量转换 C:\2\*.md）的可见性
     *
     * @param string $html HTML内容
     * @param string $markdownFilePath Markdown文件的路径
     * @return string 转换后的HTML
     */
    protected function convertRelativeImagePaths(string $html, string $markdownFilePath): string
    {
        $markdownRealPath = realpath($markdownFilePath);
        if ($markdownRealPath === false) {
            return $html;
        }

        // 获取Markdown文件所在目录
        $baseDir = dirname($markdownRealPath);

        // 项目根目录（用于判断图片是否在 GA_PATH 内）
        $projectRoot = defined('GA_PATH') ? realpath(GA_PATH) : null;

        // 使用正则表达式匹配所有img标签的src属性
        $html = preg_replace_callback(
            '/<img\s+([^>]*\s+)?src=["\']([^"\']+)["\']([^>]*)>/i',
            function ($matches) use ($baseDir, $projectRoot) {
                $beforeSrc = $matches[1] ?? '';
                $srcPath = $matches[2];
                $afterSrc = $matches[3] ?? '';

                // 已经是 http(s)、data 或 file:// 的路径不做处理
                if (preg_match('/^(https?:\/\/|data:|file:\/\/)/i', $srcPath)) {
                    return '<img ' . $beforeSrc . 'src="' . $srcPath . '"' . $afterSrc . '>';
                }

                // 检查是否是绝对路径
                $isAbsolute = false;
                if (DIRECTORY_SEPARATOR === '\\') {
                    // Windows: 检查是否以驱动器字母开头或UNC路径
                    $isAbsolute = preg_match('/^[A-Z]:/i', $srcPath) || substr($srcPath, 0, 2) === '\\\\';
                } else {
                    // Unix/Linux: 检查是否以/开头
                    $isAbsolute = substr($srcPath, 0, 1) === '/';
                }

                $absolutePath = $srcPath;

                // 如果是相对路径，转换为绝对路径（相对于 Markdown 所在目录）
                if (!$isAbsolute) {
                    $absolutePath = $baseDir . DIRECTORY_SEPARATOR . $srcPath;
                }

                $absoluteRealPath = realpath($absolutePath);

                if ($absoluteRealPath && file_exists($absoluteRealPath)) {
                    // 判断图片是否在项目根目录 GA_PATH 内
                    $insideProject = false;
                    if ($projectRoot) {
                        $projectRootLower = strtolower($projectRoot);
                        $imagePathLower = strtolower($absoluteRealPath);
                        $insideProject = (strpos($imagePathLower, rtrim($projectRootLower, DIRECTORY_SEPARATOR)) === 0);
                    }

                    // 对于项目内图片，保持 file:/// 形式，利用 Dompdf 的 chroot 直接访问
                    if ($insideProject) {
                        $srcPath = 'file:///' . str_replace('\\', '/', $absoluteRealPath);

                        Logger::info("Converted image path (project)", [
                            'original' => $matches[2],
                            'absolute' => $srcPath
                        ]);
                    } else {
                        // 对于项目外图片（例如 C:\2 下的图片），优先尝试嵌入为 data:URI，
                        // 避免 Dompdf 的 chroot 限制导致图片无法显示。
                        $maxEmbedSize = 5 * 1024 * 1024; // 5MB 安全上限
                        $fileSize = @filesize($absoluteRealPath);

                        if ($fileSize !== false && $fileSize <= $maxEmbedSize) {
                            $imageData = @file_get_contents($absoluteRealPath);
                            if ($imageData !== false) {
                                // 尝试获取 MIME 类型
                                $mime = null;
                                if (function_exists('mime_content_type')) {
                                    $mime = @mime_content_type($absoluteRealPath) ?: null;
                                }
                                if ($mime === null) {
                                    $ext = strtolower(pathinfo($absoluteRealPath, PATHINFO_EXTENSION));
                                    switch ($ext) {
                                        case 'jpg':
                                        case 'jpeg':
                                            $mime = 'image/jpeg';
                                            break;
                                        case 'png':
                                            $mime = 'image/png';
                                            break;
                                        case 'gif':
                                            $mime = 'image/gif';
                                            break;
                                        case 'svg':
                                            $mime = 'image/svg+xml';
                                            break;
                                        case 'webp':
                                            $mime = 'image/webp';
                                            break;
                                        default:
                                            $mime = 'application/octet-stream';
                                            break;
                                    }
                                }

                                $base64 = base64_encode($imageData);
                                $srcPath = 'data:' . $mime . ';base64,' . $base64;

                                Logger::info("Embedded image as data URI (external)", [
                                    'original' => $matches[2],
                                    'path' => $absoluteRealPath,
                                    'mime' => $mime,
                                    'size' => $fileSize
                                ]);
                            } else {
                                // 读取失败时退回到 file:// 方案（可能会被 chroot 拦截）
                                $srcPath = 'file:///' . str_replace('\\', '/', $absoluteRealPath);

                                Logger::warning("Failed to read image for embedding, fallback to file URI", [
                                    'path' => $absoluteRealPath
                                ]);
                            }
                        } else {
                            // 文件过大，不进行 base64 嵌入，退回到 file:// 方案
                            $srcPath = 'file:///' . str_replace('\\', '/', $absoluteRealPath);

                            Logger::info("Image too large for embedding, using file URI", [
                                'original' => $matches[2],
                                'path' => $absoluteRealPath,
                                'size' => $fileSize
                            ]);
                        }
                    }
                } else {
                    Logger::warning("Image file not found", [
                        'path' => $matches[2],
                        'resolved' => $absolutePath
                    ]);
                }

                return '<img ' . $beforeSrc . 'src="' . $srcPath . '"' . $afterSrc . '>';
            },
            $html
        );

        return $html;
    }
}
