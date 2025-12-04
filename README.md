# Markdown Convert Sprite

一个强大的 PHP Markdown 转 PDF 工具，支持多种生成引擎和丰富的配置选项。

---

## 1. 功能介绍

**Markdown Convert Sprite** 是一个专业的 Markdown 文档转 PDF 工具，旨在解决以下问题：

- **文档格式转换**：将 Markdown 文档快速转换为高质量的 PDF 文件
- **批量处理**：支持批量转换整个目录下的 Markdown 文件
- **中文支持**：完整支持中文字符显示和排版
- **跨平台兼容**：支持 Windows、macOS、Linux 等多种操作系统
- **灵活集成**：提供 API、CLI、Include 三种使用方式，适应不同场景

---

## 2. 功能特色

### 2.1 功能列表

- ✅ **双引擎支持**：内置 Dompdf 和 wkhtmltopdf 两种 PDF 生成引擎，可根据需求选择
- ✅ **完整中文支持**：自动字体缓存管理，开箱即用的中文渲染
- ✅ **丰富配置选项**：支持页面大小（A4/Letter/Legal）、方向（横向/纵向）、边距等自定义
- ✅ **图片处理**：自动处理 Markdown 中的图片路径，支持相对路径和外部图片
- ✅ **智能文件命名**：自动重命名避免覆盖（如 `file.pdf` → `file(1).pdf`）
- ✅ **批量转换**：一次性转换整个目录下的所有 Markdown 文件
- ✅ **详细日志**：完整的日志记录，方便调试和问题排查
- ✅ **GitHub 风格样式**：内置 GitHub Markdown 样式，生成美观的 PDF

### 2.2 提供的接口方式

#### API 方式
通过 HTTP 接口调用，适合 Web 应用集成：
```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "markdown": "# Hello World\n\nThis is a test.",
  "output": "output.pdf",
  "options": {
    "generator": "dompdf",
    "format": "A4"
  }
}
```

#### CLI 方式
命令行工具，适合脚本自动化和批处理：
```bash
php php-bin/cli.php convert --input=input.md --output=output.pdf --generator=dompdf
```

#### Include 方式
直接在 PHP 代码中引入使用，适合深度集成：
```php
require_once 'php-bin/include.php';
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf');
```

---

## 3. 安装方式

### 3.1 需要的依赖

**基础依赖：**
- PHP 7.2 或更高版本
- Composer（PHP 包管理工具）

**可选依赖（根据使用的生成器）：**

- **Dompdf**（默认）：无需额外依赖，纯 PHP 实现
- **wkhtmltopdf**：需要安装外部二进制程序

### 3.2 如何安装

#### 步骤 1：克隆或下载项目

```bash
git clone https://github.com/your-organization/markdown-convert-sprite.git
cd markdown-convert-sprite
```

#### 步骤 2：安装 PHP 依赖

```bash
composer install
```

#### 步骤 3：设置目录权限

```bash
chmod -R 777 cache/
```

> **重要**：`cache/` 目录及其子目录必须对 Web 服务器用户和 CLI 用户都具有写入权限。

#### 步骤 4：安装 wkhtmltopdf（可选）

如果需要使用 wkhtmltopdf 生成器，请根据操作系统安装：

