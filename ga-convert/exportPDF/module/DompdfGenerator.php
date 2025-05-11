<?php
/**
 * DompdfGenerator.php
 *
 * 使用 Dompdf 将 HTML 转换为 PDF（纯 PHP 实现）
 */

namespace GAConvert\ExportPDF\module;

class DompdfGenerator extends AbstractPDFGenerator
{
    /**
     * @var \Dompdf\Dompdf Dompdf 实例
     */
    private $dompdf;

    /**
     * @var \Dompdf\Options Dompdf 选项
     */
    private $dompdfOptions;
    
    /**
     * @var string 使用的中文字体
     */
    private $usedChineseFont = null;

    /**
     * 构造函数
     *
     * @param array $options 配置选项
     */
    public function __construct(array $options = [])
    {
        // 对于Dompdf生成器，始终启用简化模式，放弃嵌入字体功能
        $options['simplified_mode'] = true;
        
        parent::__construct($options);

        // 检查 Dompdf 是否可用
        if ($this->isSupported()) {
            $this->initDompdf();
        }
    }

    /**
     * 从 HTML 生成 PDF
     *
     * @param array $data 包含 html, title, outputPath 的数组
     * @return bool|string 成功时返回 true 或 PDF 内容，失败时返回 false
     */
    public function generatePDF(array $data)
    {
        if (!$this->isSupported()) {
            return false;
        }

        if (!isset($data['html'])) {
            return false;
        }

        try {
            // 设置最大执行时间避免超时
            $originalTimeout = ini_get('max_execution_time');
            set_time_limit(300); // 设置为5分钟
            
            // 准备 HTML，处理中文字体
            $html = $this->prepareHtml(
                $data['html'],
                $data['title'] ?? $this->options['title']
            );
            
            // 强制指定文档编码
            if (strpos($html, '<meta charset') === false && strpos($html, 'Content-Type') === false) {
                $html = preg_replace('/<head>/i', '<head><meta charset="UTF-8">', $html);
            }
            
            // 使用简化版的字体样式（不嵌入字体）
            $html = $this->addSimplifiedChineseFontStyles($html);

            // 加载 HTML，确保正确的编码
            $this->dompdf->loadHtml($html, 'UTF-8');

            // 设置纸张大小和方向
            $this->dompdf->setPaper($this->options['format'], $this->options['orientation']);
            
            // 渲染 PDF
            $this->dompdf->render();
            
            // 恢复原始超时设置
            set_time_limit($originalTimeout);

            // 输出 PDF
            if (isset($data['outputPath'])) {
                // 将相对路径转换为绝对路径
                $outputPath = $this->getAbsolutePath($data['outputPath']);
                
                // 确保目录存在
                $outputDir = dirname($outputPath);
                if (!is_dir($outputDir)) {
                    if (!mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
                        throw new \RuntimeException("无法创建目录: " . $outputDir);
                    }
                }
                
                // 保存到文件
                $pdfContent = $this->dompdf->output();
                $bytes = file_put_contents($outputPath, $pdfContent);
                
                if ($bytes === false) {
                    throw new \RuntimeException("无法写入文件: " . $outputPath);
                }
                
                return true;
            } else {
                // 返回 PDF 内容
                return $this->dompdf->output();
            }
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 将相对路径转换为绝对路径
     * 
     * @param string $path 输入路径
     * @return string 绝对路径
     */
    private function getAbsolutePath(string $path): string
    {
        $path = $this->fixPath($path);
        
        // 如果已经是绝对路径，直接返回
        if ($this->isAbsolutePath($path)) {
            return $path;
        }
        
        // 获取当前工作目录
        $cwd = getcwd();
        if ($cwd === false) {
            $cwd = dirname(dirname(dirname(__DIR__)));
        }
        
        // 组合路径，但避免在Windows系统上重复驱动器号
        if (DIRECTORY_SEPARATOR === '\\' && preg_match('/^[A-Z]:/i', $cwd) && !preg_match('/^[A-Z]:/i', $path)) {
            // Windows下处理相对路径，确保不重复添加驱动器
            $absolutePath = $cwd . DIRECTORY_SEPARATOR . $path;
        } else {
            $absolutePath = $path;
        }
        
        return $absolutePath;
    }
    
    /**
     * 判断路径是否为绝对路径
     * 
     * @param string $path 路径
     * @return bool 是否为绝对路径
     */
    private function isAbsolutePath(string $path): bool
    {
        // Windows路径判断
        if (DIRECTORY_SEPARATOR === '\\') {
            return (strlen($path) > 1 && preg_match('/^[A-Z]:/i', $path)) || substr($path, 0, 2) === '\\\\';
        }
        
        // Unix路径判断
        return $path[0] === '/';
    }
    
    /**
     * 规范化路径
     * 
     * @param string $path 路径
     * @return string 规范化后的路径
     */
    private function normalizePath(string $path): string
    {
        // 替换所有反斜杠为正斜杠
        $path = str_replace('\\', '/', $path);
        
        // 分割路径
        $parts = explode('/', $path);
        $absolutes = [];
        
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            
            if ($part === '..') {
                array_pop($absolutes);
            } else {
                $absolutes[] = $part;
            }
        }
        
        // 重新组合路径
        $path = implode('/', $absolutes);
        
        // 添加驱动器前缀（Windows）
        if (preg_match('/^[A-Z]:(.*)/', $parts[0], $matches)) {
            $path = $parts[0] . '/' . $path;
        } else if (substr($path, 0, 2) === '//') {
            // UNC路径
            $path = '//' . $path;
        } else if ($path[0] !== '/') {
            // 添加根路径标识
            $path = '/' . $path;
        }
        
        // 转换回系统分隔符
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);
        
        return $path;
    }

