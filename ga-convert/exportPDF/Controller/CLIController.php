<?php
/**
 * CLIController.php
 *
 * 命令行控制器，处理命令行请求
 */

namespace GAConvert\ExportPDF\Controller;

use GAConvert\ExportPDF\module\PDFGeneratorFactory;

class CLIController
{
    /**
     * @var array 命令行参数
     */
    private $args;

    /**
     * 构造函数
     *
     * @param array $args 命令行参数
     */
    public function __construct(array $args = [])
    {
        $this->args = $args;
    }

    /**
     * 运行命令行控制器
     *
     * @return int 退出代码
     */
    public function run(): int
    {
        try {
            // 解析命令行参数
            $command = $this->args[1] ?? 'help';

            // 执行命令
            switch ($command) {
                case 'convert':
                    return $this->handleConvert();

                case 'batch':
                    return $this->handleBatchConvert();

                case 'check-support':
                    return $this->handleCheckSupport();

                case 'help':
                case '--help':
                case '-h':
                    return $this->showHelp();

                default:
                    $this->error("Unknown command: {$command}");
                    return $this->showHelp();
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    /**
     * 处理转换命令
     *
     * @return int 退出代码
     */
    private function handleConvert(): int
    {
        // 解析参数
        $options = $this->parseOptions();

        // 检查必要参数
        if (!isset($options['input'])) {
            $this->error('Missing required parameter: --input');
            return 1;
        }

        $inputPath = $options['input'];
        $outputPath = $options['output'] ?? $this->getOutputPath($inputPath);
        $generator = $options['generator'] ?? 'tcpdf'; // 默认使用 TCPDF
        $format = $options['format'] ?? 'A4';
        $margin = $options['margin'] ?? 20;
        $orientation = $options['orientation'] ?? 'portrait';
        $fontFolder = $options['font-folder'] ?? ''; // 添加字体目录参数支持
        $binary = $options['binary'] ?? ''; // wkhtmltopdf二进制文件路径
        
        // 简化模式选项 (对于非dompdf生成器)
        $simplifiedMode = isset($options['simplified']) ? true : false;
        
        // 如果指定了--full-mode，但生成器是dompdf，警告用户
        if (isset($options['full-mode']) && $generator === 'dompdf') {
            $this->info("注意: Dompdf生成器不支持完整模式，将始终使用简化模式");
        }

        // 检查输入文件是否存在
        if (!file_exists($inputPath)) {
            $this->error("Input file not found: {$inputPath}");
            return 1;
        }
        
        // 验证输出路径
        $pathValidation = \GAConvert\ExportPDF\module\FileUtils::validateOutputPath($outputPath);
        
        if (!$pathValidation['success']) {
            $this->error($pathValidation['message']);
            return 1;
        }
        
        // 更新输出路径（可能已被重命名）
        $outputPath = $pathValidation['path'];
        
        // 显示路径验证消息（如果文件被重命名）
        if ($outputPath != $options['output'] && isset($options['output'])) {
            $this->info($pathValidation['message']);
        }

        try {
            // 读取 Markdown 内容
            $markdown = file_get_contents($inputPath);

            // 创建 PDF 生成器选项
            $generatorOptions = [
                'format' => $format,
                'margin' => $margin,
                'orientation' => $orientation,
                'fontFolder' => $fontFolder, // 传递字体目录参数
            ];
            
            // 如果提供了wkhtmltopdf的二进制路径
            if (!empty($binary) && $generator === 'wkhtmltopdf') {
                $generatorOptions['binary'] = $binary;
            }
            
            // 对于非dompdf生成器设置简化模式
            if ($generator !== 'dompdf' && $simplifiedMode) {
                $generatorOptions['simplified_mode'] = true;
            }
            
            // 创建 PDF 生成器
            $pdfGenerator = PDFGeneratorFactory::create($generator, $generatorOptions);

            // 生成 PDF
            $this->info("Converting {$inputPath} to {$outputPath}...");

            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath
            ]);

            if ($result === false) {
                $this->error('Failed to generate PDF');
                return 1;
            }
            
            $this->success("PDF generated successfully: {$outputPath}");
            return 0;
        } catch (\Exception $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    /**
     * 处理批量转换命令
     *
     * @return int 退出代码
     */
    private function handleBatchConvert(): int
    {
        // 解析参数
        $options = $this->parseOptions();

        // 检查必要参数
        if (!isset($options['input'])) {
            $this->error('Missing required parameter: --input');
            return 1;
        }

        $inputDir = $options['input'];
        $outputDir = $options['output'] ?? $inputDir;
        $generator = $options['generator'] ?? 'tcpdf'; // 默认使用 TCPDF
        $format = $options['format'] ?? 'A4';
        $margin = $options['margin'] ?? 20;
        $orientation = $options['orientation'] ?? 'portrait';
        $fontFolder = $options['font-folder'] ?? ''; // 添加字体目录参数支持
        $binary = $options['binary'] ?? ''; // wkhtmltopdf二进制文件路径
        
        // 简化模式选项 (对于非dompdf生成器)
        $simplifiedMode = isset($options['simplified']) ? true : false;
        
        // 如果指定了--full-mode，但生成器是dompdf，警告用户
        if (isset($options['full-mode']) && $generator === 'dompdf') {
            $this->info("注意: Dompdf生成器不支持完整模式，将始终使用简化模式");
        }

        // 检查输入目录是否存在
        if (!is_dir($inputDir)) {
            $this->error("Input directory not found: {$inputDir}");
            return 1;
        }

        // 创建输出目录
        if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
            $this->error("Failed to create output directory: {$outputDir}");
            return 1;
        }

        try {
            // 获取 Markdown 文件
            $files = glob($inputDir . '/*.{md,markdown}', GLOB_BRACE);

            if (empty($files)) {
                $this->info('No markdown files found in directory');
                return 0;
            }

            // 创建 PDF 生成器选项
            $generatorOptions = [
                'format' => $format,
                'margin' => $margin,
                'orientation' => $orientation,
                'fontFolder' => $fontFolder, // 传递字体目录参数
            ];
            
            // 如果提供了wkhtmltopdf的二进制路径
            if (!empty($binary) && $generator === 'wkhtmltopdf') {
                $generatorOptions['binary'] = $binary;
            }
            
            // 对于非dompdf生成器设置简化模式
            if ($generator !== 'dompdf' && $simplifiedMode) {
                $generatorOptions['simplified_mode'] = true;
            }
            
            // 创建 PDF 生成器
            $pdfGenerator = PDFGeneratorFactory::create($generator, $generatorOptions);

            // 转换每个文件
            $this->info("Found " . count($files) . " markdown files. Converting...");
            $successCount = 0;
            $failCount = 0;

            foreach ($files as $file) {
                $outputPath = $outputDir . '/' . basename($file, pathinfo($file, PATHINFO_EXTENSION)) . 'pdf';
                
                // 验证输出路径
                $pathValidation = \GAConvert\ExportPDF\module\FileUtils::validateOutputPath($outputPath);
                
                if (!$pathValidation['success']) {
                    $this->error($pathValidation['message']);
                    $failCount++;
                    continue;
                }
                
                // 更新输出路径（可能已被重命名）
                $outputPath = $pathValidation['path'];

                try {
                    // 读取 Markdown 内容
                    $markdown = file_get_contents($file);

                    // 生成 PDF
                    $this->info("Converting {$file} to {$outputPath}...");

                    $result = $pdfGenerator->generateFromMarkdown([
                        'markdown' => $markdown,
                        'outputPath' => $outputPath
                    ]);

                    if ($result === false) {
                        $this->error("Failed to convert {$file}");
                        $failCount++;
                    } else {
                        $successCount++;
                    }
                } catch (\Exception $e) {
                    $this->error("Error converting {$file}: " . $e->getMessage());
                    $failCount++;
                }
            }

            $this->success("Batch conversion completed: {$successCount} succeeded, {$failCount} failed");
            return ($failCount > 0) ? 1 : 0;
        } catch (\Exception $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    /**
     * 处理检查支持命令
     *
     * @return int 退出代码
     */
    private function handleCheckSupport(): int
    {
        try {
            // 检查 TCPDF 支持
            $tcpdf = new \GAConvert\ExportPDF\module\TCPDFGenerator();
            $tcpdfSupported = $tcpdf->isSupported();

            // 检查 wkhtmltopdf 支持
            $wkhtmltopdf = new \GAConvert\ExportPDF\module\WkhtmltopdfGenerator();
            $wkhtmltopdfSupported = $wkhtmltopdf->isSupported();

            // 检查 dompdf 支持
            $dompdf = new \GAConvert\ExportPDF\module\DompdfGenerator();
            $dompdfSupported = $dompdf->isSupported();

            $this->info('PDF Generator Support:');
            $this->info('- tcpdf: ' . ($tcpdfSupported ? 'Supported' : 'Not supported'));
            $this->info('- wkhtmltopdf: ' . ($wkhtmltopdfSupported ? 'Supported' : 'Not supported'));
            $this->info('- dompdf: ' . ($dompdfSupported ? 'Supported' : 'Not supported'));

            if ($tcpdfSupported) {
                $this->success('Recommended generator: tcpdf (best for Chinese support)');
            } elseif ($wkhtmltopdfSupported) {
                $this->success('Recommended generator: wkhtmltopdf');
            } elseif ($dompdfSupported) {
                $this->success('Recommended generator: dompdf');
            } else {
                $this->error('No supported PDF generator found');
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    /**
     * 显示帮助信息
     *
     * @return int 退出代码
     */
    private function showHelp(): int
    {
        $script = basename($this->args[0]);

        $this->info("Usage: php {$script} <command> [options]");
        $this->info('');
        $this->info('Commands:');
        $this->info('  convert         Convert a markdown file to PDF');
        $this->info('  batch           Batch convert markdown files to PDF');
        $this->info('  check-support   Check PDF generator support');
        $this->info('  help            Show this help message');
        $this->info('');
        $this->info('Options:');
        $this->info('  --input         Input file or directory');
        $this->info('  --output        Output file or directory');
        $this->info('  --generator     PDF generator (tcpdf, wkhtmltopdf, dompdf, auto)');
        $this->info('  --format        Page format (A4, Letter, etc.)');
        $this->info('  --margin        Page margin in mm');
        $this->info('  --orientation   Page orientation (portrait, landscape)');
        $this->info('  --font-folder   Custom font folder path (e.g. /assets/fonts/sourcehansans)');
        $this->info('  --binary        Path to wkhtmltopdf binary (only for wkhtmltopdf generator)');
        $this->info('  --overwrite     Overwrite existing files without renaming');
        $this->info('  --simplified    Use simplified mode without font embedding (for non-dompdf generators)');
        $this->info('');
        $this->info('Notes:');
        $this->info('  - Dompdf generator always uses simplified mode for better performance');
        $this->info('  - TCPDF generator has the best Chinese font support');
        $this->info('');
        $this->info('Examples:');
        $this->info("  php {$script} convert --input=document.md --output=document.pdf");
        $this->info("  php {$script} batch --input=./docs --output=./pdfs --generator=tcpdf");
        $this->info("  php {$script} convert --input=demo.md --output=demo.pdf --font-folder=/assets/fonts/sourcehansans");
        $this->info("  php {$script} convert --input=demo.md --output=demo.pdf --generator=dompdf");
        $this->info("  php {$script} convert --input=demo.md --output=demo.pdf --generator=wkhtmltopdf --binary=\"C:\\path\\to\\wkhtmltopdf.exe\"");
        $this->info("  php {$script} check-support");

        return 0;
    }

    /**
     * 解析命令行选项
     *
     * @return array 选项数组
     */
    private function parseOptions(): array
    {
        $options = [];

        foreach ($this->args as $arg) {
            if (strpos($arg, '--') === 0) {
                $parts = explode('=', $arg, 2);
                $key = substr($parts[0], 2);
                $value = $parts[1] ?? true;
                $options[$key] = $value;
            }
        }

        return $options;
    }

    /**
     * 获取 PDF 输出路径
     *
     * @param string $inputPath 输入文件路径
     * @return string 输出文件路径
     */
    private function getOutputPath(string $inputPath): string
    {
        $pathInfo = pathinfo($inputPath);
        return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.pdf';
    }

    /**
     * 输出信息
     *
     * @param string $message 消息
     */
    private function info(string $message): void
    {
        echo $message . PHP_EOL;
    }

    /**
     * 输出成功信息
     *
     * @param string $message 消息
     */
    private function success(string $message): void
    {
        echo "\033[32m" . $message . "\033[0m" . PHP_EOL;
    }

    /**
     * 输出错误信息
     *
     * @param string $message 消息
     */
    private function error(string $message): void
    {
        echo "\033[31mError: " . $message . "\033[0m" . PHP_EOL;
    }
}
