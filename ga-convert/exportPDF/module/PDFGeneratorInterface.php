<?php
/**
 * PDFGeneratorInterface.php
 *
 * PDF生成器接口定义 - ExportPDF模块的核心接口
 *
 * 功能概述：
 * 定义了所有PDF生成器必须实现的标准接口，确保不同的PDF生成器
 * （如DompdfGenerator、WkhtmltopdfGenerator）具有统一的调用方式。
 *
 * 接口设计原则：
 * - 统一的方法签名和返回值格式
 * - 支持HTML和Markdown两种输入格式
 * - 提供环境兼容性检查机制
 * - 灵活的输出方式（文件保存或内容返回）
 *
 * 实现类：
 * - DompdfGenerator: 基于DOMPDF库的纯PHP实现
 * - WkhtmltopdfGenerator: 基于wkhtmltopdf的高质量渲染
 *
 * @package GAConvert\ExportPDF\module
 * @author tiger
 * @version 1.0.0
 * @since 1.0.0
 */

namespace GAConvert\ExportPDF\module;

/**
 * PDF生成器接口
 *
 * 定义了所有PDF生成器必须实现的标准方法。
 * 确保不同生成器之间的兼容性和可替换性。
 */
interface PDFGeneratorInterface
{
    /**
     * 从HTML生成PDF - 核心转换方法
     *
     * 将HTML内容转换为PDF文档。这是所有PDF生成器的核心功能。
     *
     * @param array $data 转换参数数组，包含以下字段：
     *   - html (string, 必需): 要转换的HTML内容
     *   - title (string, 可选): PDF文档标题
     *   - outputPath (string, 可选): 输出文件路径，如果不提供则返回PDF内容
     *
     * @return bool|string 转换结果：
     *   - 当提供outputPath时：成功返回true，失败返回false
     *   - 当不提供outputPath时：成功返回PDF二进制内容，失败返回false
     */
    public function generatePDF(array $data);

    /**
     * 从Markdown生成PDF - 便捷转换方法
     *
     * 将Markdown内容转换为PDF文档。内部会先将Markdown转换为HTML，
     * 然后调用generatePDF方法完成最终转换。
     *
     * @param array $data 转换参数数组，包含以下字段：
     *   - markdown (string, 必需): 要转换的Markdown内容
     *   - title (string, 可选): PDF文档标题
     *   - outputPath (string, 可选): 输出文件路径，如果不提供则返回PDF内容
     *
     * @return bool|string 转换结果：
     *   - 当提供outputPath时：成功返回true，失败返回false
     *   - 当不提供outputPath时：成功返回PDF二进制内容，失败返回false
     */
    public function generateFromMarkdown(array $data);

    /**
     * 检查环境是否支持该生成器 - 兼容性检查方法
     *
     * 检查当前环境是否具备运行该PDF生成器的必要条件。
     * 例如：检查必要的PHP扩展、外部程序、库文件等是否可用。
     *
     * @return bool 环境支持状态：
     *   - true: 环境支持，可以正常使用该生成器
     *   - false: 环境不支持，缺少必要的依赖或配置
     */
    public function isSupported(): bool;
}
