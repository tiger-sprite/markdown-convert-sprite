# ExportPDF 模块使用手册

## 目录

1. [介绍](#介绍)
2. [安装](#安装)
3. [快速入门](#快速入门)
4. [PDF生成器](#pdf生成器)
   - [TCPDF](#tcpdf)
   - [DOMPDF](#dompdf)
   - [wkhtmltopdf](#wkhtmltopdf)
5. [API参考](#api参考)
6. [命令行使用](#命令行使用)
7. [字体配置](#字体配置)
8. [常见问题](#常见问题)
9. [故障排除](#故障排除)
10. [开发者信息](#开发者信息)

## 介绍

ExportPDF是一个强大的PHP模块，用于将Markdown文档转换为PDF格式。该模块支持多种PDF生成引擎，包括TCPDF、DOMPDF和wkhtmltopdf，使您可以根据不同的需求选择最适合的生成器。

**主要特点：**

- 支持三种PDF生成引擎
- 支持从Markdown文件或字符串生成PDF
- 完整的中文支持
- 丰富的配置选项（页面大小、方向、边距等）
- 提供简单易用的API和命令行接口
- 支持批量转换文件

## 安装

### 依赖项

- PHP 7.2或更高版本
- Composer

### 安装步骤

1. **使用Composer安装**

```bash
composer require gaconvert/exportpdf
```

2. **手动安装**

克隆或下载代码库，然后运行Composer:

```bash
git clone https://github.com/your-organization/exportpdf.git
cd exportpdf
composer install
```

3. **设置目录权限**

确保以下目录具有正确的写入权限：

```bash
chmod -R 755 assets/fonts/cache
```

> 重要：`fonts/cache` 目录必须对Web服务器用户具有写入权限，否则PDF生成过程可能会失败或性能下降。

4. **验证安装**

创建一个测试文件并运行：

```php
<?php
require_once 'vendor/autoload.php';

use GAConvert\ExportPDF\module\PDFGeneratorFactory;

// 检查支持的PDF生成器
$support = \GAConvert\ExportPDF\check_pdf_generator_support();
print_r($support);
```

## 快速入门

### 基本使用

```php
<?php
require_once 'vendor/autoload.php';

// 使用快捷函数转换Markdown为PDF
\GAConvert\ExportPDF\markdown_to_pdf('# Hello World', 'output.pdf');

// 或者从文件转换
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf');
```

### 指定生成器

```php
<?php
require_once 'vendor/autoload.php';

// 使用TCPDF生成器
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', [
    'generator' => 'tcpdf'
]);

// 使用DOMPDF生成器
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', [
    'generator' => 'dompdf'
]);

// 使用wkhtmltopdf生成器
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', [
    'generator' => 'wkhtmltopdf'
]);
```

## PDF生成器

ExportPDF支持三种不同的PDF生成引擎，每种都有其独特的优势和适用场景。

### TCPDF

TCPDF是一个纯PHP实现的PDF生成库，不需要外部依赖。

**特点：**

- 完全用PHP编写，无需外部依赖
- 支持Unicode和复杂的文本布局
- 支持高级PDF特性（表单、数字签名等）
- 内存占用较高，适合中小型文档

**使用示例：**

```php
$options = [
    'generator' => 'tcpdf',
    'format' => 'A4',
    'orientation' => 'P',  // P=纵向，L=横向
    'margin' => [
        'top' => 20,
        'right' => 15,
        'bottom' => 20,
        'left' => 15,
    ],
    'title' => '文档标题',
    'author' => '作者名',
    'header' => [
        'enabled' => true,
        'text' => '页眉文本',
        'line' => true,
    ],
    'footer' => [
        'enabled' => true,
        'page_number' => true,
    ],
    // 字体配置
    'fonts' => [
        'default' => 'helvetica', 
        'chinese' => 'simhei',  // 使用内置的黑体字体
    ],
];

\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', $options);
```

### DOMPDF

DOMPDF是一个基于CSS的HTML到PDF转换器，擅长处理CSS样式。

**特点：**

- 良好的CSS支持
- 简单易用
- 对于文本排版表现良好
- 处理复杂布局时性能可能受限

**使用示例：**

```php
$options = [
    'generator' => 'dompdf',
    'format' => 'A4',
    'orientation' => 'portrait',  // portrait或landscape
    'margin' => 20,  // 统一边距（毫米）
    'title' => '文档标题',
    'css' => 'body { font-family: SimSun; }',  // 自定义CSS
];

\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', $options);
```

### wkhtmltopdf

wkhtmltopdf是一个基于WebKit的HTML到PDF转换工具，提供最接近浏览器的渲染效果。

**特点：**

- 渲染效果最接近浏览器
- 完整支持HTML5、CSS3和JavaScript
- 适合复杂布局和高保真度需求
- 依赖外部二进制文件

**安装wkhtmltopdf：**

在使用wkhtmltopdf生成器前，您需要先安装wkhtmltopdf二进制文件：

- Windows: 从[wkhtmltopdf官方网站](https://wkhtmltopdf.org/downloads.html)下载安装程序
- Linux: `sudo apt-get install wkhtmltopdf`或`sudo yum install wkhtmltopdf`
- macOS: `brew install wkhtmltopdf`

**使用示例：**

```php
$options = [
    'generator' => 'wkhtmltopdf',
    'format' => 'A4',
    'orientation' => 'portrait',
    'margin' => 20,
    'title' => '文档标题',
    // 可选：指定wkhtmltopdf二进制文件路径
    'binary' => '/usr/local/bin/wkhtmltopdf',
];

\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', $options);
```

## API参考

### 核心函数

#### `markdown_to_pdf($markdown, $outputPath, $options = [])`

将Markdown字符串转换为PDF。

| 参数 | 类型 | 说明 |
|-----|------|-----|
| $markdown | string | Markdown内容 |
| $outputPath | string | 输出PDF的路径 |
| $options | array | 选项数组 |

#### `markdown_file_to_pdf($inputPath, $outputPath, $options = [])`

将Markdown文件转换为PDF。

| 参数 | 类型 | 说明 |
|-----|------|-----|
| $inputPath | string | 输入Markdown文件的路径 |
| $outputPath | string | 输出PDF的路径 |
| $options | array | 选项数组 |

#### `batch_markdown_to_pdf($inputDir, $outputDir, $options = [])`

批量转换Markdown文件为PDF。

| 参数 | 类型 | 说明 |
|-----|------|-----|
| $inputDir | string | 输入目录 |
| $outputDir | string | 输出目录 |
| $options | array | 选项数组 |

#### `check_pdf_generator_support()`

检查系统中支持的PDF生成器。

**返回值：** 包含生成器支持情况的关联数组。

### 选项参数

所有生成器通用的选项参数：

| 选项 | 类型 | 默认值 | 说明 |
|-----|------|-------|-----|
| generator | string | 'tcpdf' | 使用的生成器（'tcpdf', 'dompdf', 'wkhtmltopdf'） |
| format | string | 'A4' | 页面大小 ('A4', 'Letter', 'Legal'等) |
| orientation | string | 'portrait' | 页面方向 ('portrait'或'landscape') |
| margin | mixed | 20 | 页面边距（毫米）。可以是数字（所有边距相同）或数组 |
| title | string | '' | 文档标题 |

## 命令行使用

ExportPDF提供了命令行接口，可以方便地在终端中使用。

### 基本用法

```bash
php php-bin/cli.php convert input.md output.pdf
```

### 命令参数

```bash
php php-bin/cli.php convert [options] <input> <output>
```

选项：

- `--generator=TYPE`: 指定生成器类型 (tcpdf, dompdf, wkhtmltopdf)
- `--format=FORMAT`: 指定页面格式 (A4, Letter, 等)
- `--orientation=ORIENTATION`: 指定页面方向 (portrait, landscape)
- `--margin=MARGIN`: 指定页面边距 (毫米)
- `--title=TITLE`: 指定文档标题

### 批量转换

```bash
php php-bin/cli.php batch-convert [options] <input-dir> <output-dir>
```

## 字体配置

### 字体目录结构

ExportPDF模块提供以下字体目录结构：

```
/assets/fonts/         - 通用字体目录（可添加自定义字体）
/assets/fonts/base/    - 基础字体目录（包含默认字体如simhei.ttf等）
/assets/fonts/cache/   - 字体缓存目录（需要可写权限）
```

这样设计是为了让您能够：
- 使用 `/assets/fonts/base/` 目录中的默认字体
- 在 `/assets/fonts/` 目录中添加自定义字体
- `/assets/fonts/cache/` 目录存储处理过的字体缓存，提高性能

> **重要提示**：`fonts/cache` 目录必须对Web服务器用户具有写入权限，否则PDF生成过程可能会失败或性能下降。

### 自定义字体配置

#### TCPDF字体

对于TCPDF生成器，您可以通过以下方式配置字体：

1. **使用内置字体**：
```php
$options = [
    'generator' => 'tcpdf',
    'fonts' => [
        'default' => 'helvetica',
        'chinese' => 'simhei',  // 使用内置的黑体字体
    ],
];
```

2. **指定字体文件路径**：
```php
$options = [
    'generator' => 'tcpdf',
    'fonts' => [
        'default' => 'helvetica',
        'chinese' => dirname(__FILE__) . '/assets/fonts/custom/myfont.ttf',
    ],
];
```

3. **指定字体目录**：
```php
$options = [
    'generator' => 'tcpdf',
    'fontDirectory' => dirname(__FILE__) . '/assets/fonts/base',
];
```

#### DOMPDF字体

对于DOMPDF生成器，字体设置通过CSS实现：

```php
$options = [
    'generator' => 'dompdf',
    'css' => 'body { font-family: "SimSun", "宋体", serif; }',
];
```

#### wkhtmltopdf字体

wkhtmltopdf使用系统安装的字体，通常不需要额外配置：

```php
$options = [
    'generator' => 'wkhtmltopdf',
    // 通过CSS指定字体
    'css' => 'body { font-family: "Microsoft YaHei", "微软雅黑", sans-serif; }',
];
```

### 关于`.ufm`文件

`.ufm`文件是Unicode字体度量文件，由TCPDF用于处理字体度量和字符映射。它们包含字符宽度、字体尺寸和Unicode映射等信息。这些文件对于TCPDF正确渲染字体（特别是CJK字符）是必需的，不应删除。

## 常见问题

### 1. 如何解决中文显示为方框的问题？

**解决方案：**

- **TCPDF**：设置支持中文的字体
  ```php
  $options = [
      'generator' => 'tcpdf',
      'fonts' => [
          'chinese' => 'simhei',  // 使用内置的黑体字体
      ],
  ];
  ```

  或者使用自定义字体：
  ```php
  $options = [
      'generator' => 'tcpdf',
      'fonts' => [
          'chinese' => '/path/to/chinese/font.ttf',
      ],
  ];
  ```

- **DOMPDF**：设置CSS样式使用系统中文字体
  ```php
  $options = [
      'generator' => 'dompdf',
      'css' => 'body { font-family: "SimSun", "宋体", serif; }',
  ];
  ```

- **wkhtmltopdf**：一般自动支持系统字体，无需额外配置

### 2. 为什么图片不显示？

**可能原因：**
- 路径不正确（相对路径问题）
- 图片文件不存在或权限不足
- 图片格式不支持

**解决方案：**
- 使用绝对URL路径
- 确保图片文件存在且可访问
- 将图片转换为常见格式（JPG、PNG、GIF）

### 3. 如何自定义页眉和页脚？

**使用TCPDF生成器：**

```php
$options = [
    'generator' => 'tcpdf',
    'header' => [
        'enabled' => true,
        'text' => '自定义页眉文本',
        'line' => true,
    ],
    'footer' => [
        'enabled' => true,
        'text' => '自定义页脚文本',
        'page_number' => true,
    ],
];
```

## 故障排除

### PDF生成失败，没有错误消息

1. 检查PHP错误日志
2. 增加PHP内存限制：`ini_set('memory_limit', '256M');`
3. 确保输出目录存在且可写
4. 确保`fonts/cache`目录具有正确的写入权限
5. 尝试使用不同的生成器

### wkhtmltopdf生成器不工作

1. 确保wkhtmltopdf已正确安装
2. 验证二进制文件路径是否正确：
   ```php
   $options = [
       'generator' => 'wkhtmltopdf',
       'binary' => '/正确/路径/到/wkhtmltopdf',
   ];
   ```
3. 确保PHP有执行外部命令的权限
4. 在命令行中测试wkhtmltopdf是否正常工作

### 内存溢出错误

处理大型文档可能导致内存问题，尝试：

1. 增加PHP内存限制：`ini_set('memory_limit', '512M');`
2. 分割大文档为多个小文档
3. 使用wkhtmltopdf生成器（通常内存占用较低）

## 开发者信息

### 扩展新生成器

要添加新的PDF生成器，您需要：

1. 在`GAConvert\ExportPDF\module\generator`目录下创建新的生成器类
2. 实现`PDFGeneratorInterface`接口
3. 在`PDFGeneratorFactory`中注册新的生成器

### 贡献

欢迎提交问题报告和改进建议！

- 代码仓库：[GitHub链接]
- 问题追踪：[Issues链接]

### 许可证

本项目采用MIT许可证授权。 