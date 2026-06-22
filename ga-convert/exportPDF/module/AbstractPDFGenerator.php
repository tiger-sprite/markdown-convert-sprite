<?php

/**
 * AbstractPDFGenerator.php
 *
 * Abstract PDF Generator Class
 */

namespace GAConvert\ExportPDF\module;

// Load system configuration
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// Load Logger class
require_once __DIR__ . '/../utils/Logger.php';
require_once __DIR__ . '/../utils/RuntimeInitializer.php';

use GAConvert\ExportPDF\utils\Logger;
use GAConvert\ExportPDF\utils\RuntimeInitializer;

abstract class AbstractPDFGenerator implements PDFGeneratorInterface
{
    /**
     * @var array Configuration options
     */
    protected $options;

    /**
     * @var string Template path
     */
    protected $templatePath;

    /**
     * @var string CSS path
     */
    protected $cssPath;

    /**
     * @var MarkdownParser Markdown parser
     */
    protected $markdownParser;

    /**
     * @var string Final output path
     */
    protected $finalOutputPath;

    /**
     * @var string Path validation message
     */
    protected $pathValidationMessage;

    /**
     * Constructor
     *
     * @param array $options Configuration options
     */
    public function __construct(array $options = [])
    {
        RuntimeInitializer::initialize();

        $this->options = array_merge([
            'format' => 'A4',
            'orientation' => 'portrait',
            'margin' => 20,
            'title' => 'Markdown Document',
        ], $options);

        $basePath = dirname(dirname(dirname(__DIR__)));
        $this->templatePath = $options['templatePath'] ?? $basePath . '/assets/templates/default.html';
        $this->cssPath = $options['cssPath'] ?? $basePath . '/assets/css/github.css';

        $this->markdownParser = new MarkdownParser();
    }

