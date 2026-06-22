<?php
/**
 * PDFGeneratorFactory.php
 *
 * PDF Generator Factory Class - Generator creation factory for the ExportPDF module
 *
 * Feature Overview:
 * Responsible for creating and managing instances of different PDF generator types.
 * Provides a unified creation interface, supporting automatic selection of the best
 * generator or manual specification of a generator type.
 *
 * Supported Generator Types:
 * - dompdf: Pure PHP implementation based on the DOMPDF library (recommended, stable)
 * - wkhtmltopdf: High-quality rendering based on wkhtmltopdf (requires external program)
 * - auto: Automatically select the best available generator
 *
 * Design Pattern:
 * Uses the factory pattern, encapsulating generator creation logic, providing:
 * - Environment compatibility checking
 * - Automatic fallback mechanism
 * - Unified error handling
 *
 * Usage Examples:
 * ```php
 * // Automatically select the best generator
 * $generator = PDFGeneratorFactory::create('auto');
 *
 * // Specify DOMPDF
 * $generator = PDFGeneratorFactory::create('dompdf', ['format' => 'A4']);
 *
 * // Specify wkhtmltopdf
 * $generator = PDFGeneratorFactory::create('wkhtmltopdf', ['orientation' => 'landscape']);
 * ```
 *
 * @package GAConvert\ExportPDF\module
 * @author adam
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

/**
 * PDF Generator Factory Class
 *
 * Provides a unified PDF generator creation interface, supporting creation and
 * management of multiple generator types. Includes environment checking and
 * automatic selection capabilities.
 */
class PDFGeneratorFactory
{
    /**
     * Create a PDF generator - Factory core method
     *
     * Creates the corresponding PDF generator instance based on the specified type.
     * Supports automatic selection of the best generator or manual specification
     * of a specific generator type.
     *
     * Auto-selection strategy (when type='auto'):
     * 1. Prefer DOMPDF (pure PHP implementation, stable, no external dependencies)
     * 2. Fall back to wkhtmltopdf (high-quality rendering, requires external program)
     * 3. Throw an exception if neither is available
     *
     * @param string $type Generator type, supports the following values:
     *   - 'auto': Automatically select the best available generator (recommended)
     *   - 'dompdf': Force using the DOMPDF generator
     *   - 'wkhtmltopdf': Force using the wkhtmltopdf generator
     *
     * @param array $options Generator configuration options, supports the following parameters:
     *   - format: Page format (default: 'A4')
     *   - orientation: Page orientation (default: 'portrait')
     *   - margin: Page margin array [top, right, bottom, left]
     *   - font_dir: Font directory path
     *   - Other generator-specific options
     *
     * @return PDFGeneratorInterface The created PDF generator instance
     *
     * @throws \RuntimeException When the specified generator is not supported or no generator is available
     * @throws \InvalidArgumentException When an invalid generator type is provided
     *
     * @example
     * ```php
     * // Auto-select (recommended)
     * $generator = PDFGeneratorFactory::create('auto');
     *
     * // Specify DOMPDF with options
     * $generator = PDFGeneratorFactory::create('dompdf', [
     *     'format' => 'A4',
     *     'orientation' => 'portrait',
     *     'margin' => [10, 10, 10, 10]
     * ]);
     *
     * // Specify wkhtmltopdf
     * $generator = PDFGeneratorFactory::create('wkhtmltopdf', [
     *     'format' => 'A3',
     *     'orientation' => 'landscape'
     * ]);
     * ```
     */
    public static function create(string $type = 'auto', array $options = []): PDFGeneratorInterface
    {
        // Auto-select the best generator
        if ($type === 'auto') {
            // First try Dompdf (recommended, stable)
            $dompdf = new DompdfGenerator($options);
            if ($dompdf->isSupported()) {
                return $dompdf;
            }

            // Then try Wkhtmltopdf
            $wkhtmltopdf = new WkhtmltopdfGenerator($options);
            if ($wkhtmltopdf->isSupported()) {
                return $wkhtmltopdf;
            }

            throw new \RuntimeException('No supported PDF generator found');
        }

        // Create generator by type
        switch (strtolower($type)) {
            case 'wkhtmltopdf':
                $generator = new WkhtmltopdfGenerator($options);
                if (!$generator->isSupported()) {
                    throw new \RuntimeException('Wkhtmltopdf is not supported in this environment');
                }
                return $generator;

            case 'dompdf':
                $generator = new DompdfGenerator($options);
                if (!$generator->isSupported()) {
                    throw new \RuntimeException('Dompdf is not supported in this environment');
                }
                return $generator;

            default:
                throw new \InvalidArgumentException("Unsupported PDF generator type: {$type}. Supported types: 'dompdf', 'wkhtmltopdf'");
        }
    }
}
