<?php
/**
 * WkhtmltopdfGenerator.php
 *
 * 使用 wkhtmltopdf 将 HTML 转换为 PDF
 */

namespace GAConvert\ExportPDF\module;

// 加载系统配置
require_once dirname(dirname(dirname(__DIR__))) . '/system/system.php';

// 加载 Logger 类
require_once __DIR__ . '/../utils/Logger.php';

use Knp\Snappy\Pdf;
use GAConvert\ExportPDF\utils\Logger;

class WkhtmltopdfGenerator extends AbstractPDFGenerator
{
    /**
     * @var Pdf wkhtmltopdf 实例
     */
    private $pdf;

    /**
     * @var string wkhtmltopdf 二进制文件路径
     */
    private $binary;

    /**
     * 构造函数
     *
     * @param array $options 配置选项
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $this->binary = $options['binary'] ?? $this->findBinary();

        if ($this->isSupported()) {
            $this->pdf = new Pdf($this->binary);
            $this->configurePdf();
        }
    }

    /**
     * 从 HTML 生成 PDF
     *
     * @param array $data 包含 html, title, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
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
            // 准备 HTML
            $html = $this->prepareHtml(
                $data['html'],
                $data['title'] ?? $this->options['title']
            );

            // 生成 PDF
            if (isset($data['outputPath'])) {
                // 保存到文件
                $this->pdf->generateFromHtml($html, $data['outputPath']);
                return true;
            } else {
                // 返回 PDF 内容
                return $this->pdf->getOutputFromHtml($html);
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 检查环境是否支持 wkhtmltopdf
     *
     * @return bool 环境是否支持
     */
    public function isSupported(): bool
    {
        // Windows环境下只检查文件是否存在，不检查是否可执行
        if (DIRECTORY_SEPARATOR === '\\') {
            return !empty($this->binary) && file_exists($this->binary);
        }

        // Linux/Mac环境下检查文件是否存在且可执行
        return !empty($this->binary) && file_exists($this->binary) && is_executable($this->binary);
    }

    /**
     * 查找 wkhtmltopdf 二进制文件
     *
     * @return string|null 二进制文件路径或 null
     */
    private function findBinary(): ?string
    {
        // 常见的 wkhtmltopdf 路径
        $paths = [
            '/usr/local/bin/wkhtmltopdf',
            '/usr/bin/wkhtmltopdf',
            'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\Program Files (x86)\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'wkhtmltopdf',
            'wkhtmltopdf.exe'
        ];

        // 检查环境变量
        $pathEnv = getenv('PATH');
        if ($pathEnv) {
            $pathDirs = explode(PATH_SEPARATOR, $pathEnv);
            foreach ($pathDirs as $dir) {
                $dir = rtrim($dir, DIRECTORY_SEPARATOR);
                $paths[] = $dir . DIRECTORY_SEPARATOR . 'wkhtmltopdf';
                $paths[] = $dir . DIRECTORY_SEPARATOR . 'wkhtmltopdf.exe';
            }
        }

        // Windows特殊路径
        if (DIRECTORY_SEPARATOR === '\\') {
            // 检查Program Files下的所有子目录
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

        // 检查每个路径
        foreach ($paths as $path) {
            if (file_exists($path)) {
                // Windows上不检查是否可执行，因为Windows权限系统不同
                if (DIRECTORY_SEPARATOR === '\\' || is_executable($path)) {
                    return $path;
                }
            }
        }

        // Windows下尝试使用where命令查找
        if (DIRECTORY_SEPARATOR === '\\' && function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
            $output = [];
            $returnVar = 0;
            exec('where wkhtmltopdf 2>NUL', $output, $returnVar);
            if ($returnVar === 0 && !empty($output[0])) {
                return $output[0];
            }
        }
        // 尝试使用 which 命令查找（仅限 Unix/Linux）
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
     * 配置 PDF 生成器
     */
    private function configurePdf(): void
    {
        // 设置基本选项
        $this->pdf->setOption('encoding', 'UTF-8');
        $this->pdf->setOption('page-size', $this->options['format']);
        $this->pdf->setOption('orientation', $this->options['orientation']);

        // 设置边距
        $margin = $this->options['margin'];
        $this->pdf->setOption('margin-top', "{$margin}mm");
        $this->pdf->setOption('margin-right', "{$margin}mm");
        $this->pdf->setOption('margin-bottom', "{$margin}mm");
        $this->pdf->setOption('margin-left', "{$margin}mm");

        // 设置其他选项
        $this->pdf->setOption('print-media-type', true);
        $this->pdf->setOption('enable-local-file-access', true);
        $this->pdf->setOption('disable-smart-shrinking', true);

        // 设置自定义选项
        if (isset($this->options['pdf_options']) && is_array($this->options['pdf_options'])) {
            foreach ($this->options['pdf_options'] as $key => $value) {
                $this->pdf->setOption($key, $value);
            }
        }
    }
}