    /**
     * Generate PDF from Markdown
     *
     * @param array $data Array containing markdown, title, and outputPath
     * @return bool|string Returns true or PDF content on success, false on failure
     */
    public function generateFromMarkdown(array $data)
    {
        $startTime = microtime(true);
        $inputInfo = $data['inputFile'] ?? 'markdown content';
        $outputPath = $data['outputPath'] ?? 'memory';
        $generatorType = get_class($this);

        // Log conversion start
        try {
            Logger::conversionStarted($inputInfo, $outputPath, $generatorType);
        } catch (\Exception $e) {
            // Do not interrupt the conversion process if logging fails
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
            // Validate output path
            if (isset($data['outputPath'])) {
                $validationResult = $this->validateOutputPath($data['outputPath']);
                if (!$validationResult['success']) {
                    Logger::conversionFailed('Output path validation failed: ' . $validationResult['message'], [
                        'input' => $inputInfo,
                        'output' => $data['outputPath']
                    ]);
                    return false;
                }
                // Update to the validated output path (may have been renamed)
                $data['outputPath'] = $validationResult['path'];
                $this->finalOutputPath = $validationResult['path'];
                $this->pathValidationMessage = $validationResult['message'];

                // Log a warning if the path was renamed
                if ($data['outputPath'] !== $outputPath) {
                    Logger::warning('Output path was renamed: ' . $validationResult['message'], [
                        'original' => $outputPath,
                        'renamed' => $data['outputPath']
                    ]);
                }
            }

            // Parse Markdown into HTML
            $result = $this->markdownParser->parse($data['markdown']);

            // If an input file path is provided, convert relative image paths in HTML to absolute paths
            if (isset($data['inputFile']) && file_exists($data['inputFile'])) {
                $result['html'] = $this->convertRelativeImagePaths($result['html'], $data['inputFile']);
            }

            // Generate PDF
            $pdfResult = $this->generatePDF([
                'html' => $result['html'],
                'title' => $result['title'],
                'outputPath' => $data['outputPath'] ?? null
            ]);

            // Calculate conversion duration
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
     * Validate output path
     *
     * @param string $outputPath Output file path
     * @return array Validation result ['success' => bool, 'message' => string, 'path' => string]
     */
    protected function validateOutputPath(string $outputPath): array
    {
        // Use FileUtils::validateOutputPath for unified "smart renaming (1).pdf, (2).pdf ..."
        // No overwrite mode is supported; all entry points behave consistently
        return FileUtils::validateOutputPath($outputPath);
    }

    /**
     * Get the final output path
     *
     * @return string|null The final output path
     */
    public function getFinalOutputPath(): ?string
    {
        return $this->finalOutputPath ?? null;
    }

    /**
     * Get the path validation message
     *
     * @return string|null The path validation message
     */
    public function getPathValidationMessage(): ?string
    {
        return $this->pathValidationMessage ?? null;
    }

    /**
     * Prepare HTML content
     *
     * @param string $html HTML content
     * @param string $title Document title
     * @return string Complete HTML document
     */
    protected function prepareHtml(string $html, string $title): string
    {
        // Read template
        if (!file_exists($this->templatePath)) {
            throw new \RuntimeException("Template file not found: {$this->templatePath}");
        }
        $template = file_get_contents($this->templatePath);

        // Read CSS
        if (!file_exists($this->cssPath)) {
            throw new \RuntimeException("CSS file not found: {$this->cssPath}");
        }
        $css = file_get_contents($this->cssPath);

        // Replace placeholders in the template
        return str_replace(
            ['{{title}}', '{{content}}', '{{styles}}'],
            [$title, $html, $css],
            $template
        );
    }

    /**
     * Convert relative image paths in HTML to paths accessible by PDF engines
     *
     * Current strategy:
     * 1. Relative paths from Markdown (relative to the .md file directory) are first resolved to absolute file paths
     * 2. If the image is within the project root (GA_PATH):
     *    - Use a file:/// absolute path to allow Dompdf / wkhtmltopdf to read the file directly
     * 3. If the image is outside the project directory (e.g., under C:\2\imgs):
     *    - To avoid image loss due to chroot restrictions, first attempt to embed the image as a data:URI (base64)
     *
     * This balances:
     * - Efficient direct access for in-project resources
     * - Visibility for external Markdown / images (e.g., batch converting C:\2\*.md)
     *
     * @param string $html HTML content
     * @param string $markdownFilePath Path to the Markdown file
     * @return string Converted HTML
     */
    protected function convertRelativeImagePaths(string $html, string $markdownFilePath): string
    {
        $markdownRealPath = realpath($markdownFilePath);
        if ($markdownRealPath === false) {
            return $html;
        }

        // Get the directory of the Markdown file
        $baseDir = dirname($markdownRealPath);

        // Project root directory (used to determine if the image is within GA_PATH)
        $projectRoot = defined('GA_PATH') ? realpath(GA_PATH) : null;

        // Use regex to match src attributes of all img tags
        $html = preg_replace_callback(
            '/<img\s+([^>]*\s+)?src=["\']([^"\']+)["\']([^>]*)>/i',
            function ($matches) use ($baseDir, $projectRoot) {
                $beforeSrc = $matches[1] ?? '';
                $srcPath = $matches[2];
                $afterSrc = $matches[3] ?? '';

                // Skip paths that are already http(s), data, or file://
                if (preg_match('/^(https?:\/\/|data:|file:\/\/)/i', $srcPath)) {
                    return '<img ' . $beforeSrc . 'src="' . $srcPath . '"' . $afterSrc . '>';
                }

                // Check if the path is absolute
                $isAbsolute = false;
                if (DIRECTORY_SEPARATOR === '\\') {
                    // Windows: Check if it starts with a drive letter or is a UNC path
                    $isAbsolute = preg_match('/^[A-Z]:/i', $srcPath) || substr($srcPath, 0, 2) === '\\\\';
                } else {
                    // Unix/Linux: Check if it starts with /
                    $isAbsolute = substr($srcPath, 0, 1) === '/';
                }

                $absolutePath = $srcPath;

                // If it is a relative path, resolve it to an absolute path (relative to the Markdown directory)
                if (!$isAbsolute) {
                    $absolutePath = $baseDir . DIRECTORY_SEPARATOR . $srcPath;
                }

                $absoluteRealPath = realpath($absolutePath);

                if ($absoluteRealPath && file_exists($absoluteRealPath)) {
                    // Determine if the image is within the project root GA_PATH
                    $insideProject = false;
                    if ($projectRoot) {
                        $projectRootLower = strtolower($projectRoot);
                        $imagePathLower = strtolower($absoluteRealPath);
                        $insideProject = (strpos($imagePathLower, rtrim($projectRootLower, DIRECTORY_SEPARATOR)) === 0);
                    }

                    // For in-project images, keep the file:/// format to leverage Dompdf's chroot for direct access
                    if ($insideProject) {
                        $srcPath = 'file:///' . str_replace('\\', '/', $absoluteRealPath);

                        Logger::info("Converted image path (project)", [
                            'original' => $matches[2],
                            'absolute' => $srcPath
                        ]);
                    } else {
                        // For out-of-project images (e.g., under C:\2), prefer embedding as data:URI,
                        // to avoid Dompdf's chroot restriction preventing image display.
                        $maxEmbedSize = 5 * 1024 * 1024; // 5MB safety limit
                        $fileSize = @filesize($absoluteRealPath);

                        if ($fileSize !== false && $fileSize <= $maxEmbedSize) {
                            $imageData = @file_get_contents($absoluteRealPath);
                            if ($imageData !== false) {
                                // Attempt to determine the MIME type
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
                                // Fall back to file:// scheme on read failure (may be blocked by chroot)
                                $srcPath = 'file:///' . str_replace('\\', '/', $absoluteRealPath);

                                Logger::warning("Failed to read image for embedding, fallback to file URI", [
                                    'path' => $absoluteRealPath
                                ]);
                            }
                        } else {
                            // File too large for base64 embedding, fall back to file:// scheme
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
