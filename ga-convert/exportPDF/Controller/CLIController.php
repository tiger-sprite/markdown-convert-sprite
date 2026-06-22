<?php

/**
 * CLIController.php
 *
 * ExportPDF CLI Controller - Handles PDF conversion requests from the command line interface
 *
 * Feature Overview:
 * Provides a complete command-line interface supporting single file conversion,
 * batch conversion, environment checks, and more. It serves as the main CLI
 * entry point for the ExportPDF module.
 *
 * Supported Commands:
 * - convert: Convert a single Markdown file to PDF
 * - batch: Batch convert Markdown files in a directory
 * - check-support: Check PDF generator environment support
 * - help: Display help information
 *
 * Supported Options:
 * - --input: Input file or directory path
 * - --output: Output file or directory path
 * - --generator: PDF generator type (dompdf, wkhtmltopdf, auto)
 * - --format: Page format (A4, Letter, etc.)
 * - --margin: Page margin settings
 * - --orientation: Page orientation (portrait, landscape)
 * - --binary: Path to wkhtmltopdf binary
 * - --overwrite: Overwrite existing files
 *
 * Featured Capabilities:
 * - Smart output path validation and renaming
 * - Colorful terminal output (success/error/info)
 * - Detailed progress feedback and error reporting
 * - Batch conversion statistics
 * - Environment compatibility checks
 *
 * Usage Examples:
 * ```bash
 * # Single file conversion
 * php cli.php convert --input=document.md --output=document.pdf
 *
 * # Batch conversion
 * php cli.php batch --input=./docs --output=./pdfs
 *
 * # Specify generator
 * php cli.php convert --input=demo.md --generator=dompdf
 *
 * # Check environment support
 * php cli.php check-support
 * ```
 *
 * @package GAConvert\ExportPDF\Controller
 * @author adam
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\Controller;

use GAConvert\ExportPDF\module\PDFGeneratorFactory;

/**
 * CLI Controller class
 *
 * Handles all CLI-related PDF conversion requests, providing a user-friendly
 * command line interface.
 */
class CLIController
{
    /**
     * @var array CLI arguments
     */
    private $args;

    /**
     * Constructor
     *
     * @param array $args CLI arguments
     */
    public function __construct(array $args = [])
    {
        $this->args = $args;
    }

