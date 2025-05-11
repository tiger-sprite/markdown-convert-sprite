<?php
/**
 * FileUtils.php
 *
 * 文件操作工具类
 */

namespace GAConvert\ExportPDF\module;

class FileUtils 
{
    /**
     * 智能重命名文件，类似Windows的重命名方式
     * 如果文件已存在，会自动追加 (1), (2) 等
     *
     * @param string $filePath 原始文件路径
     * @return string 新的不冲突的文件路径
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
     * 检查目录是否可写，如果不存在则尝试创建
     *
     * @param string $directory 目录路径
     * @return array 结果 ['success' => bool, 'message' => string, 'path' => string]
     */
    public static function ensureWritableDirectory(string $directory): array 
    {
        // 如果目录不存在，尝试创建
        if (!is_dir($directory)) {
            if (!@mkdir($directory, 0755, true)) {
                return [
                    'success' => false,
                    'message' => "无法创建目录: {$directory}，请检查权限",
                    'path' => $directory
                ];
            }
        }
        
        // 检查目录是否可写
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
     * 确保输出文件的路径有效，目录可写
     *
     * @param string $outputPath 输出文件路径
     * @return array 结果 ['success' => bool, 'message' => string, 'path' => string]
     */
    public static function validateOutputPath(string $outputPath): array 
    {
        $directory = dirname($outputPath);
        
        // 检查目录是否可写
        $dirResult = self::ensureWritableDirectory($directory);
        if (!$dirResult['success']) {
            return $dirResult;
        }
        
        // 检查文件是否已存在，如果存在则重命名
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