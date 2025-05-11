<?php
/**
 * PDFGeneratorInterface.php
 * 
 * PDF 生成器接口
 */

namespace GAConvert\ExportPDF\module;

interface PDFGeneratorInterface
{
    /**
     * 从 HTML 生成 PDF
     * 
     * @param array $data 包含 html, title, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
     */
    public function generatePDF(array $data);
    
    /**
     * 从 Markdown 生成 PDF
     * 
     * @param array $data 包含 markdown, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
     */
    public function generateFromMarkdown(array $data);
    
    /**
     * 检查环境是否支持该生成器
     * 
     * @return bool 环境是否支持
     */
    public function isSupported(): bool;
}
