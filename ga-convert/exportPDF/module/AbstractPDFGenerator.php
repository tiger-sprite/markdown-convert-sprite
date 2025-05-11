<?php
/**
 * AbstractPDFGenerator.php
 * 
 * PDF 生成器抽象类
 */

namespace GAConvert\ExportPDF\module;

abstract class AbstractPDFGenerator implements PDFGeneratorInterface
{
    /**
     * @var array 配置选项
     */
    protected $options;
    
    /**
     * @var string 模板路径
     */
    protected $templatePath;
    
    /**
     * @var string CSS 路径
     */
    protected $cssPath;
    
    /**
     * @var MarkdownParser Markdown 解析器
     */
    protected $markdownParser;
    
    /**
     * @var string 最终输出路径
     */
    protected $finalOutputPath;
    
    /**
     * @var string 路径验证消息
     */
    protected $pathValidationMessage;
    
    /**
     * 构造函数
     * 
     * @param array $options 配置选项
     */
    public function __construct(array $options = [])
    {
        $this->options = array_merge([
            'format' => 'A4',
            'orientation' => 'portrait',
            'margin' => 20,
            'title' => 'Markdown Document',
            'overwrite_existing' => false // 是否覆盖已存在的文件
        ], $options);
        
        $basePath = dirname(dirname(dirname(__DIR__)));
        $this->templatePath = $options['templatePath'] ?? $basePath . '/assets/templates/default.html';
        $this->cssPath = $options['cssPath'] ?? $basePath . '/assets/css/github.css';
        
        $this->markdownParser = new MarkdownParser();
    }
    
    /**
     * 从 Markdown 生成 PDF
     * 
     * @param array $data 包含 markdown, title, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
     */
    public function generateFromMarkdown(array $data)
    {
        if (!isset($data['markdown'])) {
            return false;
        }
        
        // 验证输出路径
        if (isset($data['outputPath'])) {
            $validationResult = $this->validateOutputPath($data['outputPath']);
            if (!$validationResult['success']) {
                return false;
            }
            // 更新为验证后的输出路径（可能已被重命名）
            $data['outputPath'] = $validationResult['path'];
            $this->finalOutputPath = $validationResult['path'];
            $this->pathValidationMessage = $validationResult['message'];
        }
        
        // 解析 Markdown 为 HTML
        $result = $this->markdownParser->parse($data['markdown']);
        
        // 生成 PDF
        return $this->generatePDF([
            'html' => $result['html'],
            'title' => $result['title'],
            'outputPath' => $data['outputPath'] ?? null
        ]);
    }
    
    /**
     * 验证输出路径
     * 
     * @param string $outputPath 输出文件路径
     * @return array 验证结果 ['success' => bool, 'message' => string, 'path' => string]
     */
    protected function validateOutputPath(string $outputPath): array
    {
        // 检查是否需要覆盖已存在的文件
        if ($this->options['overwrite_existing'] && file_exists($outputPath)) {
            return [
                'success' => true,
                'message' => "将覆盖已存在的文件",
                'path' => $outputPath
            ];
        }
        
        // 使用FileUtils验证输出路径
        return FileUtils::validateOutputPath($outputPath);
    }
    
    /**
     * 获取最终输出路径
     * 
     * @return string|null 最终输出路径
     */
    public function getFinalOutputPath(): ?string
    {
        return $this->finalOutputPath ?? null;
    }
    
    /**
     * 获取路径验证消息
     * 
     * @return string|null 路径验证消息
     */
    public function getPathValidationMessage(): ?string
    {
        return $this->pathValidationMessage ?? null;
    }
    
    /**
     * 准备 HTML 内容
     * 
     * @param string $html HTML 内容
     * @param string $title 文档标题
     * @return string 完整的 HTML 文档
     */
    protected function prepareHtml(string $html, string $title): string
    {
        // 读取模板
        if (!file_exists($this->templatePath)) {
            throw new \RuntimeException("Template file not found: {$this->templatePath}");
        }
        $template = file_get_contents($this->templatePath);
        
        // 读取 CSS
        if (!file_exists($this->cssPath)) {
            throw new \RuntimeException("CSS file not found: {$this->cssPath}");
        }
        $css = file_get_contents($this->cssPath);
        
        // 替换模板中的占位符
        return str_replace(
            ['{{title}}', '{{content}}', '{{styles}}'],
            [$title, $html, $css],
            $template
        );
    }
}
