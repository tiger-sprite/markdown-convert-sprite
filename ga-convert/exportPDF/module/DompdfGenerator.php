<?php

/**
 * DompdfGenerator.php
 *
 * DOMPDF PDF Generator - Core component of the ExportPDF module
 *
 * Features:
 * - Converts HTML content to PDF documents using the DOMPDF library (pure PHP, no external dependencies)
 * - Supports automatic Chinese font detection, registration, and cache management
 * - Provides enhanced font warmup mechanism to prevent garbled Chinese characters on first conversion
 * - Supports complex HTML structures and CSS style rendering
 * - Provides table optimization and HTML structure repair functionality
 *
 * Font support features:
 * - Prefers SimHei (a verified stable Chinese font)
 * - Automatically loads font files from the assets/fonts directory
 * - Supports system font fallback mechanism
 * - Enhanced font cache warmup and validation mechanism
 * - Font subsetting support to control PDF file size
 *
 * Core solutions:
 * - Multi-layer font cache warmup: ensures complete font cache through iterative rendering
 * - Internal cache clearing: clears DomPDF internal font cache to avoid state inconsistency
 * - Dompdf instance recreation: ensures the latest font configuration is used
 * - Comprehensive font preloading: performs font warmup before actual conversion
 *
 * Usage examples:
 * ```php
 * // Basic usage
 * $generator = new DompdfGenerator(['format' => 'A4', 'orientation' => 'portrait']);
 * $success = $generator->convertFile('input.md', 'output.pdf');
 *
 * // Advanced configuration
 * $options = [
 *     'format' => 'A4',
 *     'orientation' => 'landscape',
 *     'margin' => [10, 10, 10, 10],
 *     'font_dir' => '/custom/fonts/path'
 * ];
 * $generator = new DompdfGenerator($options);
 * $result = $generator->generatePDF([
 *     'html' => '<h1>Test Document</h1><p>Chinese content test</p>',
 *     'title' => 'Test PDF',
 *     'outputPath' => 'output.pdf'
 * ]);
 * ```
 *
 * @package GAConvert\ExportPDF\module
 * @author adam
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

// Load system configuration
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

use GAConvert\ExportPDF\utils\Logger;

class DompdfGenerator extends AbstractPDFGenerator
{
    /**
     * @var \Dompdf\Dompdf Core Dompdf instance
     *
     * Used to perform HTML to PDF conversion operations.
     * This instance is initialized with font directories, cache settings, and other key parameters.
     */
    private $dompdf;

    /**
     * @var \Dompdf\Options Dompdf configuration options
     *
     * Contains all DOMPDF configuration parameters, such as:
     * - Font directory and cache settings
     * - HTML5 parser enabled status
     * - Font subsetting configuration
     * - Security-related settings (PHP code execution, remote resource access, etc.)
     */
    private $dompdfOptions;

    /**
     * @var string|null Currently used Chinese font name
     *
     * Stores the successfully registered and verified Chinese font name (e.g., 'simhei').
     * This font is used for rendering all Chinese content.
     * null indicates no available Chinese font has been detected yet.
     */
    private $usedChineseFont = null;

    /**
     * Constructor - Initializes the DOMPDF generator
     *
     * Creates a DompdfGenerator instance and performs necessary initialization.
     * Automatically detects and registers Chinese fonts, establishing the font cache mechanism.
     *
     * @param array $options Configuration options array, supports the following parameters:
     *   - format: Page format (default: 'A4')
     *   - orientation: Page orientation (default: 'portrait', optional: 'landscape')
     *   - margin: Page margins [top, right, bottom, left] (default: [10, 10, 10, 10])
     *   - font_dir: Custom font directory path (default: cache/fonts)
     *   - dompdf_options: DOMPDF-specific options array
     *   - simplified_mode: Simplified mode (forced enabled to avoid font embedding issues)
     *
     * @throws \Exception Throws an exception when the DOMPDF library is unavailable
     *
     * @example
     * ```php
     * // Basic usage
     * $generator = new DompdfGenerator();
     *
     * // Custom configuration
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
        // For the Dompdf generator, always enable simplified mode to avoid font embedding issues
        $options['simplified_mode'] = true;

        parent::__construct($options);

        // Check if Dompdf is available
        if ($this->isSupported()) {
            $this->initDompdf();
        }
    }

    /**
     * Generate PDF from HTML - Core conversion method
     *
     * This is the core method of DompdfGenerator, responsible for converting HTML content to PDF documents.
     * Includes full font preprocessing, HTML optimization, and PDF generation workflow.
     *
     * Processing flow:
     * 1. Validate input parameters and environment support
     * 2. Set execution time limit (5 minutes)
     * 3. Preprocess HTML (table optimization, CSS fixes)
     * 4. Add Chinese font styles and encoding declarations
     * 5. Execute font preloading (prevents garbled characters on first conversion)
     * 6. Load HTML into DOMPDF and set page parameters
     * 7. Render PDF and output to file or return content
     *
     * @param array $data Conversion parameters array, containing the following fields:
     *   - html (string, required): HTML content to convert
     *   - title (string, optional): PDF document title
     *   - outputPath (string, optional): Output file path, if not provided returns PDF content
     *
     * @return bool|string Conversion result:
     *   - When outputPath is provided: returns true on success, false on failure
     *   - When outputPath is not provided: returns PDF binary content on success, false on failure
     *
     * @throws \RuntimeException When unable to create output directory or write file
     *
     * @example
     * ```php
     * // Save to file
     * $result = $generator->generatePDF([
     *     'html' => '<h1>Test Document</h1><p>Chinese content</p>',
     *     'title' => 'Test PDF',
     *     'outputPath' => 'output.pdf'
     * ]);
     *
     * // Get PDF content
     * $pdfContent = $generator->generatePDF([
     *     'html' => '<h1>Test Document</h1><p>Chinese content</p>',
     *     'title' => 'Test PDF'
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
            // Set maximum execution time to avoid timeout
            $originalTimeout = ini_get('max_execution_time');
            set_time_limit(300); // Set to 5 minutes

            // Preprocess HTML, fix table issues
            $html = $this->preprocessHtml($data['html']);

            // Prepare HTML, handle Chinese fonts
            $html = $this->prepareHtml(
                $html,
                $data['title'] ?? $this->options['title']
            );

            // Forcefully specify document encoding
            if (strpos($html, '<meta charset') === false && strpos($html, 'Content-Type') === false) {
                $html = preg_replace('/<head>/i', '<head><meta charset="UTF-8">', $html);
            }

            // Use simplified font styles (without embedding fonts)
            $html = $this->addSimplifiedChineseFontStyles($html);

            // Set page margins for Dompdf to prevent content from being clipped on the right edge
            $html = $this->addPageMarginStyles($html);

            // Perform font preloading on first use
            $this->ensureFontPreloaded($html);

            // Load HTML with correct encoding
            $this->dompdf->loadHtml($html, 'UTF-8');

            // Set paper size and orientation
            $this->dompdf->setPaper($this->options['format'], $this->options['orientation']);

            // Render PDF
            $this->dompdf->render();

            // Restore original timeout setting
            set_time_limit($originalTimeout);

            // Output PDF
            if (isset($data['outputPath'])) {
                // Convert relative path to absolute path
                $outputPath = $this->getAbsolutePath($data['outputPath']);

                // Ensure directory exists
                $outputDir = dirname($outputPath);
                if (!is_dir($outputDir)) {
                    if (!mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
                        throw new \RuntimeException("Unable to create directory: " . $outputDir);
                    }
                }

                // Save to file
                $pdfContent = $this->dompdf->output();
                $bytes = file_put_contents($outputPath, $pdfContent);

                if ($bytes === false) {
                    throw new \RuntimeException("Unable to write file: " . $outputPath);
                }

                return true;
            } else {
                // Return PDF content
                return $this->dompdf->output();
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Convert relative path to absolute path
     *
     * @param string $path Input path
     * @return string Absolute path
     */
    private function getAbsolutePath(string $path): string
    {
        $path = $this->fixPath($path);

        // If already an absolute path, return directly
        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        // Get current working directory
        $cwd = getcwd();
        if ($cwd === false) {
            $cwd = dirname(dirname(dirname(__DIR__)));
        }

        // Combine path, but avoid duplicate drive letters on Windows
        if (DIRECTORY_SEPARATOR === '\\' && preg_match('/^[A-Z]:/i', $cwd) && !preg_match('/^[A-Z]:/i', $path)) {
            // Handle relative paths on Windows, ensure no duplicate drive letter
            $absolutePath = $cwd . DIRECTORY_SEPARATOR . $path;
        } else {
            $absolutePath = $path;
        }

        return $absolutePath;
    }

    /**
     * Check if path is an absolute path
     *
     * @param string $path Path
     * @return bool Whether it is an absolute path
     */
    private function isAbsolutePath(string $path): bool
    {
        // Windows path detection
        if (DIRECTORY_SEPARATOR === '\\') {
            return (strlen($path) > 1 && preg_match('/^[A-Z]:/i', $path)) || substr($path, 0, 2) === '\\\\';
        }

        // Unix path detection
        return $path[0] === '/';
    }

    /**
     * Normalize path
     *
     * @param string $path Path
     * @return string Normalized path
     */
    private function normalizePath(string $path): string
    {
        // Replace all backslashes with forward slashes
        $path = str_replace('\\', '/', $path);

        // Split path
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

        // Recombine path
        $path = implode('/', $absolutes);

        // Add drive prefix (Windows)
        if (preg_match('/^[A-Z]:(.*)/', $parts[0], $matches)) {
            $path = $parts[0] . '/' . $path;
        } else if (substr($path, 0, 2) === '//') {
            // UNC path
            $path = '//' . $path;
        } else if ($path[0] !== '/') {
            // Add root path indicator
            $path = '/' . $path;
        }

        // Convert back to system separator
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);

        return $path;
    }



    /**
     * Check if the environment supports Dompdf
     *
     * @return bool Whether the environment supports it
     */
    public function isSupported(): bool
    {
        return class_exists('\\Dompdf\\Dompdf');
    }

    /**
     * Initialize Dompdf
     */
    private function initDompdf(): void
    {
        try {
            // Create Dompdf options
            $this->dompdfOptions = new \Dompdf\Options();
            $this->dompdfOptions->set('isHtml5ParserEnabled', true);
            $this->dompdfOptions->set('isPhpEnabled', false);
            $this->dompdfOptions->set('isRemoteEnabled', true);

            // Enable UTF-8 support and use the print media type,
            // so that @media print styles in assets/css/github.css
            // (e.g., setting .markdown-body max-width to 100%)
            // take effect when generating PDF, preventing right-side content from being clipped
            $this->dompdfOptions->set('defaultMediaType', 'print');
            // Re-enable font subsetting to reduce PDF file size
            $this->dompdfOptions->set('isFontSubsettingEnabled', true);
            $this->dompdfOptions->set('tempDir', sys_get_temp_dir());
            // Allow access to local resources in the entire project directory (including fonts in assets/fonts),
            // while retaining Dompdf's own rootDir as an additional security root directory
            $this->dompdfOptions->set('chroot', GA_PATH);

            // Set font cache related options
            $this->dompdfOptions->set('fontHeightRatio', 1.1);
            $this->dompdfOptions->set('isJavascriptEnabled', false);

            // Attempt to increase memory limit to 512M (may be limited by server configuration)
            ini_set('memory_limit', '512M');

            // Set font working directory - use cache/fonts to store generated font files
            $fontDir = $this->options['font_dir'] ?? GA_CACHE_DIR . 'fonts';
            $fontDir = $this->fixPath($fontDir);
            if (!is_dir($fontDir)) {
                // Use 777 permissions when creating directory to ensure both CLI and web can write
                mkdir($fontDir, 0777, true);
                // On some systems, mkdir may not set the correct permissions, so ensure again
                chmod($fontDir, 0777);
            }
            $this->dompdfOptions->setFontDir($fontDir);

            // Set font cache directory - same as font directory
            $fontCache = $fontDir;
            $this->dompdfOptions->setFontCache($fontCache);

            // Create Dompdf instance
            $this->dompdf = new \Dompdf\Dompdf($this->dompdfOptions);

            // Register fonts and ensure cache is established
            $this->ensureFontCacheReady();

            // Set default font, prefer successfully registered Chinese font
            if ($this->usedChineseFont) {
                $this->dompdfOptions->set('defaultFont', $this->usedChineseFont);
            } else {
                // If no Chinese font found, use default
                $this->dompdfOptions->set('defaultFont', 'DejaVu Sans');
            }

            // Set custom options
            if (isset($this->options['dompdf_options']) && is_array($this->options['dompdf_options'])) {
                foreach ($this->options['dompdf_options'] as $key => $value) {
                    $this->dompdfOptions->set($key, $value);
                }
            }
        } catch (\Exception $e) {
            // Catch exception but do not log
        }
    }





    /**
     * Add simplified Chinese font styles (without embedding fonts, only declare font families)
     *
     * @param string $html Original HTML
     * @return string Processed HTML
     */
    private function addSimplifiedChineseFontStyles(string $html): string
    {
        // Use common Chinese font families, without embedding fonts, and add table styles
        $fontStyle = "<style>
            body, p, div, span, h1, h2, h3, h4, h5, h6, table, td, th, ul, ol, li, dl, dt, dd, pre, code, blockquote {
                font-family: 'Microsoft YaHei', 'SimHei', 'SimSun', 'NSimSun', 'FangSong', 'STFangsong',
                             'STSong', 'STHeiti', 'STKaiti', 'Arial Unicode MS', 'PingFang SC',
                             sans-serif !important;
            }

            /* Table style optimization to avoid DomPDF issues */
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

            /* Ensure table content does not overflow */
            table.dompdf-table td,
            table.dompdf-table th {
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                max-width: 200px !important;
            }
        </style>";

        // Insert into the head section of HTML
        if (strpos($html, '</head>') !== false) {
            $html = str_replace('</head>', $fontStyle . '</head>', $html);
        } else {
            // If there is no </head> tag, try adding a complete head tag at the beginning
            if (strpos($html, '<html') !== false && strpos($html, '<head>') === false) {
                $html = preg_replace('/(<html[^>]*>)/i', '$1<head>' . $fontStyle . '</head>', $html);
            } else {
                // If there is no html tag, add basic HTML structure
                $html = "<!DOCTYPE html><html><head><meta charset=\"UTF-8\">" . $fontStyle . "</head><body>" . $html . "</body></html>";
            }
        }

        return $html;
    }

    /**
     * Set page margins for Dompdf via @page CSS rule to prevent content from being clipped on the right edge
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
     * Fix path, ensure path format is correct and suitable for the current platform
     *
     * @param string $path Path to fix
     * @return string Fixed path
     */
    private function fixPath(string $path): string
    {
        // Replace all forward slashes with the current system's directory separator
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);

        // Fix drive letter issues on Windows systems
        if (DIRECTORY_SEPARATOR === '\\') {
            // Fix missing colon in Windows drive letter format (e.g., F\path becomes F:\path)
            if (preg_match('/^([A-Za-z])\\\\/', $path) && strpos($path, ':') === false) {
                $path = substr($path, 0, 1) . ':' . substr($path, 1);
            }

            // Ensure path uses the correct directory separator
            $path = str_replace('/', '\\', $path);
        }

        return $path;
    }

    /**
     * Preprocess HTML, fix table and other DomPDF compatibility issues
     *
     * @param string $html Original HTML
     * @return string Processed HTML
     */
    private function preprocessHtml(string $html): string
    {
        // Since DomPDF 2.0 has serious bugs when processing tables, convert tables to simple format
        $html = $this->convertTablesToSimpleFormat($html);

        // Remove CSS properties that may cause issues
        $html = $this->removeProblematicCss($html);

        return $html;
    }

    /**
     * Convert tables to simple format to avoid DomPDF table bugs
     *
     * @param string $html Original HTML
     * @return string Processed HTML
     */
    private function convertTablesToSimpleFormat(string $html): string
    {
        // Use regex to find and replace tables
        return preg_replace_callback('/<table[^>]*>(.*?)<\/table>/s', function ($matches) {
            return $this->convertSingleTableToSimpleFormat($matches[0]);
        }, $html);
    }

    /**
     * Convert a single table to simple div format
     *
     * @param string $tableHtml Table HTML
     * @return string Converted HTML
     */
    private function convertSingleTableToSimpleFormat(string $tableHtml): string
    {
        // Parse the table using DOMDocument
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);

        // Wrap table for proper parsing
        $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $tableHtml . '</body></html>';
        $dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $table = $dom->getElementsByTagName('table')->item(0);
        if (!$table) {
            return $tableHtml; // If parsing fails, return original content
        }

        $result = '<div class="table-container" style="margin: 15px 0; border: 1px solid #ddd; padding: 10px;">';

        // Find all rows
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
     * Fix table structure to meet DomPDF requirements
     *
     * @param string $html Original HTML
     * @return string Fixed HTML
     */
    private function fixTableStructure(string $html): string
    {
        // Use DOMDocument to properly handle HTML structure
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        // Suppress HTML parsing warnings
        libxml_use_internal_errors(true);

        // Load HTML with necessary encoding declaration
        $htmlWithEncoding = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $dom->loadHTML($htmlWithEncoding, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        // Find all tables
        $tables = $dom->getElementsByTagName('table');

        foreach ($tables as $table) {
            $this->fixSingleTable($table);
        }

        // Get body content
        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body) {
            $result = '';
            foreach ($body->childNodes as $node) {
                $result .= $dom->saveHTML($node);
            }
            return $result;
        }

        // If processing fails, return original HTML
        return $html;
    }

    /**
     * Fix structure of a single table
     *
     * @param \DOMElement $table Table element
     */
    private function fixSingleTable(\DOMElement $table): void
    {
        $dom = $table->ownerDocument;

        // Ensure table has tbody
        $tbody = null;

        // Find existing tbody
        foreach ($table->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                if ($child->nodeName === 'tbody') {
                    $tbody = $child;
                    break;
                }
            }
        }

        // If no tbody, create one
        if (!$tbody) {
            $tbody = $dom->createElement('tbody');

            // Move all direct tr elements into tbody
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

        // Ensure each tr has enough td/th
        $this->normalizeTableRows($table);

        // Add table style class
        $class = $table->getAttribute('class');
        if (empty($class)) {
            $table->setAttribute('class', 'dompdf-table');
        } else {
            $table->setAttribute('class', $class . ' dompdf-table');
        }
    }

    /**
     * Normalize table rows, ensuring each row has the same number of cells
     *
     * @param \DOMElement $table Table element
     */
    private function normalizeTableRows(\DOMElement $table): void
    {
        $dom = $table->ownerDocument;
        $maxCols = 0;
        $rows = [];

        // Collect all rows and calculate the maximum column count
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

        // Add empty cells to rows with insufficient columns
        foreach ($rows as $rowData) {
            $tr = $rowData['tr'];
            $currentCols = $rowData['cols'];

            if ($currentCols < $maxCols) {
                $cellsToAdd = $maxCols - $currentCols;
                $isHeaderRow = false;

                // Check if it is a header row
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
     * Simplify table styles, removing complex styles not supported by DomPDF
     *
     * @param string $html Original HTML
     * @return string Processed HTML
     */
    private function simplifyTableStyles(string $html): string
    {
        // Remove complex CSS selectors and properties
        $html = preg_replace('/style\s*=\s*["\'][^"\']*border-collapse[^"\']*["\']/', '', $html);
        $html = preg_replace('/style\s*=\s*["\'][^"\']*table-layout[^"\']*["\']/', '', $html);

        return $html;
    }

    /**
     * Remove CSS properties that may cause DomPDF issues
     *
     * @param string $html Original HTML
     * @return string Processed HTML
     */
    private function removeProblematicCss(string $html): string
    {
        // Remove CSS properties that may cause issues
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
     * Ensure font cache is ready
     * Check and establish font cache before conversion to avoid garbled Chinese characters on first use
     */
    private function ensureFontCacheReady(): void
    {
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // Check if font cache already exists
        if ($this->isFontCacheReady($fontDir)) {
            Logger::info("Font cache already exists, loading existing fonts");
            $this->loadExistingFonts();
            return;
        }

        Logger::info("Font cache not ready, initializing fonts...");

        // Register fonts and establish cache
        $this->registerFonts();

        // If a font was successfully registered, perform warmup
        if ($this->usedChineseFont) {
            $this->warmupFontCache();
        }
    }

    /**
     * Check if font cache is ready
     */
    private function isFontCacheReady(string $fontDir): bool
    {
        // Check if key files exist
        $installedFontsFile = $fontDir . DIRECTORY_SEPARATOR . 'installed-fonts.json';

        if (!file_exists($installedFontsFile)) {
            Logger::info("installed-fonts.json not found, cache not ready");
            return false;
        }

        // Check installed-fonts.json content
        $installedFonts = json_decode(file_get_contents($installedFontsFile), true);
        if (!isset($installedFonts['simhei'])) {
            Logger::info("simhei font not found in installed-fonts.json, cache not ready");
            return false;
        }

        // Check if paths in installed-fonts.json are valid
        // If the path is absolute but the file does not exist, the project directory has changed and needs regeneration
        $needRegenerate = false;
        foreach ($installedFonts['simhei'] as $variant => $path) {
            // If it is an absolute path (contains drive letter or starts with /)
            if (preg_match('/^[A-Za-z]:/', $path) || strpos($path, '/') === 0) {
                // Check if file exists (need to add extension)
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
            // Delete invalid cache file, let the system regenerate
            @unlink($installedFontsFile);
            return false;
        }

        // Check if all necessary cache files for Chinese font exist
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
     * Load existing font configuration
     */
    private function loadExistingFonts(): void
    {
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // Check installed fonts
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
     * Warm up font cache
     * Ensures complete font cache by repeatedly rendering test documents containing various Chinese characters
     */
    private function warmupFontCache(): void
    {
        try {
            Logger::info("Warming up font cache with comprehensive Chinese characters...");

            $fontDir = $this->dompdfOptions->getFontDir();
            if (is_array($fontDir)) {
                $fontDir = $fontDir[0];
            }

            // Create test HTML with comprehensive Chinese characters to ensure complete font metric file generation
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

            // Render multiple times to ensure font cache is fully established
            for ($i = 0; $i < 5; $i++) {
                Logger::info("Font cache warmup iteration " . ($i + 1));

                // Create new Dompdf instance for warmup
                $tempDompdf = new \Dompdf\Dompdf($this->dompdfOptions);
                $tempDompdf->loadHtml($testHtml);
                $tempDompdf->setPaper('A4', 'portrait');
                $tempDompdf->render();

                // Force save font cache
                $this->forceFontCacheSave($tempDompdf);

                // Wait for font cache file writing
                usleep(300000); // 0.3 seconds

                // Verify if font cache files have been generated
                if ($this->validateFontCacheFiles($fontDir)) {
                    Logger::info("Font cache files validated successfully after iteration " . ($i + 1));

                    // Perform an additional verification render
                    $verifyDompdf = new \Dompdf\Dompdf($this->dompdfOptions);
                    $verifyDompdf->loadHtml($testHtml);
                    $verifyDompdf->setPaper('A4', 'portrait');
                    $verifyDompdf->render();

                    Logger::info("Font cache verification render completed");
                    break;
                }
            }

            // Final validation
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
     * Force save font cache
     */
    private function forceFontCacheSave(\Dompdf\Dompdf $dompdf): void
    {
        try {
            // Get font metrics object
            $fontMetrics = $dompdf->getFontMetrics();

            // Force save font family cache
            $fontMetrics->saveFontFamilies();

            // Force clear internal font cache to ensure reload on next use
            $this->clearInternalFontCache($dompdf);

            Logger::info("Font cache forcibly saved and internal cache cleared");
        } catch (\Exception $e) {
            Logger::warning("Failed to force save font cache", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Clear DomPDF internal font cache
     */
    private function clearInternalFontCache(\Dompdf\Dompdf $dompdf): void
    {
        try {
            // Get Canvas object
            $canvas = $dompdf->getCanvas();

            // If it is a CPDF canvas, clear its font cache
            if (method_exists($canvas, 'get_cpdf')) {
                $cpdf = $canvas->get_cpdf();
                if (is_object($cpdf) && property_exists($cpdf, 'fonts')) {
                    $cpdf->fonts = [];
                    Logger::info("CPDF internal font cache cleared");
                }
            }

            // Force reload font metrics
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
     * Validate font cache file integrity
     */
    private function validateFontCacheFiles(string $fontDir): bool
    {
        try {
            // Check necessary font cache files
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

                // Check if files are empty
                foreach ($files as $file) {
                    if (filesize($file) < 100) { // Font cache files should have a certain size
                        Logger::info("Font cache file too small: {$file}");
                        return false;
                    }
                }
            }

            // Check installed-fonts.json file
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
     * Wait for font cache files to be generated
     */
    private function waitForFontCacheGeneration(string $fontFamily, string $fontDir): void
    {
        $maxWaitTime = 5; // Maximum wait of 5 seconds
        $checkInterval = 0.1; // Check every 0.1 seconds
        $waited = 0;

        Logger::info("Waiting for font cache generation for {$fontFamily}...");

        while ($waited < $maxWaitTime) {
            // Check if font cache files have been generated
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

                // Check file size
                foreach ($files as $file) {
                    if (filesize($file) < 50) {
                        $allFilesExist = false;
                        break 2;
                    }
                }
            }

            // Also check installed-fonts.json file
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

            usleep($checkInterval * 1000000); // Convert to microseconds
            $waited += $checkInterval;
        }

        Logger::warning("Font cache generation timeout for {$fontFamily} after {$maxWaitTime}s");
    }

    /**
     * Ensure font preloading
     * Preload fonts before actual conversion to avoid garbled characters on first use
     */
    private function ensureFontPreloaded(string $html): void
    {
        if (!$this->usedChineseFont) {
            return; // No Chinese font, skip
        }

        try {
            Logger::info("Performing comprehensive font preload...");

            // Force recreate Dompdf instance to ensure latest font cache is used
            $this->recreateDompdfInstance();

            // Create a preload HTML containing actual content samples
            $preloadHtml = $this->createPreloadHtml($html);

            // Use the current Dompdf instance for preloading (not a temporary instance)
            $this->dompdf->loadHtml($preloadHtml, 'UTF-8');
            $this->dompdf->setPaper($this->options['format'], $this->options['orientation']);

            // Render without output, just to trigger font metric calculation
            $this->dompdf->render();

            // Recreate Dompdf instance for actual conversion
            $this->recreateDompdfInstance();

            Logger::info("Font preload completed successfully");
        } catch (\Exception $e) {
            Logger::warning("Font preload failed, but continuing", [
                'error' => $e->getMessage()
            ]);
            // If preloading fails, ensure instance is recreated
            $this->recreateDompdfInstance();
        }
    }

    /**
     * Recreate Dompdf instance
     * Ensures the latest font cache and configuration are used
     */
    private function recreateDompdfInstance(): void
    {
        try {
            // Save the currently used font
            $currentFont = $this->usedChineseFont;

            // Recreate Dompdf instance
            $this->dompdf = new \Dompdf\Dompdf($this->dompdfOptions);

            // Restore font setting
            $this->usedChineseFont = $currentFont;

            Logger::info("Dompdf instance recreated successfully");
        } catch (\Exception $e) {
            Logger::warning("Failed to recreate Dompdf instance", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Create HTML for font preloading
     */
    private function createPreloadHtml(string $originalHtml): string
    {
        // Extract Chinese character samples from original HTML
        $chineseChars = $this->extractChineseCharacters($originalHtml);

        // Create simplified HTML containing these characters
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
     * Extract Chinese characters from HTML
     */
    private function extractChineseCharacters(string $html): string
    {
        // Remove HTML tags
        $text = strip_tags($html);

        // Extract Chinese characters
        preg_match_all('/[\x{4e00}-\x{9fff}]+/u', $text, $matches);

        $chineseChars = implode('', $matches[0]);

        // Limit length to prevent preload HTML from being too large
        if (mb_strlen($chineseChars) > 200) {
            $chineseChars = mb_substr($chineseChars, 0, 200);
        }

        // If no Chinese characters extracted, use default sample
        if (empty($chineseChars)) {
            $chineseChars = '中华人民共和国北京上海广州深圳天津重庆成都西安南京杭州';
        }

        return $chineseChars;
    }

    /**
     * Register fonts
     */
    private function registerFonts(): void
    {
        // Get font directory
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // Set font priority order - only keep the verified SimHei font
        $priorityFonts = [
            'simhei.ttf' => 'simhei'  // Use the verified SimHei font
        ];

        // Read static font files from assets/fonts, save generated files to cache/fonts
        $assetsPath = $this->fixPath(GA_PATH . 'assets' . DIRECTORY_SEPARATOR . 'fonts');

        // First try to register static font files from assets/fonts directory
        foreach ($priorityFonts as $fontFile => $fontFamily) {
            // Check static font files in assets/fonts directory
            $possiblePaths = [
                $assetsPath . DIRECTORY_SEPARATOR . $fontFile,
                $assetsPath . DIRECTORY_SEPARATOR . 'base' . DIRECTORY_SEPARATOR . $fontFile,
                $assetsPath . DIRECTORY_SEPARATOR . strtolower($fontFamily) . DIRECTORY_SEPARATOR . $fontFile
            ];

            foreach ($possiblePaths as $staticFontPath) {
                $staticFontPath = $this->fixPath($staticFontPath);
                if (file_exists($staticFontPath)) {
                    // Register font (DOMPDF will automatically generate processed files in fontDir)
                    if ($this->registerFont($fontFamily, $staticFontPath, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        Logger::info("Successfully registered font from assets", [
                            'font_family' => $fontFamily,
                            'source_path' => $staticFontPath,
                            'work_dir' => $fontDir
                        ]);
                        return; // Return on successful registration
                    }
                }
            }
        }

        // If internal fonts are unavailable, try system fonts
        if (!$this->usedChineseFont) {
            $this->findAndRegisterSystemFonts();
        }
    }

    /**
     * Find and register system fonts
     */
    private function findAndRegisterSystemFonts(): void
    {
        // Get font directory
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);

        // Try to copy Chinese fonts from system font directories
        $systemFontDirs = [
            'C:' . DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'local' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'Library' . DIRECTORY_SEPARATOR . 'Fonts'
        ];

        // Only look for SimHei font
        $chineseFonts = [
            'simhei.ttf' => 'simhei' // SimHei
        ];

        foreach ($systemFontDirs as $systemFontDir) {
            $systemFontDir = $this->fixPath($systemFontDir);
            if (!is_dir($systemFontDir)) {
                continue;
            }

            foreach ($chineseFonts as $fontFile => $fontFamily) {
                $systemFontPath = $this->fixPath($systemFontDir . DIRECTORY_SEPARATOR . $fontFile);

                if (file_exists($systemFontPath)) {
                    // Register system font directly, DOMPDF will generate processed files in fontDir
                    if ($this->registerFont($fontFamily, $systemFontPath, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        Logger::info("Successfully registered system font", [
                            'font_family' => $fontFamily,
                            'source_path' => $systemFontPath,
                            'work_dir' => $fontDir
                        ]);
                        return; // Return after successfully registering one font
                    }
                }
            }
        }
    }

    /**
     * Register font with Dompdf
     *
     * @param string $fontFamily Font family name
     * @param string $fontPath Full path to the font file
     * @param string $fontDir Font working directory (where generated files are saved)
     * @return bool Whether registration was successful
     */
    private function registerFont(string $fontFamily, string $fontPath, string $fontDir): bool
    {
        try {
            $fontPath = $this->fixPath($fontPath);
            $fontDir = $this->fixPath($fontDir);

            if (!file_exists($fontPath)) {
                return false;
            }

            // Use fontlib to register font
            if (class_exists('\\Dompdf\\FontMetrics')) {
                $fontMetrics = new \Dompdf\FontMetrics($this->dompdf->getCanvas(), $this->dompdfOptions);

                // Register various styles for comprehensive support
                $styles = [
                    ['family' => $fontFamily, 'style' => 'normal', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold', 'weight' => 'bold'],
                    ['family' => $fontFamily, 'style' => 'italic', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold_italic', 'weight' => 'bold']
                ];

                foreach ($styles as $style) {
                    // Register font, DOMPDF will automatically generate processed files in fontDir
                    $fontMetrics->registerFont($style, $fontPath);
                }

                // Wait for font cache files to be generated
                $this->waitForFontCacheGeneration($fontFamily, $fontDir);

                // Force load font to ensure font metric information is immediately available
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
