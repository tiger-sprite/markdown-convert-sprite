# ExportPDF 模块使用手册

## 目录

1. [介绍](#介绍)
2. [安装](#安装)
3. [快速入门](#快速入门)
4. [PDF生成器](#pdf生成器)
   - [DOMPDF](#dompdf)
   - [wkhtmltopdf](#wkhtmltopdf)
5. [API参考](#api参考)
6. [命令行使用](#命令行使用)
7. [字体配置](#字体配置)
8. [常见问题](#常见问题)
9. [故障排除](#故障排除)
10. [开发者信息](#开发者信息)

## 介绍

ExportPDF是一个强大的PHP模块，用于将Markdown文档转换为PDF格式。该模块支持两种主要的PDF生成引擎：DOMPDF和wkhtmltopdf，使您可以根据不同的需求选择最适合的生成器。

**主要特点：**

- 支持两种高质量PDF生成引擎
- 支持从Markdown文件或字符串生成PDF
- 完整的中文支持
- 丰富的配置选项（页面大小、方向、边距等）
- 提供简单易用的API和命令行接口
- 支持批量转换文件
- 智能环境检测和跨平台兼容性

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

运行权限初始化脚本：

```bash
php init-permissions.php
```

或者手动设置目录权限：

```bash
chmod -R 777 cache/
```

> 重要：`cache/` 目录及其子目录必须对Web服务器用户和CLI用户都具有写入权限，否则PDF生成过程可能会失败或性能下降。建议使用 777 权限确保兼容性。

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

// 使用DOMPDF生成器（默认）
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', [
    'generator' => 'dompdf'
]);

// 使用wkhtmltopdf生成器
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', [
    'generator' => 'wkhtmltopdf'
]);
```

## PDF生成器

ExportPDF支持两种高质量的PDF生成引擎，每种都有其独特的优势和适用场景。

### DOMPDF

DOMPDF是一个基于CSS的HTML到PDF转换器，擅长处理CSS样式。这是项目的默认生成器。

**特点：**

- 纯PHP实现，无需外部依赖
- 良好的CSS支持
- 简单易用，性能稳定
- 对于文本排版表现良好
- 支持中文字符显示
- 自动字体缓存管理

**使用示例：**

```php
$options = [
    'generator' => 'dompdf',  // 默认生成器
    'format' => 'A4',
    'orientation' => 'portrait',  // portrait或landscape
    'margin' => 20,  // 统一边距（毫米）
    'title' => '文档标题',
];

\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf', $options);
```

### wkhtmltopdf

wkhtmltopdf是一个基于WebKit的HTML到PDF转换工具，提供最接近浏览器的渲染效果。

**特点：**

- 渲染效果最接近浏览器
- 完整支持HTML5、CSS3和JavaScript
- 适合复杂布局和高保真度需求
- 优秀的字体渲染和CSS支持
- 依赖外部二进制文件

**安装wkhtmltopdf：**

#### Windows
从[wkhtmltopdf官方网站](https://wkhtmltopdf.org/downloads.html)下载安装程序。
安装后即可直接使用，无需额外依赖。

#### macOS
```bash
brew install wkhtmltopdf
```
安装后即可直接使用，无需额外依赖。

#### Linux

**CentOS/RHEL/Fedora:**
```bash
# 安装 wkhtmltopdf
sudo yum install -y wkhtmltopdf

# 安装 Xvfb（服务器环境必需）
sudo yum install -y xorg-x11-server-Xvfb
```

**Ubuntu/Debian:**
```bash
# 安装 wkhtmltopdf
sudo apt-get update
sudo apt-get install -y wkhtmltopdf

# 安装 Xvfb（服务器环境必需）
sudo apt-get install -y xvfb
```

**Linux 特别说明：**
- 在Linux服务器环境（无图形界面）中，wkhtmltopdf需要X11显示服务器
- 系统会自动检测环境并使用`xvfb-run`提供虚拟显示服务器
- 如果缺少Xvfb，日志中会显示安装提示
- **桌面版Linux**（有图形界面）通常不需要额外依赖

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
    // 可选：禁用xvfb自动检测（不推荐）
    'disable_xvfb' => false,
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
| generator | string | 'dompdf' | 使用的生成器（'dompdf', 'wkhtmltopdf'） |
| format | string | 'A4' | 页面大小 ('A4', 'Letter', 'Legal'等) |
| orientation | string | 'portrait' | 页面方向 ('portrait'或'landscape') |
| margin | mixed | 20 | 页面边距（毫米）。可以是数字（所有边距相同）或数组 |
| title | string | '' | 文档标题 |
| binary | string | '' | wkhtmltopdf二进制文件路径（仅wkhtmltopdf） |
| disable_xvfb | bool | false | 禁用xvfb自动检测（仅wkhtmltopdf） |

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

- `--generator=TYPE`: 指定生成器类型 (dompdf, wkhtmltopdf)
- `--format=FORMAT`: 指定页面格式 (A4, Letter, 等)
- `--orientation=ORIENTATION`: 指定页面方向 (portrait, landscape)
- `--margin=MARGIN`: 指定页面边距 (毫米)
- `--binary=PATH`: 指定wkhtmltopdf二进制文件路径
- `--overwrite`: 覆盖已存在的文件

### 批量转换

```bash
php php-bin/cli.php batch-convert [options] <input-dir> <output-dir>
```

## 字体配置

### 字体目录结构

ExportPDF模块提供以下字体目录结构：

```
/assets/fonts/         - 字体目录（包含字体文件如simhei.ttf等）
/cache/fonts/          - 字体缓存目录（需要可写权限）
```

这样设计是为了让您能够：
- 在 `/assets/fonts/` 目录中存放字体文件
- `/cache/fonts/` 目录存储处理过的字体缓存，提高性能

> **重要提示**：`fonts/cache` 目录必须对Web服务器用户具有写入权限，否则PDF生成过程可能会失败或性能下降。

### 字体配置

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



## 常见问题

### 1. 如何解决中文显示为方框的问题？

**解决方案：**

- **DOMPDF**：通常自动支持中文字符，如有问题可设置CSS样式
  ```php
  $options = [
      'generator' => 'dompdf',
      'css' => 'body { font-family: "SimSun", "宋体", serif; }',
  ];
  ```

- **wkhtmltopdf**：自动支持系统字体，通常无需额外配置
  ```php
  $options = [
      'generator' => 'wkhtmltopdf',
      'css' => 'body { font-family: "Microsoft YaHei", "微软雅黑", sans-serif; }',
  ];
  ```

### 2. 为什么图片不显示？

**可能原因：**
- 路径不正确（相对路径问题）
- 图片文件不存在或权限不足
- 图片格式不支持

**解决方案：**
- 使用绝对URL路径
- 确保图片文件存在且可访问
- 将图片转换为常见格式（JPG、PNG、GIF）

### 3. wkhtmltopdf 在不同平台的问题

#### Windows 和 macOS
通常安装后即可直接使用，无需额外配置。

#### Linux 服务器环境

**常见错误：** `wkhtmltopdf: cannot connect to X server`

**解决方案：**

1. **安装 Xvfb**（仅Linux服务器环境需要）：
   ```bash
   # CentOS/RHEL
   sudo yum install -y xorg-x11-server-Xvfb

   # Ubuntu/Debian
   sudo apt-get install -y xvfb
   ```

2. **系统会自动检测并使用 xvfb-run**，无需手动配置

3. **检查日志文件**：查看 `cache/pdf-converter-*.log` 获取详细错误信息

**注意：** 桌面版Linux（有图形界面）通常不需要Xvfb

## 故障排除

### PDF生成失败，没有错误消息

1. **检查日志文件**：查看 `cache/pdf-converter-*.log` 获取详细错误信息
2. **检查PHP错误日志**
3. **增加PHP内存限制**：`ini_set('memory_limit', '256M');`
4. **确保输出目录存在且可写**
5. **检查目录权限**：运行 `php check-permissions.php`
6. **尝试使用不同的生成器**

### wkhtmltopdf生成器不工作

1. **确保wkhtmltopdf已正确安装**：
   ```bash
   wkhtmltopdf --version
   ```

2. **Linux环境检查Xvfb**：
   ```bash
   # 检查是否安装
   which xvfb-run

   # 如果未安装
   sudo yum install -y xorg-x11-server-Xvfb  # CentOS
   sudo apt-get install -y xvfb              # Ubuntu
   ```

3. **验证二进制文件路径**：
   ```php
   $options = [
       'generator' => 'wkhtmltopdf',
       'binary' => '/usr/bin/wkhtmltopdf',  // 确保路径正确
   ];
   ```

4. **检查PHP执行权限**：确保PHP有执行外部命令的权限

### 内存溢出错误

处理大型文档可能导致内存问题，尝试：

1. **增加PHP内存限制**：`ini_set('memory_limit', '512M');`
2. **分割大文档**为多个小文档
3. **使用wkhtmltopdf生成器**（通常内存占用较低）
4. **优化图片大小**和数量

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