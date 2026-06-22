# Contributing to Markdown Convert Sprite

Thank you for considering contributing to this project! We welcome contributions of all kinds — bug reports, feature suggestions, documentation improvements, and pull requests.

## Table of Contents

- [Code of Conduct](#code-of-conduct)
- [Getting Started](#getting-started)
- [How to Contribute](#how-to-contribute)
  - [Reporting Bugs](#reporting-bugs)
  - [Suggesting Features](#suggesting-features)
  - [Submitting Pull Requests](#submitting-pull-requests)
- [Development Setup](#development-setup)
- [Coding Guidelines](#coding-guidelines)
- [Commit Messages](#commit-messages)

## Code of Conduct

This project is governed by the [Contributor Covenant](CODE_OF_CONDUCT.md). By participating, you agree to uphold its terms. Please report unacceptable behavior to the project maintainers.

## Getting Started

1. Fork the repository.
2. Clone your fork:
   ```bash
   git clone https://github.com/tiger-sprite/markdown-convert-sprite.git
   ```
3. Set up the development environment (see [Development Setup](#development-setup)).
4. Create a branch for your changes:
   ```bash
   git checkout -b b-YYYY.MM.DD-your-feature
   ```

## How to Contribute

### Reporting Bugs

Before submitting a bug report:

- Check the [README](README.md) FAQ section for common issues.
- Search the [issue tracker](https://github.com/tiger-sprite/markdown-convert-sprite/issues) to see if the bug has already been reported.

When filing a bug report, please include:

- A clear and descriptive title.
- Steps to reproduce the issue.
- Expected behavior vs. actual behavior.
- Environment details (PHP version, OS, PDF engine used).
- Sample Markdown input (if applicable).
- Relevant log output from `cache/pdf-converter-*.log`.

### Suggesting Features

Feature suggestions are welcome! Please provide:

- A clear description of the feature.
- The use case or problem it solves.
- Any examples of how you envision it working.

### Submitting Pull Requests

1. Ensure your fork is up to date with the upstream repository.
2. Create a feature branch following the naming convention `b-YYYY.MM.DD-short-description`.
3. Make your changes, following the [coding guidelines](#coding-guidelines).
4. Test your changes thoroughly.
5. Commit and push to your fork.
6. Open a Pull Request against the main branch.

## Development Setup

### Prerequisites

- PHP 7.2 or later
- Composer
- PHP extensions: `mbstring`, `gd`, `dom`, `xml`
- (Optional) wkhtmltopdf binary for testing the wkhtmltopdf generator
- (Optional) Xvfb on Linux for headless wkhtmltopdf testing

### Setup Steps

```bash
# 1. Copy configuration template
cp system/system.dev.php system/system.php

# 2. Install dependencies
composer install

# 3. Create cache directories
mkdir -p cache/fonts
chmod -R 777 cache/

# 4. (Optional) Place a SimHei font for CJK support
#    Copy simhei.ttf to assets/fonts/

# 5. Verify setup
php php-bin/cli.php check-support
```

### Running Tests

The project uses `cebe/markdown` test data for parser validation. Run basic sanity checks:

```bash
php -l php-bin/cli.php
php -l php-bin/api.php
php php-bin/cli.php check-support
php php-bin/cli.php convert --input=debug/2/1.md --output=/tmp/test-output.pdf
```

## Coding Guidelines

- **Language**: All code comments and documentation must be in English.
- **PSR-4 autoloading**: Namespace `GAConvert\ExportPDF\` maps to `ga-convert/exportPDF/`.
- **PHP 7.2+**: Use type hints where possible. Avoid deprecated features.
- **Error handling**: Use exceptions for error propagation; do not suppress errors silently.
- **Logging**: Use the `Logger` class for significant events; provide context arrays.
- **No hardcoded paths**: Use the constants defined in `system/system.php` (`GA_PATH`, `GA_CACHE_DIR`, etc.).

## Commit Messages

Follow conventional commit format:

```
type(scope): Brief description

Optional body explaining the motivation and context.

- Bullet points for related changes (optional)
```

**Types**: `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`, `perf`

**Examples**:
```
feat(dompdf): add font cache pre-warming for CJK characters

fix(cli): handle missing input file gracefully

docs(readme): add system configuration step to installation guide
```
