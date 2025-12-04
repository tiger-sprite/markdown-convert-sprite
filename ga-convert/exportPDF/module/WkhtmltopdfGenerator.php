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
            // 记录 wkhtmltopdf 初始化信息
            Logger::info("Initializing wkhtmltopdf generator", [
                'binary_path' => $this->binary,
                'environment' => DIRECTORY_SEPARATOR === '\\' ? 'Windows' : 'Linux',
                'display' => getenv('DISPLAY') ?: 'not set'
            ]);

            // 在 Linux 环境下，如果需要使用 xvfb-run，则修改二进制路径
            $effectiveBinary = $this->getEffectiveBinary();
            $this->pdf = new Pdf($effectiveBinary);
            $this->configurePdf();
        } else {
            // 记录不支持的原因
            Logger::fatal("wkhtmltopdf not supported", [
                'binary_path' => $this->binary ?: 'not found',
                'binary_exists' => $this->binary ? file_exists($this->binary) : false,
                'binary_executable' => $this->binary && file_exists($this->binary) ? is_executable($this->binary) : false,
                'environment' => DIRECTORY_SEPARATOR === '\\' ? 'Windows' : 'Linux'
            ]);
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
            // 记录 wkhtmltopdf 的具体异常信息，方便排查二进制路径 / HTML 内容等问题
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
     * 获取有效的二进制文件路径
     * 在 Linux 环境下，如果检测到需要 X11 但没有显示服务器，则使用 xvfb-run
     *
     * @return string 有效的二进制文件路径
     */
    private function getEffectiveBinary(): string
    {
        // Windows 环境直接返回原始路径
        if (DIRECTORY_SEPARATOR === '\\') {
            return $this->binary;
        }

        // Linux 环境检查是否需要 xvfb-run
        if ($this->needsXvfb()) {
            // 检查 xvfb-run 是否可用
            $xvfbPath = $this->findXvfb();
            if ($xvfbPath) {
                // 使用 xvfb-run 包装 wkhtmltopdf
                Logger::info("Using xvfb-run for headless environment: {$xvfbPath}");
                return "{$xvfbPath} -a -s \"-screen 0 1024x768x24\" {$this->binary}";
            } else {
                // 找不到 xvfb-run，记录警告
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
     * 检查是否需要使用 xvfb-run
     *
     * @return bool
     */
    private function needsXvfb(): bool
    {
        // 如果明确设置不使用 xvfb，则跳过
        if (isset($this->options['disable_xvfb']) && $this->options['disable_xvfb']) {
            return false;
        }

        // 检查是否有 DISPLAY 环境变量
        if (!empty(getenv('DISPLAY'))) {
            return false;
        }

        // 在无头环境下，通常需要 xvfb
        return true;
    }

    /**
     * 查找 xvfb-run 二进制文件
     *
     * @return string|null xvfb-run 路径，如果未找到则返回 null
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

        // 尝试使用 which 命令查找
        $which = trim(shell_exec('which xvfb-run 2>/dev/null') ?? '');
        if (!empty($which) && file_exists($which) && is_executable($which)) {
            return $which;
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

        // 图片质量设置（减小PDF体积）
        // image-quality: 0-100，默认94，降低可减小文件大小
        $this->pdf->setOption('image-quality', $this->options['image_quality'] ?? 85);
        // image-dpi: 图片DPI，默认600，降低可减小文件大小
        $this->pdf->setOption('image-dpi', $this->options['image_dpi'] ?? 300);

        // 设置自定义选项
        if (isset($this->options['pdf_options']) && is_array($this->options['pdf_options'])) {
            foreach ($this->options['pdf_options'] as $key => $value) {
                $this->pdf->setOption($key, $value);
            }
        }
    }
}