**Windows：**
从 [wkhtmltopdf 官方网站](https://wkhtmltopdf.org/downloads.html) 下载安装程序，安装后即可使用。

**macOS：**
```bash
brew install wkhtmltopdf
```

**Linux：**

CentOS/RHEL/Fedora：
```bash
# 安装 wkhtmltopdf
sudo yum install -y wkhtmltopdf

# 安装 Xvfb（服务器环境必需）
sudo yum install -y xorg-x11-server-Xvfb
```

Ubuntu/Debian：
```bash
# 安装 wkhtmltopdf
sudo apt-get update
sudo apt-get install -y wkhtmltopdf

# 安装 Xvfb（服务器环境必需）
sudo apt-get install -y xvfb
```

> **Linux 特别说明**：  
> 在 Linux 服务器环境（无图形界面）中，wkhtmltopdf 需要 X11 显示服务器。系统会自动检测环境并使用 `xvfb-run` 提供虚拟显示服务器。如果缺少 Xvfb，日志中会显示安装提示。桌面版 Linux（有图形界面）通常不需要额外依赖。

#### 步骤 5：验证安装

创建测试文件 `test.php`：
```php
<?php
require_once 'php-bin/include.php';

// 检查支持的 PDF 生成器
$support = \GAConvert\ExportPDF\check_pdf_generator_support();
print_r($support);

// 测试转换
\GAConvert\ExportPDF\markdown_to_pdf('# Hello World', 'test-output.pdf');
echo "PDF generated successfully!\n";
```

运行测试：
```bash
php test.php
```

---

## 4. 快速使用

### 4.1 CLI 模式

CLI 模式提供了命令行工具，适合脚本自动化和批处理。

#### 单文件转换

**基本用法：**
```bash
php php-bin/cli.php convert --input=input.md --output=output.pdf
```

**指定生成器：**
```bash
# 使用 Dompdf（默认）
php php-bin/cli.php convert --input=input.md --output=output.pdf --generator=dompdf

# 使用 wkhtmltopdf
php php-bin/cli.php convert --input=input.md --output=output.pdf --generator=wkhtmltopdf
```

**自定义页面选项：**
```bash
php php-bin/cli.php convert \
  --input=input.md \
  --output=output.pdf \
  --generator=dompdf \
  --format=A4 \
  --orientation=portrait \
  --margin=20
```

**指定 wkhtmltopdf 二进制路径：**
```bash
php php-bin/cli.php convert \
  --input=input.md \
  --output=output.pdf \
  --generator=wkhtmltopdf \
  --binary="F:\soft\wkhtmltox\bin\wkhtmltopdf.exe"
```

#### 批量转换

**基本用法：**
```bash
php php-bin/cli.php batch --input=C:/markdown-files --output=C:/pdf-output
```

**指定生成器：**
```bash
php php-bin/cli.php batch \
  --input=C:/markdown-files \
  --output=C:/pdf-output \
  --generator=wkhtmltopdf
```

**完整示例：**
```bash
php php-bin/cli.php batch \
  --input=C:/markdown-files \
  --output=C:/pdf-output \
  --generator=dompdf \
  --format=A4 \
  --orientation=landscape
```

#### 查看帮助

```bash
php php-bin/cli.php help
```

**可用参数：**
- `--input=PATH`：输入 Markdown 文件或目录路径
- `--output=PATH`：输出 PDF 文件或目录路径
- `--generator=TYPE`：生成器类型（`dompdf` 或 `wkhtmltopdf`，默认 `dompdf`）
- `--format=FORMAT`：页面格式（`A4`、`Letter`、`Legal` 等，默认 `A4`）
- `--orientation=ORIENTATION`：页面方向（`portrait` 或 `landscape`，默认 `portrait`）
- `--margin=MARGIN`：页面边距（毫米，默认 `20`）
- `--binary=PATH`：wkhtmltopdf 二进制文件路径（仅 wkhtmltopdf）

---

### 4.2 API 模式

API 模式提供 HTTP 接口，适合 Web 应用集成。

#### 从 Markdown 字符串生成 PDF

**请求示例：**
```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "markdown": "# Hello World\n\nThis is a **test** document.",
  "output": "output.pdf",
  "options": {
    "generator": "dompdf",
    "format": "A4",
    "orientation": "portrait",
    "margin": 20
  }
}
```

**响应示例（成功）：**
```json
{
  "success": true,
  "message": "PDF generated successfully",
  "output": "output.pdf"
}
```

**响应示例（失败）：**
```json
{
  "success": false,
  "error": "Error message here"
}
```

#### 从 Markdown 文件生成 PDF

**请求示例：**
```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "input": "C:/markdown-files/document.md",
  "output": "C:/pdf-output/document.pdf",
  "options": {
    "generator": "wkhtmltopdf",
    "format": "Letter",
    "binary": "F:/soft/wkhtmltox/bin/wkhtmltopdf.exe"
  }
}
```

#### 批量转换

**请求示例：**
```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "batch": true,
  "input_dir": "C:/markdown-files",
  "output_dir": "C:/pdf-output",
  "options": {
    "generator": "dompdf",
    "format": "A4"
  }
}
```

**API 参数说明：**
- `markdown`：Markdown 内容字符串（与 `input` 二选一）
- `input`：输入 Markdown 文件路径（与 `markdown` 二选一）
- `output`：输出 PDF 文件路径
- `batch`：是否批量转换（`true` 或 `false`）
- `input_dir`：批量转换输入目录（`batch=true` 时使用）
- `output_dir`：批量转换输出目录（`batch=true` 时使用）
- `options`：配置选项对象（可选）

---

### 4.3 Include 模式

Include 模式允许直接在 PHP 代码中引入使用，适合深度集成。

#### 从 Markdown 字符串生成 PDF

```php
<?php
require_once 'php-bin/include.php';

// 基本用法
\GAConvert\ExportPDF\markdown_to_pdf('# Hello World', 'output.pdf');

// 带选项
\GAConvert\ExportPDF\markdown_to_pdf(
    '# Hello World\n\nThis is a **test**.',
    'output.pdf',
    [
        'generator' => 'dompdf',
        'format' => 'A4',
        'orientation' => 'portrait',
        'margin' => 20,
        'title' => 'My Document'
    ]
);
```

#### 从 Markdown 文件生成 PDF

```php
<?php
require_once 'php-bin/include.php';

// 基本用法
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf');

// 使用 wkhtmltopdf
\GAConvert\ExportPDF\markdown_file_to_pdf(
    'input.md',
    'output.pdf',
    [
        'generator' => 'wkhtmltopdf',
        'format' => 'Letter',
        'orientation' => 'landscape',
        'binary' => '/usr/local/bin/wkhtmltopdf'
    ]
);
```

#### 批量转换

```php
<?php
require_once 'php-bin/include.php';

// 基本用法
\GAConvert\ExportPDF\batch_markdown_to_pdf('C:/markdown-files', 'C:/pdf-output');

// 带选项
\GAConvert\ExportPDF\batch_markdown_to_pdf(
    'C:/markdown-files',
    'C:/pdf-output',
    [
        'generator' => 'dompdf',
        'format' => 'A4',
        'orientation' => 'portrait'
    ]
);
```

#### 检查生成器支持

```php
<?php
require_once 'php-bin/include.php';

// 检查系统支持的生成器
$support = \GAConvert\ExportPDF\check_pdf_generator_support();

print_r($support);
// 输出示例：
// Array
// (
//     [dompdf] => Array
//         (
//             [available] => 1
//             [message] => DOMPDF is available
//         )
//     [wkhtmltopdf] => Array
//         (
//             [available] => 1
//             [binary] => /usr/local/bin/wkhtmltopdf
//             [version] => wkhtmltopdf 0.12.6
//         )
// )
```

#### 可用函数列表

| 函数 | 说明 |
|------|------|
| `markdown_to_pdf($markdown, $outputPath, $options = [])` | 将 Markdown 字符串转换为 PDF |
| `markdown_file_to_pdf($inputPath, $outputPath, $options = [])` | 将 Markdown 文件转换为 PDF |
| `batch_markdown_to_pdf($inputDir, $outputDir, $options = [])` | 批量转换 Markdown 文件为 PDF |
| `check_pdf_generator_support()` | 检查系统中支持的 PDF 生成器 |

#### 配置选项参数

| 选项 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| `generator` | string | `'dompdf'` | 使用的生成器（`dompdf` 或 `wkhtmltopdf`） |
| `format` | string | `'A4'` | 页面大小（`A4`、`Letter`、`Legal` 等） |
| `orientation` | string | `'portrait'` | 页面方向（`portrait` 或 `landscape`） |
| `margin` | int | `20` | 页面边距（毫米） |
| `title` | string | `''` | 文档标题 |
| `binary` | string | `''` | wkhtmltopdf 二进制文件路径（仅 wkhtmltopdf） |

---

## 5. 常见问题

### 中文显示为方框？

**Dompdf**：通常自动支持中文，如有问题请检查 `cache/fonts` 目录权限。

**wkhtmltopdf**：自动使用系统字体，通常无需额外配置。

### 图片不显示？

- 确保图片路径正确（支持相对路径和绝对路径）
- 检查图片文件是否存在
- 外部图片会自动转换为 base64 嵌入（最大 5MB）

### wkhtmltopdf 在 Linux 服务器报错？

**错误信息**：`wkhtmltopdf: cannot connect to X server`

**解决方案**：安装 Xvfb
```bash
# CentOS/RHEL
sudo yum install -y xorg-x11-server-Xvfb

# Ubuntu/Debian
sudo apt-get install -y xvfb
```

系统会自动检测并使用 `xvfb-run`，无需手动配置。

### 文件被覆盖了？

不会！系统会自动重命名避免覆盖：
- `file.pdf` 已存在 → 生成 `file(1).pdf`
- `file(1).pdf` 已存在 → 生成 `file(2).pdf`
- 以此类推

### 如何查看详细日志？

日志文件位于：`cache/pdf-converter-YYYY-MM-DD.log`

---

