<?php
/**
 * PDFGeneratorInterface.php
 *
 * PDF Generator Interface Definition - Core interface of the ExportPDF module
 *
 * Feature Overview:
 * Defines the standard interface that all PDF generators must implement,
 * ensuring that different PDF generators (e.g., DompdfGenerator, WkhtmltopdfGenerator)
 * provide a unified invocation pattern.
 *
 * Interface Design Principles:
 * - Unified method signatures and return value formats
 * - Support for both HTML and Markdown input formats
 * - Provides environment compatibility check mechanism
 * - Flexible output modes (file saving or content returning)
 *
 * Implementing Classes:
 * - DompdfGenerator: Pure PHP implementation based on the DOMPDF library
 * - WkhtmltopdfGenerator: High-quality rendering based on wkhtmltopdf
 *
 * @package GAConvert\ExportPDF\module
 * @author adam
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

/**
 * PDF Generator Interface
 *
 * Defines the standard methods that all PDF generators must implement.
 * Ensures compatibility and interchangeability between different generators.
 */
interface PDFGeneratorInterface
{
    /**
     * Generate PDF from HTML - Core conversion method
     *
     * Converts HTML content to a PDF document. This is the core functionality
     * of all PDF generators.
     *
     * @param array $data Conversion parameters, containing the following fields:
     *   - html (string, required): HTML content to convert
     *   - title (string, optional): PDF document title
     *   - outputPath (string, optional): Output file path; if not provided, returns PDF content
     *
     * @return bool|string Conversion result:
     *   - When outputPath is provided: returns true on success, false on failure
     *   - When outputPath is not provided: returns PDF binary content on success, false on failure
     */
    public function generatePDF(array $data);

    /**
     * Generate PDF from Markdown - Convenience conversion method
     *
     * Converts Markdown content to a PDF document. Internally converts Markdown
     * to HTML first, then calls the generatePDF method to complete the final conversion.
     *
     * @param array $data Conversion parameters, containing the following fields:
     *   - markdown (string, required): Markdown content to convert
     *   - title (string, optional): PDF document title
     *   - outputPath (string, optional): Output file path; if not provided, returns PDF content
     *
     * @return bool|string Conversion result:
     *   - When outputPath is provided: returns true on success, false on failure
     *   - When outputPath is not provided: returns PDF binary content on success, false on failure
     */
    public function generateFromMarkdown(array $data);

    /**
     * Check if the environment supports this generator - Compatibility check method
     *
     * Checks whether the current environment meets the requirements for running
     * this PDF generator. For example, checks whether the necessary PHP extensions,
     * external programs, and library files are available.
     *
     * @return bool Environment support status:
     *   - true: Environment is supported, the generator can be used normally
     *   - false: Environment is not supported, missing required dependencies or configuration
     */
    public function isSupported(): bool;
}