    /**
     * Run the CLI controller
     *
     * @return int Exit code
     */
    public function run(): int
    {
        try {
            // Parse CLI arguments
            $command = $this->args[1] ?? 'help';

            // Execute command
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
     * Handle convert command
     *
     * @return int Exit code
     */
    private function handleConvert(): int
    {
        // Parse options
        $options = $this->parseOptions();

        // Check required parameters
        if (!isset($options['input'])) {
            $this->error('Missing required parameter: --input');
            return 1;
        }

        $inputPath = $options['input'];
        $outputPath = $options['output'] ?? $this->getOutputPath($inputPath);
        $generator = $options['generator'] ?? 'dompdf'; // Default to DomPDF
        $format = $options['format'] ?? 'A4';
        $margin = $options['margin'] ?? 20;
        $orientation = $options['orientation'] ?? 'portrait';
        $binary = $options['binary'] ?? ''; // Path to wkhtmltopdf binary

        // Check if input file exists
        if (!file_exists($inputPath)) {
            $this->error("Input file not found: {$inputPath}");
            return 1;
        }

        try {
            // Read Markdown content
            $markdown = file_get_contents($inputPath);

            // Create PDF generator options
            $generatorOptions = [
                'format' => $format,
                'margin' => $margin,
                'orientation' => $orientation,
            ];

            // If wkhtmltopdf binary path is provided
            if (!empty($binary) && $generator === 'wkhtmltopdf') {
                $generatorOptions['binary'] = $binary;
            }

            // Image quality settings (wkhtmltopdf only)
            if ($generator === 'wkhtmltopdf') {
                if (isset($options['image-quality'])) {
                    $generatorOptions['image_quality'] = (int)$options['image-quality'];
                }
                if (isset($options['image-dpi'])) {
                    $generatorOptions['image_dpi'] = (int)$options['image-dpi'];
                }
            }

            // Create PDF generator
            $pdfGenerator = PDFGeneratorFactory::create($generator, $generatorOptions);

            // Generate PDF (output path validation / overwrite is handled internally by the generator based on overwrite_existing)
            $this->info("Converting {$inputPath} to {$outputPath}...");

            $result = $pdfGenerator->generateFromMarkdown([
                'markdown' => $markdown,
                'outputPath' => $outputPath,
                'inputFile' => $inputPath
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
     * Handle batch convert command
     *
     * @return int Exit code
     */
    private function handleBatchConvert(): int
    {
        // Parse options
        $options = $this->parseOptions();

        // Check required parameters
        if (!isset($options['input'])) {
            $this->error('Missing required parameter: --input');
            return 1;
        }

        $inputDir = $options['input'];
        $outputDir = $options['output'] ?? $inputDir;
        $generator = $options['generator'] ?? 'dompdf'; // Default to DomPDF
        $format = $options['format'] ?? 'A4';
        $margin = $options['margin'] ?? 20;
        $orientation = $options['orientation'] ?? 'portrait';
        $binary = $options['binary'] ?? ''; // Path to wkhtmltopdf binary

        // Check if input directory exists
        if (!is_dir($inputDir)) {
            $this->error("Input directory not found: {$inputDir}");
            return 1;
        }

        // Create output directory
        if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true)) {
            $this->error("Failed to create output directory: {$outputDir}");
            return 1;
        }

        try {
            // Get Markdown files
            $files = glob($inputDir . '/*.{md,markdown}', GLOB_BRACE);

            if (empty($files)) {
                $this->info('No markdown files found in directory');
                return 0;
            }

            // Create PDF generator options
            $generatorOptions = [
                'format' => $format,
                'margin' => $margin,
                'orientation' => $orientation,
            ];

            // Whether to overwrite existing files: only enable overwrite when --overwrite is explicitly passed
            if (!empty($options['overwrite'])) {
                $generatorOptions['overwrite_existing'] = true;
            }

            // If wkhtmltopdf binary path is provided
            if (!empty($binary) && $generator === 'wkhtmltopdf') {
                $generatorOptions['binary'] = $binary;
            }

            // Create PDF generator
            $pdfGenerator = PDFGeneratorFactory::create($generator, $generatorOptions);

            // Convert each file
            $this->info("Found " . count($files) . " markdown files. Converting...");
            $successCount = 0;
            $failCount = 0;

            foreach ($files as $file) {
                $outputPath = $outputDir . '/' . basename($file, pathinfo($file, PATHINFO_EXTENSION)) . 'pdf';

                try {
                    // Read Markdown content
                    $markdown = file_get_contents($file);

                    // Generate PDF (output path validation / overwrite is handled internally by the generator based on overwrite_existing)
                    $this->info("Converting {$file} to {$outputPath}...");

                    $result = $pdfGenerator->generateFromMarkdown([
                        'markdown' => $markdown,
                        'outputPath' => $outputPath,
                        'inputFile' => $file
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
     * Handle check support command
     *
     * @return int Exit code
     */
    private function handleCheckSupport(): int
    {
        try {
            // Check wkhtmltopdf support
            $wkhtmltopdf = new \GAConvert\ExportPDF\module\WkhtmltopdfGenerator();
            $wkhtmltopdfSupported = $wkhtmltopdf->isSupported();

            // Check dompdf support
            $dompdf = new \GAConvert\ExportPDF\module\DompdfGenerator();
            $dompdfSupported = $dompdf->isSupported();

            $this->info('PDF Generator Support:');
            $this->info('- wkhtmltopdf: ' . ($wkhtmltopdfSupported ? 'Supported' : 'Not supported'));
            $this->info('- dompdf: ' . ($dompdfSupported ? 'Supported' : 'Not supported'));

            if ($dompdfSupported) {
                $this->success('Recommended generator: dompdf (stable and reliable)');
            } elseif ($wkhtmltopdfSupported) {
                $this->success('Recommended generator: wkhtmltopdf');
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
     * Display help information
     *
     * @return int Exit code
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
        $this->info('  --generator     PDF generator (dompdf, wkhtmltopdf)');
        $this->info('  --format        Page format (A4, Letter, etc.)');
        $this->info('  --margin        Page margin in mm');
        $this->info('  --orientation   Page orientation (portrait, landscape)');
        $this->info('  --binary        Path to wkhtmltopdf binary (only for wkhtmltopdf generator)');
        $this->info('');
        $this->info('Notes:');
        $this->info('  - DomPDF is the default generator with good performance');
        $this->info('  - wkhtmltopdf has better CSS and font support for complex documents');
        $this->info('');
        $this->info('Examples:');
        $this->info("  php {$script} convert --input=document.md --output=document.pdf");
        $this->info("  php {$script} batch --input=./docs --output=./pdfs");
        $this->info("  php {$script} convert --input=demo.md --output=demo.pdf --generator=dompdf");
        $this->info("  php {$script} convert --input=demo.md --output=demo.pdf --generator=wkhtmltopdf --binary=\"C:\\path\\to\\wkhtmltopdf.exe\"");
        $this->info("  php {$script} check-support");

        return 0;
    }

    /**
     * Parse CLI options
     *
     * @return array Options array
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
     * Output info message
     *
     * @param string $message Message
     */
    private function info(string $message): void
    {
        echo $message . PHP_EOL;
    }

    /**
     * Output success message
     *
     * @param string $message Message
     */
    private function success(string $message): void
    {
        echo "\033[32m" . $message . "\033[0m" . PHP_EOL;
    }

    /**
     * Output error message
     *
     * @param string $message Message
     */
    private function error(string $message): void
    {
        echo "\033[31mError: " . $message . "\033[0m" . PHP_EOL;
    }
}