    /**
     * 添加中文字体样式到HTML
     *
     * @param string $html 原始HTML
     * @return string 处理后的HTML
     */
    private function addChineseFontStyles(string $html): string
    {
        if (!$this->usedChineseFont) {
            return $html;
        }
        
        try {
            $fontPath = $this->getRegisteredFontPath();
            if (empty($fontPath) || !file_exists($fontPath)) {
                return $html;
            }
            
            $fontContent = file_get_contents($fontPath);
            if (!$fontContent) {
                // 如果无法嵌入字体，至少添加字体族声明
                $fontStyle = "<style>
                    body, p, div, span, h1, h2, h3, h4, h5, h6, table, td, th, ul, ol, li, dl, dt, dd, pre, code, blockquote {
                        font-family: '{$this->usedChineseFont}', 'DejaVu Sans', sans-serif !important;
                    }
                </style>";
            } else {
                // 在<head>中添加全局中文字体样式
                $fontStyle = "<style>
                    @font-face {
                        font-family: '{$this->usedChineseFont}';
                        src: url('data:font/truetype;base64," . base64_encode($fontContent) . "') format('truetype');
                        font-weight: normal;
                        font-style: normal;
                    }
                    body, p, div, span, h1, h2, h3, h4, h5, h6, table, td, th, ul, ol, li, dl, dt, dd, pre, code, blockquote {
                        font-family: '{$this->usedChineseFont}', 'DejaVu Sans', sans-serif !important;
                    }
                </style>";
            }
            
            // 插入到HTML的head部分
            if (strpos($html, '</head>') !== false) {
                $html = str_replace('</head>', $fontStyle . '</head>', $html);
            } else {
                // 如果没有</head>标签，尝试在开头添加完整的head标签
                if (strpos($html, '<html') !== false && strpos($html, '<head>') === false) {
                    $html = preg_replace('/(<html[^>]*>)/i', '$1<head>' . $fontStyle . '</head>', $html);
                } else {
                    // 如果没有html标签，添加基本HTML结构
                    $html = "<!DOCTYPE html><html><head><meta charset=\"UTF-8\">" . $fontStyle . "</head><body>" . $html . "</body></html>";
                }
            }
            
            return $html;
        } catch (\Exception $e) {
            return $html; // 出错时返回原始HTML
        }
    }

