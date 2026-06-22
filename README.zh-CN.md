# Markdown Convert Sprite

> 一款强大的 PHP Markdown 转 PDF 工具，支持多种渲染引擎和丰富的配置选项。

---

## 目录

- [1. 项目介绍](#1-项目介绍)
- [2. 功能特色](#2-功能特色)
- [3. 安装指南](#3-安装指南)
- [4. 快速开始](#4-快速开始)
- [5. 使用方式](#5-使用方式)
  - [5.1 CLI 模式](#51-cli-模式)
  - [5.2 API 模式](#52-api-模式)
  - [5.3 Include 模式](#53-include-模式)
- [6. 配置选项](#6-配置选项)
- [7. 常见问题与排错](#7-常见问题与排错)
- [8. 许可证](#8-许可证)

---

## 1. 项目介绍

**Markdown Convert Sprite** 是一款专业的 Markdown 文档转 PDF 工具，基于 PHP 开发。它旨在解决以下需求：

- **文档格式转换** — 将 Markdown 文档快速转换为高质量的 PDF 文件
- **批量处理** — 一键转换整个目录下的所有 Markdown 文件
- **中文支持** — 完整支持中文字符显示和排版，自动处理字体嵌入
- **跨平台兼容** — 支持 Windows、macOS、Linux 等多种操作系统
- **灵活集成** — 提供 CLI、API、Include 三种使用方式，适应不同应用场景

---

## 2. 功能特色

### 2.1 功能亮点

| 功能 | 说明 |
|------|------|
| ✅ **双引擎支持** | 内置 **Dompdf**（纯 PHP）和 **wkhtmltopdf** 两种引擎，按需选择 |
| ✅ **完整中文支持** | 自动字体缓存管理，开箱即用的中文渲染 |
| ✅ **丰富配置选项** | 自定义页面大小（A4 / Letter / Legal）、方向（横向/纵向）、边距等 |
| ✅ **图片处理** | 自动处理 Markdown 中的图片路径，支持相对路径、绝对路径和外部图片（自动转 base64，最大 5MB） |
| ✅ **智能文件命名** | 自动重命名避免覆盖（如 `file.pdf` → `file(1).pdf`） |
| ✅ **批量转换** | 递归转换整个目录下的所有 Markdown 文件 |
| ✅ **详细日志** | 完整的日志记录，方便调试和问题排查 |
| ✅ **GitHub 风格样式** | 内置 GitHub 风格的 Markdown CSS，生成美观的 PDF |

### 2.2 接口方式

- **API** — HTTP 接口，适合 Web 应用集成
- **CLI** — 命令行工具，适合脚本自动化和 CI/CD 流程
- **Include** — 直接在 PHP 代码中引入，适合深度集成

---

## 3. 安装指南

### 3.1 环境要求

**核心依赖：**
- PHP 7.2 或更高版本（需启用 `mbstring` 和 `gd` 扩展）
- [Composer](https://getcomposer.org/)（PHP 依赖管理工具）

> ⚠️ **PHP 扩展说明**：`mbstring` 和 `gd` 扩展为必需项。如未启用，请通过系统包管理器安装。

**可选依赖（按使用的引擎区分）：**

| 引擎 | 要求 |
|------|------|
| **Dompdf**（默认） | 无需额外二进制文件，纯 PHP 实现 |
| **wkhtmltopdf** | 需在系统上安装外部二进制程序 |

### 3.2 安装步骤

#### 第 1 步：克隆或下载项目

```bash
git clone https://github.com/tiger-sprite/markdown-convert-sprite.git
cd markdown-convert-sprite
```

#### 第 2 步：复制系统配置文件

将开发配置模板复制为 `system/system.php`，并根据环境需要调整配置：

```bash
cp system/system.dev.php system/system.php
```

> `system/system.php` 已在 `.gitignore` 中声明，不会被 Git 跟踪，因此每个部署环境可以维护自己的配置。主要可自定义的配置项包括：

- `GA_DEBUG_LEVEL` — 日志调试级别（1 = 仅错误，2 = 警告，3 = 详细）
- `date_default_timezone_set` — 时区设置
- `GA_CACHE_DIR` — 缓存目录路径（如需使用非默认位置）

> 完整可配置常量列表请参见 [`system/system.dev.php`](system/system.dev.php)。

#### 第 3 步：安装 PHP 依赖

```bash
composer install
```

#### 第 4 步：创建缓存目录并设置权限

程序运行需要 `cache/` 目录及其 `fonts` 子目录。如目录尚不存在，请先创建：

```bash
mkdir -p cache/fonts
chmod -R 777 cache/
```

> ⚠️ **重要**：`cache/` 目录（含 `cache/fonts/`）必须对 Web 服务器用户和 CLI 用户均具有写入权限。这两个目录均已加入 `.gitignore`，不会被提交到仓库。

#### 第 5 步：（可选）准备中文字体

为了获得最佳中文显示效果，请将 **SimHei（黑体）** 字体文件 `simhei.ttf` 放置到 `assets/fonts/` 目录下：

```
assets/fonts/simhei.ttf
```

> 系统会自动检测并使用该字体进行中文渲染。如果未提供 `simhei.ttf`，系统将回退使用系统字体。建议在使用 Dompdf 处理中文文档时提供此字体文件，以获得最佳显示效果。

#### 第 6 步：（可选）安装 wkhtmltopdf

如需使用 wkhtmltopdf 引擎，请按操作系统安装：

**Windows：**
从 [wkhtmltopdf 官方网站](https://wkhtmltopdf.org/downloads.html) 下载安装程序，安装后即可使用。

**macOS：**
```bash
brew install wkhtmltopdf
```

**Linux：**

CentOS / RHEL / Fedora：
```bash
sudo yum install -y wkhtmltopdf
sudo yum install -y xorg-x11-server-Xvfb   # 无图形界面的服务器环境必需
```

Ubuntu / Debian：
```bash
sudo apt-get update
sudo apt-get install -y wkhtmltopdf
sudo apt-get install -y xvfb                # 无图形界面的服务器环境必需
```

> **Linux 特别说明**：在无图形界面的服务器环境中，wkhtmltopdf 需要虚拟 X 服务器。系统会自动检测并使用 `xvfb-run`。桌面版 Linux（有图形界面）通常不需要额外依赖。

#### 第 7 步：验证安装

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

## 4. 快速开始

### CLI 单文件转换

```bash
php php-bin/cli.php convert --input=document.md --output=document.pdf
```

### Include 单文件转换

```php
<?php
require_once 'php-bin/include.php';
\GAConvert\ExportPDF\markdown_file_to_pdf('document.md', 'document.pdf');
```

### API 单文件转换

```bash
curl -X POST http://your-domain/php-bin/api.php \
  -H "Content-Type: application/json" \
  -d '{
    "markdown": "# Hello World\n\nThis is a test.",
    "output": "output.pdf"
  }'
```

---

## 5. 使用方式

### 5.1 CLI 模式

CLI 工具（`php-bin/cli.php`）适合脚本自动化、定时任务和 CI/CD 流程。

#### 单文件转换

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
  --binary="/usr/local/bin/wkhtmltopdf"
```

#### 批量转换

```bash
php php-bin/cli.php batch \
  --input=/path/to/markdown-files \
  --output=/path/to/pdf-output \
  --generator=dompdf \
  --format=A4 \
  --orientation=landscape
```

#### 查看帮助

```bash
php php-bin/cli.php help
```

**CLI 参数说明：**

| 参数 | 说明 |
|------|------|
| `--input=PATH` | 输入 Markdown 文件或目录路径 |
| `--output=PATH` | 输出 PDF 文件或目录路径 |
| `--generator=TYPE` | 生成器类型（`dompdf` 或 `wkhtmltopdf`，默认 `dompdf`） |
| `--format=FORMAT` | 页面格式（`A4`、`Letter`、`Legal` 等，默认 `A4`） |
| `--orientation=ORIENTATION` | 页面方向（`portrait` 或 `landscape`，默认 `portrait`） |
| `--margin=MARGIN` | 页面边距（毫米，默认 `20`） |
| `--binary=PATH` | wkhtmltopdf 二进制文件路径（仅 wkhtmltopdf） |

---

### 5.2 API 模式

API（`php-bin/api.php`）提供 HTTP 接口，适合 Web 应用集成。

#### 从 Markdown 内容生成 PDF

**请求：**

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

**成功响应：**

```json
{
  "success": true,
  "message": "PDF generated successfully",
  "output": "output.pdf"
}
```

**失败响应：**

```json
{
  "success": false,
  "error": "Error message here"
}
```

#### 从 Markdown 文件生成 PDF

```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "input": "/path/to/document.md",
  "output": "/path/to/document.pdf",
  "options": {
    "generator": "wkhtmltopdf",
    "format": "Letter"
  }
}
```

#### 批量转换

```bash
POST http://your-domain/php-bin/api.php
Content-Type: application/json

{
  "batch": true,
  "input_dir": "/path/to/markdown-files",
  "output_dir": "/path/to/pdf-output",
  "options": {
    "generator": "dompdf",
    "format": "A4"
  }
}
```

**API 参数说明：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `markdown` | string | 是* | Markdown 内容字符串（与 `input` 二选一） |
| `input` | string | 是* | Markdown 文件路径（与 `markdown` 二选一） |
| `output` | string | 是 | 输出 PDF 文件路径 |
| `batch` | bool | 否 | 启用批量模式（`true` / `false`） |
| `input_dir` | string | 批量时必填 | 批量转换输入目录 |
| `output_dir` | string | 批量时必填 | 批量转换输出目录 |
| `options` | object | 否 | 配置选项（见下方说明） |

---

### 5.3 Include 模式

Include 模式允许直接在 PHP 代码中引入使用，适合深度集成。

#### 从 Markdown 内容生成 PDF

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
\GAConvert\ExportPDF\batch_markdown_to_pdf('/path/to/markdown-files', '/path/to/pdf-output');

// 带选项
\GAConvert\ExportPDF\batch_markdown_to_pdf(
    '/path/to/markdown-files',
    '/path/to/pdf-output',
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

---

## 6. 配置选项

### Include 模式可用函数

| 函数 | 说明 |
|------|------|
| `markdown_to_pdf($markdown, $outputPath, $options = [])` | 将 Markdown 字符串转换为 PDF |
| `markdown_file_to_pdf($inputPath, $outputPath, $options = [])` | 将 Markdown 文件转换为 PDF |
| `batch_markdown_to_pdf($inputDir, $outputDir, $options = [])` | 批量转换 Markdown 文件为 PDF |
| `check_pdf_generator_support()` | 检查系统中可用的 PDF 生成器 |

### 选项参考

| 选项 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| `generator` | string | `'dompdf'` | 使用的生成器（`dompdf` 或 `wkhtmltopdf`） |
| `format` | string | `'A4'` | 页面大小（`A4`、`Letter`、`Legal` 等） |
| `orientation` | string | `'portrait'` | 页面方向（`portrait` 或 `landscape`） |
| `margin` | int | `20` | 页面边距（毫米） |
| `title` | string | `''` | 文档标题 |
| `binary` | string | `''` | wkhtmltopdf 二进制文件路径（仅 wkhtmltopdf） |

### 系统配置常量

`system/system.php`（从 `system/system.dev.php` 复制而来）定义了以下常量：

| 常量 | 说明 |
|------|------|
| `GA_PATH` | 项目根路径 |
| `GA_CACHE_DIR` | 缓存目录路径 |
| `GA_BIN_DIR` | 应用程序二进制目录 |
| `GA_CORE_DIR` | 核心类目录 |
| `GA_COMPOSER_DIR` | Composer 供应商目录 |
| `GA_UTILS_DIR` | 小工具目录 |
| `GA_PLUGINS_DIR` | 插件目录 |
| `GA_3RDPARTY_DIR` | 第三方工具目录 |
| `GA_WEBNAME` | 应用名称 |
| `GA_DEBUG_LEVEL` | 日志调试级别（1 = 仅错误，2 = 警告，3 = 详细） |
| `GA_CONVERT_VER` | 项目语义化版本号（参见 [VERSION](VERSION)） |
| `EBF_VER` | 底层框架版本（内部使用） |

---

## 7. 常见问题与排错

### 中文显示为方框？

- **Dompdf**：通常自动支持中文。如果显示为方框，请检查 `cache/fonts/` 目录是否可写，以及 `assets/fonts/` 下是否放置了中文字体文件（如 `simhei.ttf`）。
- **wkhtmltopdf**：自动使用系统字体，通常无需额外配置。

### 图片不显示？

- 确保图片路径正确（支持相对路径和绝对路径）
- 检查图片文件是否存在
- 外部图片会自动转换为 base64 嵌入（最大 5MB）

### wkhtmltopdf 在 Linux 服务器报错 "cannot connect to X server"？

此错误出现在无图形界面的服务器环境中。安装 Xvfb 即可解决：

```bash
# CentOS / RHEL
sudo yum install -y xorg-x11-server-Xvfb

# Ubuntu / Debian
sudo apt-get install -y xvfb
```

系统会自动检测 `xvfb-run` 并在可用时使用它。

### 文件会被覆盖吗？

不会。系统会自动重命名输出文件以避免覆盖：
- `file.pdf` 已存在 → 生成 `file(1).pdf`
- `file(1).pdf` 已存在 → 生成 `file(2).pdf`
- 以此类推

### 如何查看详细日志？

日志文件位于：`cache/pdf-converter-YYYY-MM-DD.log`

日志详细程度由 `system/system.php` 中的 `GA_DEBUG_LEVEL` 控制：
- 级别 1：仅记录致命错误和转换失败
- 级别 2：记录警告 + 级别 1
- 级别 3：记录所有转换信息 + 级别 1 和 2

### 缺少 mbstring / gd 扩展？

这两个扩展为必需项，请按以下方式安装：

```bash
# Ubuntu / Debian
sudo apt-get install -y php-mbstring php-gd

# CentOS / RHEL
sudo yum install -y php-mbstring php-gd

# macOS（Homebrew）
brew install php-mbstring php-gd
```

安装完成后重启 Web 服务器或 PHP-FPM。

---

## 8. 许可证

本项目为开源软件，详情请参阅 [LICENSE](LICENSE) 文件。

---

*由 adam 用心制作（[tiger-sprite/markdown-convert-sprite](https://github.com/tiger-sprite/markdown-convert-sprite)）*
