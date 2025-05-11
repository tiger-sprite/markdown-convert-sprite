<?php
/**
 * TCPDFGenerator.php
 *
 * 使用 TCPDF 将 HTML 转换为 PDF（支持中文）
 */

namespace GAConvert\ExportPDF\module;

class TCPDFGenerator extends AbstractPDFGenerator
{
    /**
     * @var \TCPDF TCPDF 实例
     */
    private $pdf;
    
    /**
     * @var string 自定义字体目录
     */
    private $fontFolder;
    
    /**
     * @var string 实际使用的字体名称
     */
    private $fontName;

    /**
     * 构造函数
     *
     * @param array $options 配置选项
     */
    public function __construct(array $options = [])
    {
        // 设置 TCPDF 专用模板
        $basePath = dirname(dirname(dirname(__DIR__)));
        $options['templatePath'] = $options['templatePath'] ?? $basePath . '/assets/templates/tcpdf.html';
        
        // 设置自定义字体目录
        $this->fontFolder = !empty($options['fontFolder']) ? $options['fontFolder'] : null;
        
        parent::__construct($options);
    }
    
    /**
     * 获取字体文件
     * 
     * @return array 字体信息 [路径, 名称]
     */
    private function getFontInfo(): array
    {
        $basePath = dirname(dirname(dirname(__DIR__)));
        
        // 1. 检查自定义字体目录
        if ($this->fontFolder) {
            $fontPath = $this->fontFolder;
            // 检查是否是相对路径
            if (strpos($fontPath, '/') !== 0 && strpos($fontPath, ':') === false) {
                $fontPath = $basePath . '/' . ltrim($fontPath, '/');
            }
            
            $fontFiles = glob($fontPath . '/*.[ot]tf');
            if (!empty($fontFiles)) {
                return [reset($fontFiles), 'CustomFont'];
            }
        }
        
        // 2. 检查 PingFang 字体
        $pingFangFile = $basePath . '/assets/fonts/pingfang/PingFang Regular.ttf';
        if (file_exists($pingFangFile)) {
            return [$pingFangFile, 'PingFang'];
        }
        
        // 3. 回退到 TCPDF 内置字体
        return [null, 'cid0cs'];
    }

    /**
     * 处理 HTML 内容，优化代码块中的中文显示
     *
     * @param string $html HTML 内容
     * @return string 处理后的 HTML
     */
    protected function processHtml(string $html): string
    {
        // 获取字体信息
        list(, $fontName) = $this->getFontInfo();
        $this->fontName = $fontName;
        
        // 处理代码块中的中文字符
        $html = $this->processChinese($html);
        
        return $html;
    }
    
    /**
     * 处理中文文本，应用字体样式
     * 
     * @param string $html HTML内容
     * @return string 处理后的HTML
     */
    private function processChinese(string $html): string
    {
        $fontName = $this->fontName;
        
        // 1. 提取所有代码块
        preg_match_all('/<pre><code(?:\s+class="language-([^"]+)")?>(.*?)<\/code><\/pre>/s', $html, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $fullMatch = $match[0];
            $language = $match[1] ?? '';
            $codeContent = $match[2];

            // 解码 HTML 实体
            $codeContent = html_entity_decode($codeContent);
            
            // 检测是否是目录结构代码块
            $isDirectoryStructure = $this->isDirectoryStructure($codeContent);
            
            // 根据类型选择不同的样式类
            if ($isDirectoryStructure) {
                // 目录结构使用专用样式
                $newCodeBlock = '<div class="directory-structure" style="font-family: courier; font-size: 9pt; background-color: #f6f8fa; padding: 10px; border-radius: 3px; margin: 10px 0; white-space: pre; overflow-wrap: normal; overflow-x: auto;">';
            } else {
                // 普通代码块
                $newCodeBlock = '<div style="font-family: courier; font-size: 9pt; background-color: #f6f8fa; padding: 10px; border-radius: 3px; margin: 10px 0; white-space: pre; overflow-wrap: normal; overflow-x: auto;">';
            }

            // 处理中文字符，但保留原始格式
            $lines = explode("\n", $codeContent);
            $processedLines = [];

            foreach ($lines as $line) {
                // 对每行文本进行处理，确保空格被保留
                $processedLine = preg_replace_callback('/[\x{4e00}-\x{9fa5}]+/u', function($m) use ($fontName) {
                    return '<span style="font-family: ' . $fontName . ';">' . $m[0] . '</span>';
                }, $line);
                
                $processedLines[] = $processedLine;
            }

            $newCodeBlock .= implode("\n", $processedLines) . '</div>';

            // 替换原始代码块
            $html = str_replace($fullMatch, $newCodeBlock, $html);
        }

        // 2. 处理行内代码
        $html = preg_replace_callback('/<code>(.*?)<\/code>/s', function($match) use ($fontName) {
            $codeContent = $match[1];

            // 如果包含中文，使用中文字体
            if (preg_match('/[\x{4e00}-\x{9fa5}]/u', $codeContent)) {
                $codeContent = preg_replace('/[\x{4e00}-\x{9fa5}]+/u', '<span style="font-family: ' . $fontName . ';">$0</span>', $codeContent);
            }

            return '<code>' . $codeContent . '</code>';
        }, $html);

        return $html;
    }
    