    /**
     * 获取已注册字体的完整路径
     * 
     * @return string 字体文件路径
     */
    private function getRegisteredFontPath(): string
    {
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);
        
        // 根据已注册字体查找对应的字体文件
        $fontFiles = [
            'simhei' => 'simhei.ttf',
            'msyh' => 'msyh.ttf',
            'simsun' => 'simsun.ttc',
            'simkai' => 'simkai.ttf',
            'stheiti' => 'STHeiti-Light.ttc',
            'stsong' => 'STSong.ttf',
            'notosans' => 'NotoSansCJKsc-Regular.otf',
            'sourcehansans' => 'SourceHanSansCN-Regular.otf',
            'PingFang' => 'PingFang Regular.ttf'
        ];
        
        $fontFile = $fontFiles[$this->usedChineseFont] ?? 'simhei.ttf';
        $fontPath = $this->fixPath($fontDir . DIRECTORY_SEPARATOR . $fontFile);
        
        return file_exists($fontPath) ? $fontPath : '';
    }

    /**
     * 检查环境是否支持 Dompdf
     *
     * @return bool 环境是否支持
     */
    public function isSupported(): bool
    {
        return class_exists('\\Dompdf\\Dompdf');
    }

    /**
     * 初始化 Dompdf
     */
    private function initDompdf(): void
    {
        try {
            // 创建 Dompdf 选项
            $this->dompdfOptions = new \Dompdf\Options();
            $this->dompdfOptions->set('isHtml5ParserEnabled', true);
            $this->dompdfOptions->set('isPhpEnabled', false);
            $this->dompdfOptions->set('isRemoteEnabled', true);
            
            // 启用UTF-8支持
            $this->dompdfOptions->set('defaultMediaType', 'screen');
            $this->dompdfOptions->set('isFontSubsettingEnabled', true);
            $this->dompdfOptions->set('tempDir', sys_get_temp_dir());
            $this->dompdfOptions->set('chroot', '');
            
            // 尝试增加内存限制到512M (可能会受到服务器配置限制)
            ini_set('memory_limit', '512M');

            // 设置字体目录
            $fontDir = $this->options['font_dir'] ?? dirname(dirname(dirname(__DIR__))) . '/assets/fonts';
            $fontDir = $this->fixPath($fontDir);
            if (!is_dir($fontDir)) {
                mkdir($fontDir, 0755, true);
            }
            $this->dompdfOptions->setFontDir($fontDir);

            // 设置字体缓存目录
            $fontCache = $this->options['font_cache'] ?? $fontDir . '/cache';
            $fontCache = $this->fixPath($fontCache);
            if (!is_dir($fontCache)) {
                mkdir($fontCache, 0755, true);
            }
            $this->dompdfOptions->setFontCache($fontCache);
            
            // 创建 Dompdf 实例
            $this->dompdf = new \Dompdf\Dompdf($this->dompdfOptions);

            // 注册字体
            $this->registerFonts();
            
            // 设置默认字体，优先使用成功注册的中文字体
            if ($this->usedChineseFont) {
                $this->dompdfOptions->set('defaultFont', $this->usedChineseFont);
            } else {
                // 如果没找到中文字体，使用默认
                $this->dompdfOptions->set('defaultFont', 'DejaVu Sans');
            }
            
            // 设置自定义选项
            if (isset($this->options['dompdf_options']) && is_array($this->options['dompdf_options'])) {
                foreach ($this->options['dompdf_options'] as $key => $value) {
                    $this->dompdfOptions->set($key, $value);
                }
            }
        } catch (\Exception $e) {
            // 捕获异常但不记录日志
        }
    }

    /**
     * 注册字体
     */
    private function registerFonts(): void
    {
        // 获取字体目录
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);
        
        // 设置字体优先顺序
        $priorityFonts = [
            'simhei.ttf' => 'simhei',
            'msyh.ttf' => 'msyh',
            'SourceHanSansCN-Regular.otf' => 'sourcehansans',
            'simsun.ttc' => 'simsun',
            'simkai.ttf' => 'simkai',
            'PingFang Regular.ttf' => 'PingFang'
        ];
        
        // 尝试注册字体目录中的字体
        $basePath = dirname(dirname(dirname(__DIR__)));
        $fontsPath = $this->fixPath($basePath . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'fonts');
        
        // 首先尝试注册字体目录中的字体
        foreach ($priorityFonts as $fontFile => $fontFamily) {
            // 检查可能的子目录
            $possiblePaths = [
                $fontsPath . DIRECTORY_SEPARATOR . $fontFile,
                $fontsPath . DIRECTORY_SEPARATOR . 'base' . DIRECTORY_SEPARATOR . $fontFile,
                $fontsPath . DIRECTORY_SEPARATOR . strtolower($fontFamily) . DIRECTORY_SEPARATOR . $fontFile
            ];
            
            foreach ($possiblePaths as $globalFontPath) {
                $globalFontPath = $this->fixPath($globalFontPath);
                if (file_exists($globalFontPath)) {
                    // 复制字体到dompdf字体目录
                    $destinationFile = $this->fixPath($fontDir . DIRECTORY_SEPARATOR . $fontFile);
                    
                    if (!file_exists($destinationFile)) {
                        if (@copy($globalFontPath, $destinationFile)) {
                            // 成功复制字体
                        } else {
                            continue;
                        }
                    }
                    
                    // 注册字体
                    if ($this->registerFont($fontFamily, $fontFile, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        return; // 成功注册就返回
                    }
                }
            }
        }
        
        // 如果内部字体都不可用，尝试系统字体
        if (!$this->usedChineseFont) {
            $this->findAndRegisterSystemFonts();
        }
    }
    
    /**
     * 查找并注册系统字体
     */
    private function findAndRegisterSystemFonts(): void
    {
        // 获取字体目录
        $fontDir = $this->dompdfOptions->getFontDir();
        if (is_array($fontDir)) {
            $fontDir = $fontDir[0];
        }
        $fontDir = $this->fixPath($fontDir);
        
        // 尝试从系统字体目录复制中文字体
        $systemFontDirs = [
            'C:' . DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'Windows' . DIRECTORY_SEPARATOR . 'Fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'usr' . DIRECTORY_SEPARATOR . 'local' . DIRECTORY_SEPARATOR . 'share' . DIRECTORY_SEPARATOR . 'fonts',
            DIRECTORY_SEPARATOR . 'Library' . DIRECTORY_SEPARATOR . 'Fonts'
        ];

        $chineseFonts = [
            'msyh.ttf' => 'msyh', // 微软雅黑
            'simhei.ttf' => 'simhei', // 黑体
            'simsun.ttc' => 'simsun', // 宋体
            'simkai.ttf' => 'simkai', // 楷体
            'STHeiti-Light.ttc' => 'stheiti', // 苹果黑体
            'STSong.ttf' => 'stsong', // 苹果宋体
            'NotoSansCJKsc-Regular.otf' => 'notosans', // Noto Sans CJK
            'SourceHanSansCN-Regular.otf' => 'sourcehansans' // Source Han Sans
        ];

        foreach ($systemFontDirs as $systemFontDir) {
            $systemFontDir = $this->fixPath($systemFontDir);
            if (!is_dir($systemFontDir)) {
                continue;
            }

            foreach ($chineseFonts as $fontFile => $fontFamily) {
                $fontPath = $this->fixPath($systemFontDir . DIRECTORY_SEPARATOR . $fontFile);
                $destinationFile = $this->fixPath($fontDir . DIRECTORY_SEPARATOR . $fontFile);
                
                if (file_exists($fontPath)) {
                    // 复制字体文件到字体目录
                    if (!file_exists($destinationFile)) {
                        if (@copy($fontPath, $destinationFile)) {
                            // 成功复制字体
                        } else {
                            continue;
                        }
                    }
                    
                    // 注册字体
                    if ($this->registerFont($fontFamily, $fontFile, $fontDir)) {
                        $this->usedChineseFont = $fontFamily;
                        return; // 成功注册一个字体就返回
                    }
                }
            }
        }
    }
    
    /**
     * 注册字体到Dompdf
     * 
     * @param string $fontFamily 字体名称
     * @param string $fontFile 字体文件名
     * @param string $fontDir 字体目录
     * @return bool 是否成功注册
     */
    private function registerFont(string $fontFamily, string $fontFile, string $fontDir): bool
    {
        try {
            $fontDir = $this->fixPath($fontDir);
            $fontPath = $this->fixPath($fontDir . DIRECTORY_SEPARATOR . $fontFile);
            
            if (!file_exists($fontPath)) {
                return false;
            }
            
            // 使用fontlib注册字体
            if (class_exists('\\Dompdf\\FontMetrics')) {
                $fontMetrics = new \Dompdf\FontMetrics($this->dompdf->getCanvas(), $this->dompdfOptions);
                
                // 注册各种风格以确保全面支持
                $styles = [
                    ['family' => $fontFamily, 'style' => 'normal', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold', 'weight' => 'bold'],
                    ['family' => $fontFamily, 'style' => 'italic', 'weight' => 'normal'],
                    ['family' => $fontFamily, 'style' => 'bold_italic', 'weight' => 'bold']
                ];
                
                foreach ($styles as $style) {
                    $fontMetrics->registerFont($style, $fontPath);
                }
                
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 添加简化版的中文字体样式（不嵌入字体，仅声明字体族）
     * 
     * @param string $html 原始HTML
     * @return string 处理后的HTML
     */
    private function addSimplifiedChineseFontStyles(string $html): string
    {
        // 使用通用中文字体族，不嵌入字体
        $fontStyle = "<style>
            body, p, div, span, h1, h2, h3, h4, h5, h6, table, td, th, ul, ol, li, dl, dt, dd, pre, code, blockquote {
                font-family: 'Microsoft YaHei', 'SimHei', 'SimSun', 'NSimSun', 'FangSong', 'STFangsong', 
                             'STSong', 'STHeiti', 'STKaiti', 'Arial Unicode MS', 'PingFang SC', 
                             sans-serif !important;
            }
        </style>";
        
        // 插入到HTML的head部分
        if (strpos($html, '</head>') !== false) {
            $html = str_replace('</head>', $fontStyle . '</head>', $html);
        } else {
            // 如果没有</head>标签，尝试在开头添加完整的head标签
            if (strpos($html, '<html') !== false && strpos($html, '<head>') === false) {
                $html = preg_replace('/(<html[^>]*>)/i', '$1<head>' . $fontStyle . '</head>', $html);
            } else {
                // 如果没有html标签，添加基本HTML结构
                $html = "<!DOCTYPE html><html><head><meta charset=\"UTF-8\">" . $fontStyle . "</head><body>" . $html . "</body></html>";
            }
        }
        
        return $html;
    }

    /**
     * 修复路径，确保路径格式正确并适用于当前平台
     * 
     * @param string $path 需要修复的路径
     * @return string 修复后的路径
     */
    private function fixPath(string $path): string 
    {
        // 统一替换所有正斜杠为当前系统的目录分隔符
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);
        
        // 在Windows系统上修复驱动器字母问题
        if (DIRECTORY_SEPARATOR === '\\') {
            // 修复缺少冒号的Windows驱动器字母格式 (比如 F\path 变成 F:\path)
            if (preg_match('/^([A-Za-z])\\\\/', $path) && strpos($path, ':') === false) {
                $path = substr($path, 0, 1) . ':' . substr($path, 1);
            }
            
            // 确保路径使用正确的目录分隔符
            $path = str_replace('/', '\\', $path);
        }
        
        return $path;
    }
}
