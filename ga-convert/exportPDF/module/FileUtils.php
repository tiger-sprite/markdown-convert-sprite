<?php
/**
 * FileUtils.php
 *
 * File operation utility class
 */

namespace GAConvert\ExportPDF\module;

class FileUtils 
{
    /**
     * Smart file renaming similar to Windows-style renaming
     * Appends (1), (2), etc. if the file already exists
     *
     * @param string $filePath Original file path
     * @return string New non-conflicting file path
     */
    public static function getUniqueFilePath(string $filePath): string 
    {
        if (!file_exists($filePath)) {
            return $filePath;
        }
        
        $pathInfo = pathinfo($filePath);
        $directory = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
        
        $counter = 1;
        $newFilePath = '';
        
        do {
            $newFilePath = $directory . '/' . $filename . "($counter)" . $extension;
            $counter++;
        } while (file_exists($newFilePath));
        
        return $newFilePath;
    }
    
    /**
     * Check if a directory is writable, attempt to create it if it does not exist
     *
     * @param string $directory Directory path
     * @return array Result ['success' => bool, 'message' => string, 'path' => string]
     */
    public static function ensureWritableDirectory(string $directory): array 
    {
        // If the directory does not exist, try to create it
        if (!is_dir($directory)) {
            if (!@mkdir($directory, 0755, true)) {
                return [
                    'success' => false,
                    'message' => "无法创建目录: {$directory}，请检查权限",
                    'path' => $directory
                ];
            }
        }
        
        // Check if the directory is writable
        if (!is_writable($directory)) {
            return [
                'success' => false,
                'message' => "目录不可写: {$directory}，请检查权限",
                'path' => $directory
            ];
        }
        
        return [
            'success' => true,
            'message' => "目录可用",
            'path' => $directory
        ];
    }
    
    /**
     * Ensure the output file path is valid and the directory is writable
     *
     * @param string $outputPath Output file path
     * @return array Result ['success' => bool, 'message' => string, 'path' => string]
     */
    public static function validateOutputPath(string $outputPath): array 
    {
        $directory = dirname($outputPath);
        
        // Check if the directory is writable
        $dirResult = self::ensureWritableDirectory($directory);
        if (!$dirResult['success']) {
            return $dirResult;
        }
        
        // Check if the file already exists; rename if so
        if (file_exists($outputPath)) {
            $newPath = self::getUniqueFilePath($outputPath);
            return [
                'success' => true,
                'message' => "文件已存在，自动重命名为: " . basename($newPath),
                'path' => $newPath
            ];
        }
        
        return [
            'success' => true,
            'message' => "输出路径有效",
            'path' => $outputPath
        ];
    }
}
