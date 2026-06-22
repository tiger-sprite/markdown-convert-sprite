<?php

/**
 * WkhtmltopdfGenerator.php
 *
 * Convert HTML to PDF using wkhtmltopdf
 */

namespace GAConvert\ExportPDF\module;

// Load system configuration
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// Load Logger class
require_once __DIR__ . '/../utils/Logger.php';

use Knp\Snappy\Pdf;
use GAConvert\ExportPDF\utils\Logger;

class WkhtmltopdfGenerator extends AbstractPDFGenerator
{
    /**
     * @var Pdf wkhtmltopdf instance
     */
    private $pdf;

    /**
     * @var string wkhtmltopdf binary path
     */
    private $binary;

    /**
     * Constructor
     *
     * @param array $options Configuration options
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $this->binary = $options['binary'] ?? $this->findBinary();

        if ($this->isSupported()) {
            // Log wkhtmltopdf initialization info
            Logger::info("Initializing wkhtmltopdf generator", [
                'binary_path' => $this->binary,
                'environment' => DIRECTORY_SEPARATOR === '\\' ? 'Windows' : 'Linux',
                'display' => getenv('DISPLAY') ?: 'not set'
            ]);

            // In Linux environment, modify binary path if xvfb-run is needed
            $effectiveBinary = $this->getEffectiveBinary();
            $this->pdf = new Pdf($effectiveBinary);
            $this->configurePdf();
        } else {
            // Log the reason for unsupported status
            Logger::fatal("wkhtmltopdf not supported", [
                'binary_path' => $this->binary ?: 'not found',
                'binary_exists' => $this->binary ? file_exists($this->binary) : false,
                'binary_executable' => $this->binary && file_exists($this->binary) ? is_executable($this->binary) : false,
                'environment' => DIRECTORY_SEPARATOR === '\\' ? 'Windows' : 'Linux'
            ]);
        }
    }

    /**
     * Generate PDF from HTML
     *
     * @param array $data Array containing html, title, and outputPath
     * @return bool|string Returns true or PDF content on success, false on failure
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
            // Prepare HTML
            $html = $this->prepareHtml(
                $data['html'],
                $data['title'] ?? $this->options['title']
            );

            // Generate PDF
            if (isset($data['outputPath'])) {
                // Save to file
                $this->pdf->generateFromHtml($html, $data['outputPath']);
                return true;
            } else {
                // Return PDF content
                return $this->pdf->getOutputFromHtml($html);
            }
        } catch (\Exception $e) {
            // Log detailed wkhtmltopdf exception info for troubleshooting binary path / HTML content issues
            Logger::conversionFailed('wkhtmltopdf generatePDF exception: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'code'      => $e->getCode(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);
            return false;
        }
    }

    /**
     * Check if the environment supports wkhtmltopdf
     *
     * @return bool Whether the environment supports it
     */
    public function isSupported(): bool
    {
        // On Windows, only check if the file exists, not whether it is executable
        if (DIRECTORY_SEPARATOR === '\\') {
            return !empty($this->binary) && file_exists($this->binary);
        }

        // On Linux/Mac, check if the file exists and is executable
        return !empty($this->binary) && file_exists($this->binary) && is_executable($this->binary);
    }

    /**
     * Find the wkhtmltopdf binary
     *
     * @return string|null Binary path or null
     */
    private function findBinary(): ?string
    {
        // Common wkhtmltopdf paths
        $paths = [
            '/usr/local/bin/wkhtmltopdf',
            '/usr/bin/wkhtmltopdf',
            'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\Program Files (x86)\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'wkhtmltopdf',
            'wkhtmltopdf.exe'
        ];

        // Check environment variables
        $pathEnv = getenv('PATH');
        if ($pathEnv) {
            $pathDirs = explode(PATH_SEPARATOR, $pathEnv);
            foreach ($pathDirs as $dir) {
                $dir = rtrim($dir, DIRECTORY_SEPARATOR);
                $paths[] = $dir . DIRECTORY_SEPARATOR . 'wkhtmltopdf';
                $paths[] = $dir . DIRECTORY_SEPARATOR . 'wkhtmltopdf.exe';
            }
        }

        // Windows-specific paths
        if (DIRECTORY_SEPARATOR === '\\') {
            // Check all subdirectories under Program Files
            $progFiles = [
                'C:\\Program Files',
                'C:\\Program Files (x86)'
            ];

            foreach ($progFiles as $progDir) {
                if (is_dir($progDir)) {
                    $subDirs = glob($progDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR);
                    foreach ($subDirs as $dir) {
                        if (stripos($dir, 'wkhtmltopdf') !== false) {
                            $paths[] = $dir . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'wkhtmltopdf.exe';
                            $paths[] = $dir . DIRECTORY_SEPARATOR . 'wkhtmltopdf.exe';
                        }
                    }
                }
            }
        }

        // Check each path
        foreach ($paths as $path) {
            if (file_exists($path)) {
                // Skip executable check on Windows due to different permission model
                if (DIRECTORY_SEPARATOR === '\\' || is_executable($path)) {
                    return $path;
                }
            }
        }

        // On Windows, try using the where command to locate
        if (DIRECTORY_SEPARATOR === '\\' && function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
            $output = [];
            $returnVar = 0;
            exec('where wkhtmltopdf 2>NUL', $output, $returnVar);
            if ($returnVar === 0 && !empty($output[0])) {
                return $output[0];
            }
        }
        // Try using the which command to locate (Unix/Linux only)
        elseif (function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
            $output = [];
            $returnVar = 0;
            exec('which wkhtmltopdf 2>/dev/null', $output, $returnVar);
            if ($returnVar === 0 && !empty($output[0])) {
                return $output[0];
            }
        }

        return null;
    }

