<?php
/**
 * wkhtmltopdf生成器演示
 * 
 * 本示例演示如何使用wkhtmltopdf生成器将Markdown转换为PDF
 * wkhtmltopdf适合需要高质量排版和复杂布局支持的场景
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

echo "=== wkhtmltopdf生成器演示 ===\n";

// 1. 创建Markdown内容
$markdown = <<<MARKDOWN
# wkhtmltopdf生成器演示

这是一个使用**wkhtmltopdf**生成器的示例文档。

## 主要特点

- 完整的**Web标准支持**(HTML5/CSS3/JS)
- 渲染质量最高，接近浏览器效果
- 支持复杂布局和样式

## 代码示例

```php
// 创建wkhtmltopdf生成器
\$generator = PDFGeneratorFactory::create('wkhtmltopdf', [
    'binary' => '/path/to/wkhtmltopdf'
]);

// 从Markdown生成PDF
\$generator->generateFromMarkdown([
    'markdown' => \$markdown,
    'outputPath' => 'output.pdf'
]);
```

## 中文示例

这段文字将演示wkhtmltopdf对中文的支持情况。中文字符能否正确显示，取决于系统中是否有合适的字体。
wkhtmltopdf默认使用系统字体，一般对中文支持较好。

## 表格测试

| 参数 | 类型 | 说明 |
|------|------|------|
| markdown | string | Markdown文本内容 |
| outputPath | string | 输出PDF文件的路径 |
| binary | string | wkhtmltopdf二进制文件路径 |

## 高级布局支持

wkhtmltopdf可以处理复杂的布局，包括：

<div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
  <div style="width: 30%; background-color: #f0f0f0; padding: 10px; border-radius: 5px;">
    <h3>第一列</h3>
    <p>这是多列布局的演示</p>
  </div>
  <div style="width: 30%; background-color: #f0f0f0; padding: 10px; border-radius: 5px;">
    <h3>第二列</h3>
    <p>wkhtmltopdf支持flexbox布局</p>
  </div>
  <div style="width: 30%; background-color: #f0f0f0; padding: 10px; border-radius: 5px;">
    <h3>第三列</h3>
    <p>可以创建复杂的布局效果</p>
  </div>
</div>

## 图像处理

wkhtmltopdf能够处理图像和各种媒体内容：

![示例图像](https://picsum.photos/400/200)

*随机生成的示例图像*

MARKDOWN;

// 2. 创建wkhtmltopdf生成器
try {
    // 设置选项参数
    $options = [
        'format' => 'A4',             // 纸张大小
        'orientation' => 'portrait',  // 纸张方向 portrait或landscape
        'margin' => 20,               // 页面边距（毫米）
        'title' => 'wkhtmltopdf演示文档', // 文档标题
    ];
    
    // 可选：设置wkhtmltopdf二进制文件路径
    // Windows示例
    // $options['binary'] = 'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe';
    // Linux/Mac示例
    // $options['binary'] = '/usr/local/bin/wkhtmltopdf';
    
    echo "正在创建wkhtmltopdf生成器...\n";
    $pdfGenerator = PDFGeneratorFactory::create('wkhtmltopdf', $options);
    
    // 检查环境是否支持wkhtmltopdf
    if (!$pdfGenerator->isSupported()) {
        echo "错误：当前环境不支持wkhtmltopdf生成器\n";
        echo "提示：您可能需要安装wkhtmltopdf并设置正确的二进制文件路径\n";
        echo "下载地址：https://wkhtmltopdf.org/downloads.html\n";
        // 演示目的，继续执行但可能会失败
        echo "\n尝试继续执行...\n\n";
    } else {
        // 输出wkhtmltopdf信息
        echo "wkhtmltopdf生成器已准备就绪\n";
        
        // 尝试输出生成器相关信息
        try {
            // 检查二进制文件路径
            if (isset($pdfGenerator->options['binary'])) {
                echo "使用的二进制文件: " . $pdfGenerator->options['binary'] . "\n";
            } else {
                echo "使用系统默认wkhtmltopdf路径\n";
            }
        } catch (Exception $e) {
            echo "无法获取wkhtmltopdf配置信息\n";
        }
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