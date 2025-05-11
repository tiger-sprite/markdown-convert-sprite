<?php
/**
 * PDFGeneratorFactory.php
 *
 * PDF 生成器工厂类
 */

namespace GAConvert\ExportPDF\module;

class PDFGeneratorFactory
{
    /**
     * 创建 PDF 生成器
     *
     * @param string $type 生成器类型 (wkhtmltopdf, dompdf 或 tcpdf)
     * @param array $options 配置选项
     * @return PDFGeneratorInterface PDF 生成器实例
     */
    public static function create(string $type = 'auto', array $options = []): PDFGeneratorInterface
    {
        // 自动选择最佳生成器
        if ($type === 'auto') {
            // 首先尝试 TCPDF（对中文支持最好）
            $tcpdf = new TCPDFGenerator($options);
            if ($tcpdf->isSupported()) {
                return $tcpdf;
            }

            // 然后尝试 Wkhtmltopdf
            $wkhtmltopdf = new WkhtmltopdfGenerator($options);
            if ($wkhtmltopdf->isSupported()) {
                return $wkhtmltopdf;
            }

            // 最后尝试 Dompdf
            $dompdf = new DompdfGenerator($options);
            if ($dompdf->isSupported()) {
                return $dompdf;
            }

            throw new \RuntimeException('No supported PDF generator found');
        }

        // 根据类型创建生成器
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

            case 'tcpdf':
                $generator = new TCPDFGenerator($options);
                if (!$generator->isSupported()) {
                    throw new \RuntimeException('TCPDF is not supported in this environment');
                }
                return $generator;

            default:
                throw new \InvalidArgumentException("Unsupported PDF generator type: {$type}");
        }
    }
}
