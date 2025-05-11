<?php
/**
 * TCPDF生成器演示
 * 
 * 本示例演示如何使用TCPDF生成器将Markdown转换为PDF
 * TCPDF是一个功能强大的PHP PDF库，适合需要精确控制PDF输出的场景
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

echo "=== TCPDF生成器演示 ===\n";

// 1. 创建Markdown内容
$markdown = <<<MARKDOWN
# TCPDF生成器演示

这是一个使用**TCPDF**生成器的示例文档。

## 主要特点

- 完全PHP编写，无需依赖外部库
- 标准符合性强，支持多种PDF特性
- 提供丰富的低级API，可精确控制PDF输出

## 代码示例

```php
// 创建TCPDF生成器
\$generator = PDFGeneratorFactory::create('tcpdf', [
    'fontDirectory' => '/path/to/fonts'
]);

// 从Markdown生成PDF
\$generator->generateFromMarkdown([
    'markdown' => \$markdown,
    'outputPath' => 'output.pdf'
]);
```

## 中文示例

这段文字将演示TCPDF对中文的支持情况。中文字符能否正确显示，取决于TCPDF使用的字体是否包含中文字符集。
TCPDF需要特定的Unicode字体来显示中文，如果中文显示为方框，请检查字体配置。

## 表格测试

| 参数 | 类型 | 说明 |
|------|------|------|
| markdown | string | Markdown文本内容 |
| outputPath | string | 输出PDF文件的路径 |
| fontDirectory | string | 自定义字体目录 |

## 图像处理

TCPDF能够处理多种格式的图像：

![示例图像](https://picsum.photos/400/200)

*随机生成的示例图像*

## 页眉和页脚

TCPDF支持自定义页眉和页脚，可以包含页码、日期和自定义文本等内容。

## PDF特性支持

TCPDF支持丰富的PDF特性，包括：

1. 加密和权限控制
2. 数字签名
3. 表单域
4. 注释和批注
5. 书签和目录

MARKDOWN;

// 2. 创建TCPDF生成器
try {
    // 设置选项参数
    $options = [
        'format' => 'A4',             // 纸张大小
        'orientation' => 'P',         // 纸张方向 P(portrait)或L(landscape)
        'margin' => [
            'top' => 20,              // 上边距（毫米）
            'right' => 15,            // 右边距（毫米）
            'bottom' => 20,           // 下边距（毫米）
            'left' => 15,             // 左边距（毫米）
        ],
        'title' => 'TCPDF演示文档',   // 文档标题
        'author' => 'GAConvert',      // 文档作者
        'fonts' => [
            'default' => 'helvetica', // 默认字体
            'chinese' => '', // 可选：中文字体路径
        ],
        'header' => [                 // 页眉配置
            'enabled' => true,
            'text' => 'TCPDF演示文档',
            'line' => true,
        ],
        'footer' => [                 // 页脚配置
            'enabled' => true,
            'page_number' => true,
        ],
    ];
    
    echo "正在创建TCPDF生成器...\n";
    $pdfGenerator = PDFGeneratorFactory::create('tcpdf', $options);
    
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

// TCPDF常见问题和解决方案
echo "\n=== TCPDF常见问题 ===\n";
echo "1. 中文字符显示为方框：设置正确的Unicode字体\n";
echo "2. 图像无法显示：检查图像路径和权限\n";
echo "3. 表格渲染异常：简化表格结构或调整表格宽度\n";
echo "4. 内存溢出：增加PHP内存限制或分批处理大文档\n";

echo "演示完成\n"; 