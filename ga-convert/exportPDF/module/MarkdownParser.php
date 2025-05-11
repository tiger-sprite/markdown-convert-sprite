<?php
/**
 * MarkdownParser.php
 * 
 * 使用 cebe/markdown 将 Markdown 转换为 HTML
 */

namespace GAConvert\ExportPDF\module;

use cebe\markdown\GithubMarkdown;

class MarkdownParser
{
    /**
     * @var GithubMarkdown Markdown 解析器
     */
    private $parser;

    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->parser = new GithubMarkdown();
        $this->parser->html5 = true;
        $this->parser->keepListStartNumber = true;
        $this->parser->enableNewlines = true;
    }

    /**
     * 解析 Markdown 为 HTML
     * 
     * @param string $markdown Markdown 内容
     * @return array 包含 HTML 和标题的数组
     */
    public function parse(string $markdown): array
    {
        if (empty($markdown)) {
            return [
                'html' => '',
                'title' => 'Markdown Document'
            ];
        }

        // 提取 front matter
        $result = $this->extractFrontMatter($markdown);
        
        // 转换 Markdown 为 HTML
        $html = $this->parser->parse($result['content']);
        
        // 识别并处理目录结构代码块
        $html = $this->processDirectoryStructureCodeBlocks($html);
        
        return [
            'html' => $html,
            'title' => $result['title'] ?: 'Markdown Document'
        ];
    }
    
    /**
     * 处理 HTML 中的目录结构代码块
     * 
     * @param string $html 生成的HTML内容
     * @return string 处理后的HTML
     */
    private function processDirectoryStructureCodeBlocks(string $html): string
    {
        // 查找所有代码块，正则表达式匹配HTML代码块
        return preg_replace_callback('/<pre><code(?:\s+class="[^"]*")?>(.+?)<\/code><\/pre>/s', function($matches) {
            $codeContent = html_entity_decode($matches[1]);
            
            // 检测是否是目录结构
            if ($this->isDirectoryStructure($codeContent)) {
                // 为目录结构代码块添加特殊的类
                return '<pre><code class="language-directory-structure">' . 
                    htmlspecialchars($codeContent, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . 
                    '</code></pre>';
            }
            
            // 保持原始代码块不变
            return $matches[0];
        }, $html);
    }
    
    /**
     * 检测代码块是否为目录结构
     * 
     * @param string $content 代码块内容
     * @return bool 是否是目录结构
     */
    private function isDirectoryStructure(string $content): bool
    {
        // 目录结构的典型模式
        $patterns = [
            '/^\|[-─]/', // |-- 或 |─ 开头
            '/^[├└][-─]/', // ├─ 或 └─ 开头
            '/^(\s*)[│┃]/', // │ 或 ┃ 字符
            '/^(\s*)[+\-|]--/', // +-- 或 --- 或 |-- 开头
            '/tree\s+/', // tree命令输出
        ];
        
        $lines = explode("\n", $content);
        $structureLineCount = 0;
        
        foreach ($lines as $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $structureLineCount++;
                    break; // 找到一个匹配就跳到下一行
                }
            }
        }
        
        // 如果超过30%的行匹配目录结构模式，则认为是目录结构
        return ($structureLineCount > 0) && ($structureLineCount / count($lines) > 0.3);
    }

    /**
     * 从 Markdown 中提取 front matter
     * 
     * @param string $markdown Markdown 内容
     * @return array 包含处理后的内容和标题的数组
     */
    private function extractFrontMatter(string $markdown): array
    {
        $content = $markdown;
        $title = null;

        // YAML front matter
        if (preg_match('/^---\s*\n([\s\S]+?)\n---\s*\n/', $markdown, $matches)) {
            $yaml = $matches[1];
            $content = preg_replace('/^---\s*\n[\s\S]+?\n---\s*\n/', '', $markdown);
            
            // 提取标题
            if (preg_match('/title:\s*[\'"]?(.*?)[\'"]?\s*(\n|$)/', $yaml, $titleMatches)) {
                $title = $titleMatches[1];
            }
        }
        // TOML front matter
        elseif (preg_match('/^\+\+\+\s*\n([\s\S]+?)\n\+\+\+\s*\n/', $markdown, $matches)) {
            $toml = $matches[1];
            $content = preg_replace('/^\+\+\+\s*\n[\s\S]+?\n\+\+\+\s*\n/', '', $markdown);
            
            // 提取标题
            if (preg_match('/title\s*=\s*[\'"`]?(.*?)[\'"`]?\s*(\n|$)/', $toml, $titleMatches)) {
                $title = $titleMatches[1];
            }
        }
        // 尝试从第一个标题提取标题
        elseif (preg_match('/^#\s+(.*?)(\n|$)/', $markdown, $matches)) {
            $title = $matches[1];
        }

        return [
            'content' => $content,
            'title' => $title
        ];
    }
}
