<?php
/**
 * APIController.php
 *
 * API Controller - Handles HTTP requests
 */

namespace GAConvert\ExportPDF\Controller;

use GAConvert\ExportPDF\module\PDFGeneratorFactory;
use GAConvert\ExportPDF\module\MarkdownParser;

class APIController
{
    /**
     * Handle API request
     *
     * @param array $request Request data
     * @return array Response data
     */
    public function handleRequest(array $request): array
    {
        try {
            // Validate request
            if (!isset($request['action'])) {
                return $this->error('Missing required parameter: action');
            }

            // Handle request based on action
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
     * Handle conversion request
     *
     * @param array $request Request data
     * @return array Response data
     */
    private function handleConvert(array $request): array
    {
        // Validate request
        if (!isset($request['markdown'])) {
            return $this->error('Missing required parameter: markdown');
        }

        // Get parameters
        $markdown = $request['markdown'];
        $generator = $request['generator'] ?? 'dompdf'; // Default to DomPDF
        $options = $request['options'] ?? [];
        $download = isset($request['download']) ? (bool)$request['download'] : false;
        $outputPath = $request['output_path'] ?? null;

        try {
            // Create PDF generator
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // Generate PDF
            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath,
                'inputFile' => 'API request'
            ]);

            if ($result === false) {
                return $this->error('Failed to generate PDF');
            }

            // If output path is specified, return success info
            if ($outputPath) {
                return $this->success([
                    'output_path' => $outputPath
                ]);
            }

            // Otherwise return PDF content (Base64 encoded)
            return $this->success([
                'pdf_content' => base64_encode($result),
                'download' => $download
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * Handle file conversion request
     *
     * @param array $request Request data
     * @return array Response data
     */
    private function handleConvertFile(array $request): array
    {
        // Validate request
        if (!isset($request['input_path'])) {
            return $this->error('Missing required parameter: input_path');
        }

        // Get parameters
        $filePath = $request['input_path'];
        $outputPath = $request['output_path'] ?? $this->getOutputPath($filePath);
        $generator = $request['generator'] ?? 'dompdf';
        $options = $request['options'] ?? [];

        // Check if file exists
        if (!file_exists($filePath)) {
            return $this->error("File not found: {$filePath}");
        }

        try {
            // Read Markdown content
            $markdown = file_get_contents($filePath);

            // Create PDF generator
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // Generate PDF
            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath,
                'inputFile' => $filePath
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
     * Handle batch conversion request
     *
     * @param array $request Request data
     * @return array Response data
     */
    private function handleBatchConvert(array $request): array
    {
        // Validate request
        if (!isset($request['input_dir'])) {
            return $this->error('Missing required parameter: input_dir');
        }

        // Get parameters
        $inputDir = $request['input_dir'];
        $outputDir = $request['output_dir'] ?? $inputDir;
        $generator = $request['generator'] ?? 'dompdf'; // Default to DomPDF
        $options = $request['options'] ?? [];

        // Check if directory exists
        if (!is_dir($inputDir)) {
            return $this->error("Directory not found: {$inputDir}");
        }

        // Create output directory
        if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
            return $this->error("Failed to create output directory: {$outputDir}");
        }

        try {
            // Get Markdown files
            $files = glob($inputDir . '/*.{md,markdown}', GLOB_BRACE);

            if (empty($files)) {
                return $this->success([
                    'message' => 'No markdown files found in directory',
                    'converted_files' => []
                ]);
            }

            // Create PDF generator
            $pdfGenerator = PDFGeneratorFactory::create($generator, $options);

            // Convert each file
            $results = [];

            foreach ($files as $file) {
                $outputPath = $outputDir . '/' . basename($file, pathinfo($file, PATHINFO_EXTENSION)) . 'pdf';

                try {
                    // Read Markdown content
                    $markdown = file_get_contents($file);

                    // Generate PDF
                    $result = $pdfGenerator->generateFromMarkdown([
                        'markdown' => $markdown,
                        'outputPath' => $outputPath,
                        'inputFile' => $file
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
     * Handle check support request
     *
     * @param array $request Request data
     * @return array Response data
     */
    private function handleCheckSupport(array $request): array
    {
        try {
            // Check wkhtmltopdf support
            $wkhtmltopdf = new \GAConvert\ExportPDF\module\WkhtmltopdfGenerator();
            $wkhtmltopdfSupported = $wkhtmltopdf->isSupported();

            // Check dompdf support
            $dompdf = new \GAConvert\ExportPDF\module\DompdfGenerator();
            $dompdfSupported = $dompdf->isSupported();

            return $this->success([
                'wkhtmltopdf' => $wkhtmltopdfSupported,
                'dompdf' => $dompdfSupported,
                'recommended' => $dompdfSupported ? 'dompdf' : ($wkhtmltopdfSupported ? 'wkhtmltopdf' : null)
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * Get PDF output path
     *
     * @param string $inputPath Input file path
     * @return string Output file path
     */
    private function getOutputPath(string $inputPath): string
    {
        $pathInfo = pathinfo($inputPath);
        return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.pdf';
    }

    /**
     * Handle Markdown to HTML conversion request
     *
     * @param array $request Request data
     * @return array Response data
     */
    private function handleMarkdownToHtml(array $request): array
    {
        // Validate request
        if (!isset($request['markdown'])) {
            return $this->error('Missing required parameter: markdown');
        }

        try {
            // Parse Markdown
            $parser = new MarkdownParser();
            $result = $parser->parse($request['markdown']);

            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * Return success response
     *
     * @param array $data Response data
     * @return array Response array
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
     * Return error response
     *
     * @param string $message Error message
     * @param int $code Error code
     * @return array Response array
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
