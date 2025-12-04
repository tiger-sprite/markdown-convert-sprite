<?php

// 简单测试：直接用 php-font-lib 解析 assets/fonts/simhei.ttf

require_once __DIR__ . '/../system/system.php';
require_once GA_COMPOSER_DIR . 'autoload.php';

use FontLib\Font;
use Dompdf\Helpers;

$fontPath = GA_PATH . 'assets' . DIRECTORY_SEPARATOR . 'fonts' . DIRECTORY_SEPARATOR . 'simhei.ttf';

echo "[test_fontlib] 字体路径: {$fontPath}\n";
echo "[test_fontlib] 文件存在: " . (file_exists($fontPath) ? 'YES' : 'NO') . "\n";

if (!file_exists($fontPath)) {
    exit(1);
}

try {
    // 先测试 Dompdf 的 Helpers::getFileContent
    [$content] = Helpers::getFileContent($fontPath);
    echo "[test_fontlib] Helpers::getFileContent 长度: " . ($content === null ? 'NULL' : strlen($content)) . "\n";

    $font = Font::load($fontPath);
    if (!$font) {
        echo "[test_fontlib] Font::load 返回 false\n";
        exit(1);
    }

    $font->parse();
    echo "[test_fontlib] 解析成功, Font type: " . $font->getFontType() . "\n";
} catch (\Throwable $e) {
    echo "[test_fontlib] 解析异常: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
