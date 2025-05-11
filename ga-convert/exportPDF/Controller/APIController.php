<?php
/**
 * APIController.php
 *
 * API 控制器，处理 HTTP 请求
 */

namespace GAConvert\ExportPDF\Controller;

use GAConvert\ExportPDF\module\PDFGeneratorFactory;
use GAConvert\ExportPDF\module\MarkdownParser;

class APIController
{
    /**
     * 处理 API 请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    public function handleRequest(array $request): array
    {
        try {
            // 验证请求
            if (!isset($request['action'])) {
                return $this->error('Missing required parameter: action');
            }

            // 根据 action 处理请求
            switch ($request['action']) {
                case 'convert':
                    return $this->handleConvert($request);

                case 'convert_file':
                    return $this->handleConvertFile($request);

                case 'batch_convert':
                    return $this->handleBatchConvert($request);

                case 'check_support':
                    return $this->handleCheckSupport($request);
                    
                case 'markdown_to_html':
                    return $this->handleMarkdownToHtml($request);

                default:
                    return $this->error("Unsupported action: {$request['action']}");
            }
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 处理转换请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    private function handleConvert(array $request): array
    {
        // 验证请求
        if (!isset($request['markdown'])) {
            return $this->error('Missing required parameter: markdown');
        }

        // 获取参数
        $markdown = $request['markdown'];
        $generator = $request['generator'] ?? 'tcpdf'; // 默认使用 TCPDF
        $options = $request['options'] ?? [];
        $download = isset($request['download']) ? (bool)$request['download'] : false;
        $outputPath = $request['output_path'] ?? null;

        try {
            // 创建 PDF 生成器
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // 生成 PDF
            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath
            ]);

            if ($result === false) {
                return $this->error('Failed to generate PDF');
            }

            // 如果指定了输出路径，返回成功信息
            if ($outputPath) {
                return $this->success([
                    'output_path' => $outputPath
                ]);
            }

            // 否则返回 PDF 内容（Base64 编码）
            return $this->success([
                'pdf_content' => base64_encode($result),
                'download' => $download
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 处理文件转换请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    private function handleConvertFile(array $request): array
    {
        // 验证请求
        if (!isset($request['file_path'])) {
            return $this->error('Missing required parameter: file_path');
        }

        // 获取参数
        $filePath = $request['file_path'];
        $outputPath = $request['output_path'] ?? $this->getOutputPath($filePath);
        $generator = $request['generator'] ?? 'tcpdf'; // 默认使用 TCPDF
        $options = $request['options'] ?? [];

        // 检查文件是否存在
        if (!file_exists($filePath)) {
            return $this->error("File not found: {$filePath}");
        }

        try {
            // 读取 Markdown 内容
            $markdown = file_get_contents($filePath);

            // 创建 PDF 生成器
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // 生成 PDF
            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath
            ]);

            if ($result === false) {
                return $this->error('Failed to generate PDF');
            }

            return $this->success([
                'input_file' => $filePath,
                'output_file' => $outputPath
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 处理批量转换请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    private function handleBatchConvert(array $request): array
    {
        // 验证请求
        if (!isset($request['input_dir'])) {
            return $this->error('Missing required parameter: input_dir');
        }

        // 获取参数
        $inputDir = $request['input_dir'];
        $outputDir = $request['output_dir'] ?? $inputDir;
        $generator = $request['generator'] ?? 'tcpdf'; // 默认使用 TCPDF
        $options = $request['options'] ?? [];

        // 检查目录是否存在
        if (!is_dir($inputDir)) {
            return $this->error("Directory not found: {$inputDir}");
        }

        // 创建输出目录
        if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
            return $this->error("Failed to create output directory: {$outputDir}");
        }

        try {
            // 获取 Markdown 文件
            $files = glob($inputDir . '/*.{md,markdown}', GLOB_BRACE);

            if (empty($files)) {
                return $this->success([
                    'message' => 'No markdown files found in directory',
                    'converted_files' => []
                ]);
            }

            // 创建 PDF 生成器
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // 转换每个文件
            $results = [];

            foreach ($files as $file) {
                $outputPath = $outputDir . '/' . basename($file, pathinfo($file, PATHINFO_EXTENSION)) . 'pdf';

                try {
                    // 读取 Markdown 内容
                    $markdown = file_get_contents($file);

                    // 生成 PDF
                    $result = $pdfGenerator->generateFromMarkdown([
                        'markdown' => $markdown,
                        'outputPath' => $outputPath
                    ]);

                    $results[] = [
                        'input_file' => $file,
                        'output_file' => $outputPath,
                        'success' => ($result !== false)
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'input_file' => $file,
                        'error' => $e->getMessage(),
                        'success' => false
                    ];
                }
            }

            return $this->success([
                'converted_files' => $results
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 处理检查支持请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    private function handleCheckSupport(array $request): array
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

            return $this->success([
                'tcpdf' => $tcpdfSupported,
                'wkhtmltopdf' => $wkhtmltopdfSupported,
                'dompdf' => $dompdfSupported,
                'recommended' => $tcpdfSupported ? 'tcpdf' : ($wkhtmltopdfSupported ? 'wkhtmltopdf' : ($dompdfSupported ? 'dompdf' : null))
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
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
     * 处理Markdown转HTML请求
     *
     * @param array $request 请求数据
     * @return array 响应数据
     */
    private function handleMarkdownToHtml(array $request): array
    {
        // 验证请求
        if (!isset($request['markdown'])) {
            return $this->error('Missing required parameter: markdown');
        }

        try {
            // 解析Markdown
            $parser = new MarkdownParser();
            $result = $parser->parse($request['markdown']);
            
            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 返回成功响应
     *
     * @param array $data 响应数据
     * @return array 响应数组
     */
    private function success(array $data = []): array
    {
        return [
            'code' => 1,
            'success' => true,
            'data' => $data
        ];
    }

    /**
     * 返回错误响应
     *
     * @param string $message 错误消息
     * @param int $code 错误代码
     * @return array 响应数组
     */
    private function error(string $message, int $code = 0): array
    {
        return [
            'code' => 0,
            'success' => false,
            'error' => $message
        ];
    }
}
