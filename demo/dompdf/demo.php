<?php
/**
 * DomPDF生成器演示
 * 
 * 本示例演示如何使用DomPDF生成器将Markdown转换为PDF
 * DomPDF适合需要较好的CSS支持且无法安装外部程序的环境
 * 
 * @package    GAConvert\ExportPDF
 * @author     adam
 * @email      dev@ebf.hk
 * @version    1.0.0
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入自动加载器
require_once dirname(dirname(dirname(__FILE__))) . '/composer/ga/autoload.php';

// 引入所需类
use GAConvert\ExportPDF\module\PDFGeneratorFactory;

echo "=== DomPDF生成器演示 ===\n";

// 1. 创建Markdown内容
$markdown = <<<MARKDOWN
# DomPDF生成器演示

这是一个使用**DomPDF**生成器的示例文档。

## 主要特点

- 较好的**CSS支持**
- 纯PHP实现，无需外部依赖
- 适合简单排版需求

## 代码示例

```php
// 创建DomPDF生成器
\$generator = PDFGeneratorFactory::create('dompdf');

// 从Markdown生成PDF
\$generator->generateFromMarkdown([
    'markdown' => \$markdown,
    'outputPath' => 'output.pdf'
]);
```

## 中文示例

这段文字将演示DomPDF对中文的支持情况。中文字符能否正确显示，取决于系统中是否有合适的字体。
DomPDF默认会尝试使用系统中的中文字体，也可以通过fontFolder选项指定自定义字体目录。

## 表格测试

| 参数 | 类型 | 说明 |
|------|------|------|
| markdown | string | Markdown文本内容 |
| outputPath | string | 输出PDF文件的路径 |
| title | string | PDF文档的标题 |
| fontFolder | string | 自定义字体目录 |

## CSS样式支持

DomPDF对CSS的支持较好，可以处理基本的样式，如：

<div style="border: 1px solid #ccc; padding: 10px; background-color: #f8f8f8;">
这是一个带有样式的区块，DomPDF应当能够正确渲染其边框和背景色。
</div>

MARKDOWN;

// 2. 创建DomPDF生成器
try {
    // 设置选项参数
    $options = [
        'format' => 'A4',            // 纸张大小
        'orientation' => 'portrait', // 纸张方向 portrait或landscape
        'margin' => 20,              // 页面边距（毫米）
        'title' => 'DomPDF演示文档',  // 文档标题
    ];
    
    // 可选：设置自定义字体目录
    // $options['fontFolder'] = dirname(dirname(dirname(__FILE__))) . '/assets/fonts';
    
    echo "正在创建DomPDF生成器...\n";
    $pdfGenerator = PDFGeneratorFactory::create('dompdf', $options);
    
    // 检查环境是否支持DomPDF
    if (!$pdfGenerator->isSupported()) {
        die("错误：当前环境不支持DomPDF生成器\n");
    }
    
    // 尝试获取版本信息（可能不可用）
    try {
        $version = $pdfGenerator->getVersion();
        echo "DomPDF版本: " . $version . "\n";
    } catch (Exception $e) {
        echo "无法获取DomPDF版本信息\n";
    }
    
    // 3. 生成PDF
    $outputPath = __DIR__ . '/output.pdf';
    echo "正在生成PDF...\n";
    
    $result = $pdfGenerator->generateFromMarkdown([
        'markdown' => $markdown,
        'outputPath' => $outputPath
    ]);
    
    // 4. 检查结果
    if ($result) {
        echo "PDF生成成功，保存至: " . $outputPath . "\n";
        echo "文件大小: " . filesize($outputPath) . " 字节\n";
    } else {
        echo "PDF生成失败!\n";
    }
} catch (Exception $e) {
    echo "发生错误: " . $e->getMessage() . "\n";
}

// 生成HTML副本（便于调试）
$htmlPath = __DIR__ . '/output.html';
$parser = new \GAConvert\ExportPDF\module\MarkdownParser();
$result = $parser->parse($markdown);
file_put_contents($htmlPath, $result['html']);
echo "HTML副本已保存至: " . $htmlPath . "\n";

echo "演示完成\n"; 