    /**
     * Get the effective binary path
     * In Linux environment, use xvfb-run if X11 is needed but no display server is available
     *
     * @return string Effective binary path
     */
    private function getEffectiveBinary(): string
    {
        // On Windows, return the original path directly
        if (DIRECTORY_SEPARATOR === '\\') {
            return $this->binary;
        }

        // On Linux, check if xvfb-run is needed
        if ($this->needsXvfb()) {
            // Check if xvfb-run is available
            $xvfbPath = $this->findXvfb();
            if ($xvfbPath) {
                // Wrap wkhtmltopdf with xvfb-run
                Logger::info("Using xvfb-run for headless environment: {$xvfbPath}");
                return "{$xvfbPath} -a -s \"-screen 0 1024x768x24\" {$this->binary}";
            } else {
                // xvfb-run not found, log a warning
                Logger::warning("Running in headless environment but xvfb-run not found. PDF generation may fail.", [
                    'environment' => 'Linux headless',
                    'display' => getenv('DISPLAY') ?: 'not set',
                    'solution' => 'Install xvfb: sudo yum install -y xorg-x11-server-Xvfb (CentOS/RHEL) or sudo apt-get install -y xvfb (Ubuntu/Debian)'
                ]);
            }
        }

        return $this->binary;
    }

    /**
     * Check if xvfb-run is needed
     *
     * @return bool
     */
    private function needsXvfb(): bool
    {
        // Skip if explicitly configured to disable xvfb
        if (isset($this->options['disable_xvfb']) && $this->options['disable_xvfb']) {
            return false;
        }

        // Check for the DISPLAY environment variable
        if (!empty(getenv('DISPLAY'))) {
            return false;
        }

        // In headless environments, xvfb is usually needed
        return true;
    }

    /**
     * Find the xvfb-run binary
     *
     * @return string|null xvfb-run path, or null if not found
     */
    private function findXvfb(): ?string
    {
        $paths = [
            '/usr/bin/xvfb-run',
            '/usr/local/bin/xvfb-run',
            '/bin/xvfb-run',
        ];

        foreach ($paths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        // Try using the which command to locate
        $which = trim(shell_exec('which xvfb-run 2>/dev/null') ?? '');
        if (!empty($which) && file_exists($which) && is_executable($which)) {
            return $which;
        }

        return null;
    }

    /**
     * Configure the PDF generator
     */
    private function configurePdf(): void
    {
        // Set basic options
        $this->pdf->setOption('encoding', 'UTF-8');
        $this->pdf->setOption('page-size', $this->options['format']);
        $this->pdf->setOption('orientation', $this->options['orientation']);

        // Set margins
        $margin = $this->options['margin'];
        $this->pdf->setOption('margin-top', "{$margin}mm");
        $this->pdf->setOption('margin-right', "{$margin}mm");
        $this->pdf->setOption('margin-bottom', "{$margin}mm");
        $this->pdf->setOption('margin-left', "{$margin}mm");

        // Set other options
        $this->pdf->setOption('print-media-type', true);
        $this->pdf->setOption('enable-local-file-access', true);
        $this->pdf->setOption('disable-smart-shrinking', true);

        // Image quality settings (reduce PDF size)
        // image-quality: 0-100, default 94, lower values reduce file size
        $this->pdf->setOption('image-quality', $this->options['image_quality'] ?? 85);
        // image-dpi: Image DPI, default 600, lower values reduce file size
        $this->pdf->setOption('image-dpi', $this->options['image_dpi'] ?? 300);

        // Set custom options
        if (isset($this->options['pdf_options']) && is_array($this->options['pdf_options'])) {
            foreach ($this->options['pdf_options'] as $key => $value) {
                $this->pdf->setOption($key, $value);
            }
        }
    }
}
