<?php
/**
 * demo.php
 * 
 * 演示如何使用GAConvert\ExportPDF提供的各种PDF生成器
 * 包含三个主要方法，分别演示TCPDF、DOMPDF和wkhtmltopdf生成器的使用
 * 
 * @package    GAConvert\ExportPDF
 * @author     adam
 * @email      dev@ebf.hk
 * @version    1.0.0
 */

// 引入必要的包含文件
require_once __DIR__ . '/include.php';

// 引入命名空间
use GAConvert\ExportPDF\module\PDFGeneratorFactory;
use Exception;

// 使用include.php中定义的函数
use function GAConvert\ExportPDF\markdown_file_to_pdf;
use function GAConvert\ExportPDF\check_pdf_generator_support;

/**
 * 使用TCPDF生成器创建PDF文档
 * 
 * TCPDF是一个完全用PHP编写的PDF生成器，特点是：
 * - 没有外部依赖
 * - 强大的布局控制
 * - 支持高级PDF特性（表单、数字签名等）
 * 
 * @param string $inputFile 输入的Markdown文件路径
 * @param string $outputFile 输出的PDF文件路径
 * @param array $options 额外选项
 * @return bool 成功返回true，失败返回false
 */
function demo_tcpdf($inputFile, $outputFile, $options = []) {
    echo "=== 使用TCPDF生成器 ===\n";
    
    // 合并默认选项
    $options = array_merge([
        'generator' => 'tcpdf',
        'format' => 'A4',
        'orientation' => 'P', // P=纵向，L=横向
        'title' => 'TCPDF演示文档',
        'author' => 'GAConvert',
        'margin' => [
            'top' => 20,
            'right' => 15,
            'bottom' => 20,
            'left' => 15,
        ],
        'header' => [
            'enabled' => true,
            'text' => 'TCPDF生成器演示',
            'line' => true,
        ],
        'footer' => [
            'enabled' => true,
            'page_number' => true,
        ],
    ], $options);
    
    try {
        echo "正在使用TCPDF从文件 {$inputFile} 生成PDF...\n";
        
        // 使用markdown_file_to_pdf函数处理转换
        $result = GAConvert\ExportPDF\markdown_file_to_pdf($inputFile, $outputFile, $options);
        
        if ($result) {
            echo "PDF生成成功! 保存至: {$outputFile}\n";
            echo "文件大小: " . filesize($outputFile) . " 字节\n";
            return true;
        } else {
            echo "PDF生成失败!\n";
            return false;
        }
    } catch (Exception $e) {
        echo "错误: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * 使用DOMPDF生成器创建PDF文档
 * 
 * DOMPDF是一个基于CSS的HTML到PDF转换器，特点是：
 * - 良好的CSS支持
 * - 简单易用
 * - 对于文本排版表现良好
 * 
 * @param string $inputFile 输入的Markdown文件路径
 * @param string $outputFile 输出的PDF文件路径
 * @param array $options 额外选项
 * @return bool 成功返回true，失败返回false
 */
function demo_dompdf($inputFile, $outputFile, $options = []) {
    echo "=== 使用DOMPDF生成器 ===\n";
    
    // 合并默认选项
    $options = array_merge([
        'generator' => 'dompdf',
        'format' => 'A4',
        'orientation' => 'portrait',
        'title' => 'DOMPDF演示文档',
        'margin' => 20, // 统一边距（毫米）
        'css' => '', // 可选：自定义CSS样式表
    ], $options);
    
    try {
        echo "正在使用DOMPDF从文件 {$inputFile} 生成PDF...\n";
        
        // 使用markdown_file_to_pdf函数处理转换
        $result = GAConvert\ExportPDF\markdown_file_to_pdf($inputFile, $outputFile, $options);
        
        if ($result) {
            echo "PDF生成成功! 保存至: {$outputFile}\n";
            echo "文件大小: " . filesize($outputFile) . " 字节\n";
            return true;
        } else {
            echo "PDF生成失败!\n";
            return false;
        }
    } catch (Exception $e) {
        echo "错误: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * 使用wkhtmltopdf生成器创建PDF文档
 * 
 * wkhtmltopdf是一个基于WebKit的HTML到PDF转换工具，特点是：
 * - 渲染效果最接近浏览器
 * - 完整支持HTML5、CSS3和JavaScript
 * - 适合复杂布局和高保真度需求
 * 
 * @param string $inputFile 输入的Markdown文件路径
 * @param string $outputFile 输出的PDF文件路径
 * @param array $options 额外选项
 * @return bool 成功返回true，失败返回false
 */
function demo_wkhtmltopdf($inputFile, $outputFile, $options = []) {
    echo "=== 使用wkhtmltopdf生成器 ===\n";
    
    // 合并默认选项
    $options = array_merge([
        'generator' => 'wkhtmltopdf',
        'format' => 'A4',
        'orientation' => 'portrait',
        'title' => 'wkhtmltopdf演示文档',
        'margin' => 20, // 统一边距（毫米）
        // 'binary' => '', // 可选：wkhtmltopdf可执行文件路径
    ], $options);
    
    try {
        echo "正在使用wkhtmltopdf从文件 {$inputFile} 生成PDF...\n";
        
        // 使用markdown_file_to_pdf函数处理转换
        $result = GAConvert\ExportPDF\markdown_file_to_pdf($inputFile, $outputFile, $options);
        
        if ($result) {
            echo "PDF生成成功! 保存至: {$outputFile}\n";
            echo "文件大小: " . filesize($outputFile) . " 字节\n";
            return true;
        } else {
            echo "PDF生成失败!\n";
            return false;
        }
    } catch (Exception $e) {
        echo "错误: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * 主函数：演示如何使用不同的PDF生成器
 */
function main() {
    // 默认使用当前目录下的demo.md文件
    $inputFile = dirname(__DIR__) . '/demo.md';
    
    // 检查文件是否存在
    if (!file_exists($inputFile)) {
        echo "错误: 找不到输入文件 {$inputFile}\n";
        echo "请创建一个demo.md文件或指定一个有效的Markdown文件路径\n";
        return;
    }
    
    // 确保存在输出目录
    $outputDir = dirname(__DIR__) . '/output';
    if (!is_dir($outputDir)) {
        mkdir($outputDir, 0755, true);
    }
    
    // 检查支持的生成器
    $support = GAConvert\ExportPDF\check_pdf_generator_support();
    echo "支持的PDF生成器:\n";
    foreach ($support as $generator => $isSupported) {
        echo "- {$generator}: " . ($isSupported ? "支持" : "不支持") . "\n";
    }
    echo "\n";
    
    // 使用TCPDF生成器
    if ($support['tcpdf']) {
        $outputFile = $outputDir . '/tcpdf-output.pdf';
        demo_tcpdf($inputFile, $outputFile);
        echo "\n";
    }
    
    // 使用DOMPDF生成器
    if ($support['dompdf']) {
        $outputFile = $outputDir . '/dompdf-output.pdf';
        demo_dompdf($inputFile, $outputFile);
        echo "\n";
    }
    
    // 使用wkhtmltopdf生成器
    if ($support['wkhtmltopdf']) {
        $outputFile = $outputDir . '/wkhtmltopdf-output.pdf';
        demo_wkhtmltopdf($inputFile, $outputFile);
        echo "\n";
    }
    
    echo "演示完成! 所有PDF文件已保存到 {$outputDir} 目录\n";
}

// 命令行直接运行时执行main函数
if (php_sapi_name() === 'cli' && basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    main();
} 