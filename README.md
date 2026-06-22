# Markdown Convert Sprite

> A powerful PHP tool for converting Markdown files to PDF, supporting multiple rendering engines and rich configuration options.

---

## Table of Contents

- [1. Introduction](#1-introduction)
- [2. Features](#2-features)
- [3. Installation](#3-installation)
- [4. Quick Start](#4-quick-start)
- [5. Usage Modes](#5-usage-modes)
  - [5.1 CLI Mode](#51-cli-mode)
  - [5.2 API Mode](#52-api-mode)
  - [5.3 Include Mode](#53-include-mode)
- [6. Configuration Options](#6-configuration-options)
- [7. FAQ & Troubleshooting](#7-faq--troubleshooting)
- [8. License](#8-license)

---

## 1. Introduction

**Markdown Convert Sprite** is a professional Markdown-to-PDF conversion tool built with PHP. It addresses the following needs:

- **Document Format Conversion** — Quickly convert Markdown documents to high-quality PDF files
- **Batch Processing** — Convert entire directories of Markdown files in one pass
- **Chinese Language Support** — Full support for CJK characters, typesetting, and font embedding
- **Cross-Platform Compatibility** — Works on Windows, macOS, and Linux
- **Flexible Integration** — Offers CLI, API, and Include (PHP library) modes to suit different use cases

---

## 2. Features

### 2.1 Feature Highlights

| Feature | Description |
|---------|-------------|
| ✅ **Dual Engine Support** | Built-in **Dompdf** (pure PHP) and **wkhtmltopdf** engines — choose the one that fits your environment |
| ✅ **Full CJK Support** | Automatic font cache management with out-of-the-box Chinese rendering |
| ✅ **Rich Configuration** | Customize page size (A4 / Letter / Legal), orientation (portrait / landscape), margins, and more |
| ✅ **Image Handling** | Automatically resolves image paths in Markdown; supports relative paths, absolute paths, and external images (auto-embedded as base64 up to 5MB) |
| ✅ **Smart File Naming** | Auto-renames output files to avoid overwrites (e.g., `file.pdf` → `file(1).pdf`) |
| ✅ **Batch Conversion** | Convert all Markdown files in a directory recursively |
| ✅ **Detailed Logging** | Comprehensive log output for debugging and auditing |
| ✅ **GitHub-Flavored Styles** | Built-in GitHub Markdown CSS for beautiful PDF output |

### 2.2 Interface Modes

- **API** — HTTP interface, ideal for web application integration
- **CLI** — Command-line tool, suitable for scripting and CI/CD pipelines
- **Include** — Direct PHP library inclusion, best for deep integration

---

## 3. Installation

### 3.1 Requirements

**Core dependencies:**
- PHP 7.2 or higher (with `mbstring` and `gd` extensions enabled)
- [Composer](https://getcomposer.org/) (PHP dependency manager)

> ⚠️ **PHP Extensions**: The `mbstring` and `gd` extensions are required for proper operation. Install them via your system package manager if they are not already enabled.

**Optional dependencies (engine-specific):**

| Engine | Requirements |
|--------|-------------|
| **Dompdf** (default) | No additional binaries — pure PHP implementation |
| **wkhtmltopdf** | External binary must be installed on the system |

### 3.2 Installation Steps

#### Step 1: Clone or download the project

```bash
git clone https://github.com/tiger-sprite/markdown-convert-sprite.git
cd markdown-convert-sprite
```

#### Step 2: Copy system configuration

Copy the development configuration template to `system/system.php` and adjust settings for your environment:

```bash
cp system/system.dev.php system/system.php
```

The file `system/system.php` is listed in `.gitignore` and will not be tracked by version control, so each deployment environment can maintain its own settings. Key configuration values you may want to customize:

- `GA_DEBUG_LEVEL` — Log verbosity (1 = errors only, 2 = warnings, 3 = verbose)
- `date_default_timezone_set` — Timezone setting
- `GA_CACHE_DIR` — Cache directory path (if you need a non-default location)

> See the full list of configurable constants in [`system/system.dev.php`](system/system.dev.php).

#### Step 3: Install PHP dependencies

```bash
composer install
```

#### Step 4: Create cache directories and set permissions

The cache directory and its `fonts` subdirectory are required for operation. Create them if they do not already exist:

```bash
mkdir -p cache/fonts
chmod -R 777 cache/
```

> ⚠️ **Important**: The `cache/` directory (including `cache/fonts/`) must be writable by both the web server user and the CLI user. Both `cache/` and `cache/fonts/` are gitignored (per `.gitignore`), so they will not be committed to the repository.

#### Step 5: (Optional) Prepare Chinese font

For Chinese language support, place the **SimHei** font file (`simhei.ttf`) in the `assets/fonts/` directory. The system will automatically detect and use it for CJK text rendering.

```
assets/fonts/simhei.ttf
```

> If `simhei.ttf` is not provided, the system will fall back to system fonts. For best results with Chinese documents, especially under Dompdf, we recommend supplying this font file.

#### Step 6: (Optional) Install wkhtmltopdf

If you plan to use the wkhtmltopdf engine, install the binary for your operating system:

**Windows:**
Download the installer from the [wkhtmltopdf official website](https://wkhtmltopdf.org/downloads.html) and install it.

**macOS:**
```bash
brew install wkhtmltopdf
```

**Linux:**

CentOS / RHEL / Fedora:
```bash
sudo yum install -y wkhtmltopdf
sudo yum install -y xorg-x11-server-Xvfb   # Xvfb is required for headless environments
```

Ubuntu / Debian:
```bash
sudo apt-get update
sudo apt-get install -y wkhtmltopdf
sudo apt-get install -y xvfb                # Xvfb is required for headless environments
```

> **Linux note**: In server environments without a graphical display, wkhtmltopdf requires a virtual X server. The system automatically detects the environment and uses `xvfb-run` when available. Desktop Linux (with a GUI) typically does not need extra dependencies.

#### Step 7: Verify installation

Create a test file (`test.php`):

```php
<?php
require_once 'php-bin/include.php';

// Check supported PDF generators
$support = \GAConvert\ExportPDF\check_pdf_generator_support();
print_r($support);

// Test conversion
\GAConvert\ExportPDF\markdown_to_pdf('# Hello World', 'test-output.pdf');
echo "PDF generated successfully!\n";
```

Run the test:

```bash
php test.php
```

---

## 4. Quick Start

### Single file conversion via CLI

```bash
php php-bin/cli.php convert --input=document.md --output=document.pdf
```

### Single file conversion via Include

```php
<?php
require_once 'php-bin/include.php';
\GAConvert\ExportPDF\markdown_file_to_pdf('document.md', 'document.pdf');
```

### Single file conversion via API

```bash
curl -X POST http://your-domain/php-bin/api.php \
  -H "Content-Type: application/json" \
  -d '{
    "markdown": "# Hello World\n\nThis is a test.",
    "output": "output.pdf"
  }'
```

---

## 5. Usage Modes

### 5.1 CLI Mode

The CLI tool (`php-bin/cli.php`) is suitable for scripting, automation, and CI/CD pipelines.

#### Convert a single file

```bash
php php-bin/cli.php convert --input=input.md --output=output.pdf
```

**Specify the engine:**

```bash
# Use Dompdf (default)
php php-bin/cli.php convert --input=input.md --output=output.pdf --generator=dompdf

# Use wkhtmltopdf
php php-bin/cli.php convert --input=input.md --output=output.pdf --generator=wkhtmltopdf
```

**Custom page options:**

```bash
php php-bin/cli.php convert \
  --input=input.md \
  --output=output.pdf \
  --generator=dompdf \
  --format=A4 \
  --orientation=portrait \
  --margin=20
```

**Specify wkhtmltopdf binary path:**

```bash
php php-bin/cli.php convert \
  --input=input.md \
  --output=output.pdf \
  --generator=wkhtmltopdf \
  --binary="/usr/local/bin/wkhtmltopdf"
```

#### Batch conversion

```bash
php php-bin/cli.php batch \
  --input=/path/to/markdown-files \
  --output=/path/to/pdf-output \
  --generator=dompdf \
  --format=A4 \
  --orientation=landscape
```

#### Help

```bash
php php-bin/cli.php help
```

**Available CLI arguments:**

| Argument | Description |
|----------|-------------|
| `--input=PATH` | Input Markdown file or directory path |
| `--output=PATH` | Output PDF file or directory path |
| `--generator=TYPE` | Engine type (`dompdf` or `wkhtmltopdf`, default: `dompdf`) |
| `--format=FORMAT` | Page format (`A4`, `Letter`, `Legal`, etc.; default: `A4`) |
| `--orientation=ORIENTATION` | Page orientation (`portrait` or `landscape`, default: `portrait`) |
| `--margin=MARGIN` | Page margin in millimeters (default: `20`) |
| `--binary=PATH` | Path to wkhtmltopdf binary (wkhtmltopdf engine only) |

---

### 5.2 API Mode

The API (`php-bin/api.php`) provides HTTP endpoints for web application integration.

#### Convert Markdown string to PDF

**Request:**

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

**Response (success):**

```json
{
  "success": true,
  "message": "PDF generated successfully",
  "output": "output.pdf"
}
```

**Response (failure):**

```json
{
  "success": false,
  "error": "Error message here"
}
```

#### Convert Markdown file to PDF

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

#### Batch conversion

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

**API parameter reference:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `markdown` | string | Yes* | Markdown content string (mutually exclusive with `input`) |
| `input` | string | Yes* | Path to Markdown file (mutually exclusive with `markdown`) |
| `output` | string | Yes | Output PDF file path |
| `batch` | bool | No | Enable batch mode (`true` / `false`) |
| `input_dir` | string | If batch | Input directory for batch conversion |
| `output_dir` | string | If batch | Output directory for batch conversion |
| `options` | object | No | Configuration options (see below) |

---

### 5.3 Include Mode

Include mode lets you use the library directly in your PHP code for deep integration.

#### Convert Markdown string to PDF

```php
<?php
require_once 'php-bin/include.php';

// Basic usage
\GAConvert\ExportPDF\markdown_to_pdf('# Hello World', 'output.pdf');

// With options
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

#### Convert Markdown file to PDF

```php
<?php
require_once 'php-bin/include.php';

// Basic usage
\GAConvert\ExportPDF\markdown_file_to_pdf('input.md', 'output.pdf');

// With wkhtmltopdf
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

#### Batch conversion

```php
<?php
require_once 'php-bin/include.php';

// Basic usage
\GAConvert\ExportPDF\batch_markdown_to_pdf('/path/to/markdown-files', '/path/to/pdf-output');

// With options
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

#### Check engine availability

```php
<?php
require_once 'php-bin/include.php';

$support = \GAConvert\ExportPDF\check_pdf_generator_support();

print_r($support);
// Example output:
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

## 6. Configuration Options

### Available Functions (Include Mode)

| Function | Description |
|----------|-------------|
| `markdown_to_pdf($markdown, $outputPath, $options = [])` | Convert Markdown string to PDF |
| `markdown_file_to_pdf($inputPath, $outputPath, $options = [])` | Convert Markdown file to PDF |
| `batch_markdown_to_pdf($inputDir, $outputDir, $options = [])` | Batch convert Markdown files to PDF |
| `check_pdf_generator_support()` | Check available PDF generators on the system |

### Options Reference

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `generator` | string | `'dompdf'` | PDF engine (`dompdf` or `wkhtmltopdf`) |
| `format` | string | `'A4'` | Page size (`A4`, `Letter`, `Legal`, etc.) |
| `orientation` | string | `'portrait'` | Page orientation (`portrait` or `landscape`) |
| `margin` | int | `20` | Page margin in millimeters |
| `title` | string | `''` | Document title |
| `binary` | string | `''` | Path to wkhtmltopdf binary (wkhtmltopdf engine only) |

### System Configuration

The file `system/system.php` (copied from `system/system.dev.php`) defines the following constants:

| Constant | Description |
|----------|-------------|
| `GA_PATH` | Project root path |
| `GA_CACHE_DIR` | Cache directory path |
| `GA_BIN_DIR` | Application binary directory |
| `GA_CORE_DIR` | Core class directory |
| `GA_COMPOSER_DIR` | Composer vendor directory |
| `GA_UTILS_DIR` | Utilities directory |
| `GA_PLUGINS_DIR` | Plugins directory |
| `GA_3RDPARTY_DIR` | Third-party tools directory |
| `GA_WEBNAME` | Application name |
| `GA_DEBUG_LEVEL` | Log debug level (1 = errors only, 2 = warnings, 3 = verbose) |
| `GA_CONVERT_VER` | Project semantic version (see [VERSION](VERSION)) |
| `EBF_VER` | Underlying framework version (internal) |

---

## 7. FAQ & Troubleshooting

### Chinese characters display as boxes?

- **Dompdf**: Chinese support is generally automatic. If characters appear as boxes, verify that `cache/fonts/` is writable and that a CJK font (e.g., `simhei.ttf`) is available in `assets/fonts/`.
- **wkhtmltopdf**: Uses system fonts automatically. No additional configuration is typically needed.

### Images are not showing in the PDF?

- Verify that image paths are correct (relative and absolute paths are both supported)
- Check that the source image files exist
- External images are automatically converted to base64 data URIs (up to 5MB limit)

### wkhtmltopdf fails on Linux with "cannot connect to X server"?

This error occurs on headless servers without a display server. Install Xvfb:

```bash
# CentOS / RHEL
sudo yum install -y xorg-x11-server-Xvfb

# Ubuntu / Debian
sudo apt-get install -y xvfb
```

The system will automatically detect `xvfb-run` and use it when available.

### Will output files be overwritten?

No. The system automatically renames output files to avoid overwriting:
- `file.pdf` exists → generates `file(1).pdf`
- `file(1).pdf` exists → generates `file(2).pdf`
- And so on.

### How do I view detailed logs?

Log files are stored at: `cache/pdf-converter-YYYY-MM-DD.log`

The verbosity is controlled by the `GA_DEBUG_LEVEL` setting in `system/system.php`:
- Level 1: Fatal errors and conversion failures only
- Level 2: Warnings + Level 1
- Level 3: All conversion information + Levels 1 & 2

### PHP extensions mbstring / gd are missing?

Both `mbstring` and `gd` are required. Install them:

```bash
# Ubuntu / Debian
sudo apt-get install -y php-mbstring php-gd

# CentOS / RHEL
sudo yum install -y php-mbstring php-gd

# macOS (Homebrew)
brew install php-mbstring php-gd
```

Restart your web server / PHP-FPM after installation.

---

## 8. License

This project is open-source software. Please refer to the [LICENSE](LICENSE) file for details.

---

*Made with ❤️ by adam ([tiger-sprite/markdown-convert-sprite](https://github.com/tiger-sprite/markdown-convert-sprite))*