    /**
     * 检测代码块是否为目录结构
     * 
     * @param string $content 代码块内容
     * @return bool 是否是目录结构
     */
    private function isDirectoryStructure(string $content): bool
    {
        // 目录结构的典型模式
        $patterns = [
            '/^\|[-─]/', // |-- 或 |─ 开头
            '/^[├└][-─]/', // ├─ 或 └─ 开头
            '/^(\s*)[│┃]/', // │ 或 ┃ 字符
            '/^(\s*)[+\-|]--/', // +-- 或 --- 或 |-- 开头
            '/tree\s+/', // tree命令输出
        ];
        
        $lines = explode("\n", $content);
        $structureLineCount = 0;
        
        foreach ($lines as $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $structureLineCount++;
                    break; // 找到一个匹配就跳到下一行
                }
            }
        }
        
        // 如果超过50%的行匹配目录结构模式，则认为是目录结构
        return ($structureLineCount > 0) && ($structureLineCount / count($lines) > 0.3);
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
            // 获取字体信息
            list($fontPath, $fontName) = $this->getFontInfo();
            $this->fontName = $fontName;
            
            // 处理 HTML 内容
            $processedHtml = $this->processHtml($data['html']);

            // 准备 HTML
            $html = $this->prepareHtml(
                $processedHtml,
                $data['title'] ?? $this->options['title']
            );

            // 替换字体路径
            if ($fontPath) {
                $html = str_replace('{{font_path}}', $fontPath, $html);
            } else {
                $html = str_replace('{{font_path}}', '', $html);
            }

            // 创建 TCPDF 实例
            $this->pdf = new \TCPDF(
                $this->options['orientation'] === 'landscape' ? 'L' : 'P',
                'mm',
                $this->options['format'],
                true,
                'UTF-8',
                false
            );

            // 设置文档信息
            $this->pdf->SetCreator('Markdown to PDF');
            $this->pdf->SetAuthor('GA Convert');
            $this->pdf->SetTitle($data['title'] ?? $this->options['title']);
            $this->pdf->SetSubject('Markdown to PDF');

            // 设置页眉和页脚
            $this->pdf->setPrintHeader(false);
            $this->pdf->setPrintFooter(false);

            // 设置默认等宽字体
            $this->pdf->SetDefaultMonospacedFont('courier');

            // 设置边距
            $margin = $this->options['margin'] ?? 20;
            $this->pdf->SetMargins($margin, $margin, $margin);

            // 设置自动分页
            $this->pdf->SetAutoPageBreak(true, $margin);

            // 设置图像比例因子
            $this->pdf->setImageScale(1.25);

            // 设置字体子集模式
            $this->pdf->setFontSubsetting(true);

            // 添加页面
            $this->pdf->AddPage();

            // 设置字体
            if ($fontPath) {
                // 根据文件扩展名决定注册方法
                $ext = strtolower(pathinfo($fontPath, PATHINFO_EXTENSION));
                if ($ext === 'ttf') {
                    // 注册 TrueType 字体
                    $fontname = \TCPDF_FONTS::addTTFfont($fontPath, 'TrueTypeUnicode', '', 96);
                } elseif ($ext === 'otf') {
                    // 注册 OpenType 字体
                    $fontname = \TCPDF_FONTS::addTTFfont($fontPath, 'OpenTypeUnicode', '', 96);
                }

                if (isset($fontname) && $fontname) {
                    $this->pdf->SetFont($fontname, '', 10, '', false);
                } else {
                    // 如果注册失败，回退到默认中文字体
                    $this->pdf->SetFont('cid0cs', '', 10, '', false);
                }
            } else {
                // 如果找不到字体文件，使用默认中文字体
                $this->pdf->SetFont('cid0cs', '', 10, '', false);
            }

            // 输出 HTML
            $this->pdf->writeHTML($html, true, false, true, false, '');

            // 输出 PDF
            if (isset($data['outputPath'])) {
                // 保存到文件 - 确保使用绝对路径
                $outputPath = realpath(dirname($data['outputPath'])) . '/' . basename($data['outputPath']);
                $this->pdf->Output($outputPath, 'F');
                return true;
            } else {
                // 返回 PDF 内容
                return $this->pdf->Output('', 'S');
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 检查环境是否支持 TCPDF
     *
     * @return bool 环境是否支持
     */
    public function isSupported(): bool
    {
        return class_exists('\\TCPDF');
    }
}
