<?php
/**
 * MarkdownParser.php
 * 
 * Converts Markdown to HTML using cebe/markdown
 */

namespace GAConvert\ExportPDF\module;

use cebe\markdown\GithubMarkdown;

class MarkdownParser
{
    /**
     * @var GithubMarkdown Markdown parser
     */
    private $parser;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->parser = new GithubMarkdown();
        $this->parser->html5 = true;
        $this->parser->keepListStartNumber = true;
        $this->parser->enableNewlines = true;
    }

    /**
     * Parse Markdown to HTML
     * 
     * @param string $markdown Markdown content
     * @return array Array containing HTML and title
     */
    public function parse(string $markdown): array
    {
        if (empty($markdown)) {
            return [
                'html' => '',
                'title' => 'Markdown Document'
            ];
        }

        // Extract front matter
        $result = $this->extractFrontMatter($markdown);
        
        // Convert Markdown to HTML
        $html = $this->parser->parse($result['content']);
        
        // Detect and process directory structure code blocks
        $html = $this->processDirectoryStructureCodeBlocks($html);
        
        return [
            'html' => $html,
            'title' => $result['title'] ?: 'Markdown Document'
        ];
    }
    
    /**
     * Process directory structure code blocks in HTML
     * 
     * @param string $html Generated HTML content
     * @return string Processed HTML
     */
    private function processDirectoryStructureCodeBlocks(string $html): string
    {
        // Find all code blocks using a regex to match HTML code blocks
        return preg_replace_callback('/<pre><code(?:\s+class="[^"]*")?>(.+?)<\/code><\/pre>/s', function($matches) {
            $codeContent = html_entity_decode($matches[1]);
            
            // Detect if this is a directory structure
            if ($this->isDirectoryStructure($codeContent)) {
                // Add a special class for directory structure code blocks
                return '<pre><code class="language-directory-structure">' . 
                    htmlspecialchars($codeContent, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . 
                    '</code></pre>';
            }
            
            // Keep original code block unchanged
            return $matches[0];
        }, $html);
    }
    
    /**
     * Detect if a code block is a directory structure
     * 
     * @param string $content Code block content
     * @return bool Whether it is a directory structure
     */
    private function isDirectoryStructure(string $content): bool
    {
        // Typical patterns of directory structures
        $patterns = [
            '/^\|[-─]/', // Starts with |-- or |─
            '/^[├└][-─]/', // Starts with ├─ or └─
            '/^(\s*)[│┃]/', // │ or ┃ characters
            '/^(\s*)[+\-|]--/', // Starts with +-- or --- or |--
            '/tree\s+/', // tree command output
        ];
        
        $lines = explode("\n", $content);
        $structureLineCount = 0;
        
        foreach ($lines as $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $structureLineCount++;
                    break; // Move to next line once a match is found
                }
            }
        }
        
        // If more than 30% of lines match directory structure patterns, consider it a directory structure
        return ($structureLineCount > 0) && ($structureLineCount / count($lines) > 0.3);
    }

    /**
     * Extract front matter from Markdown
     * 
     * @param string $markdown Markdown content
     * @return array Array containing processed content and title
     */
    private function extractFrontMatter(string $markdown): array
    {
        $content = $markdown;
        $title = null;

        // YAML front matter
        if (preg_match('/^---\s*\n([\s\S]+?)\n---\s*\n/', $markdown, $matches)) {
            $yaml = $matches[1];
            $content = preg_replace('/^---\s*\n[\s\S]+?\n---\s*\n/', '', $markdown);
            
            // Extract title
            if (preg_match('/title:\s*[\'"]?(.*?)[\'"]?\s*(\n|$)/', $yaml, $titleMatches)) {
                $title = $titleMatches[1];
            }
        }
        // TOML front matter
        elseif (preg_match('/^\+\+\+\s*\n([\s\S]+?)\n\+\+\+\s*\n/', $markdown, $matches)) {
            $toml = $matches[1];
            $content = preg_replace('/^\+\+\+\s*\n[\s\S]+?\n\+\+\+\s*\n/', '', $markdown);
            
            // Extract title
            if (preg_match('/title\s*=\s*[\'"`]?(.*?)[\'"`]?\s*(\n|$)/', $toml, $titleMatches)) {
                $title = $titleMatches[1];
            }
        }
        // Try to extract title from the first heading
        elseif (preg_match('/^#\s+(.*?)(\n|$)/', $markdown, $matches)) {
            $title = $matches[1];
        }

        return [
            'content' => $content,
            'title' => $title
        ];
    }
}
