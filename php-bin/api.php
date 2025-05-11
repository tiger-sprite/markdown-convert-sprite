<?php
/**
 * api.php
 *
 * API 入口文件
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 设置内容类型
header('Content-Type: application/json');

// 加载自动加载器
$autoloadPaths = [
    __DIR__ . '/../composer/ga/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
];

foreach ($autoloadPaths as $autoloadPath) {
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        break;
    }
}

// 检查自动加载器是否加载成功
if (!class_exists('GAConvert\\ExportPDF\\Controller\\APIController')) {
    echo json_encode([
        'success' => false,
        'error' => 'Autoloader not found or classes not loaded correctly. Please run composer install.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 使用命名空间
use GAConvert\ExportPDF\Controller\APIController;

// 创建API控制器实例
$controller = new APIController();

// 准备请求数据
$request = [];

// 处理GET请求
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $request = $_GET;
}
// 处理POST请求
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 处理Content-Type
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
    
    // 处理JSON请求
    if (strpos($contentType, 'application/json') !== false) {
        $input = file_get_contents('php://input');
        $request = json_decode($input, true) ?? [];
    }
    // 处理表单请求
    else {
        $request = $_POST;
        
        // 处理文件上传
        if (!empty($_FILES)) {
            foreach ($_FILES as $key => $file) {
                if ($file['error'] === UPLOAD_ERR_OK) {
                    // 如果是Markdown文件，读取内容
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if ($ext === 'md' || $ext === 'markdown') {
                        $request['markdown'] = file_get_contents($file['tmp_name']);
                    }
                    // 保存上传的文件路径
                    $request['file_path'] = $file['tmp_name'];
                    $request['file_name'] = $file['name'];
                }
            }
        }
    }
}

// 处理请求并获取响应
$response = $controller->handleRequest($request);

// 检查是否需要输出PDF内容
if (isset($response['data']['pdf_content']) && isset($response['data']['download']) && $response['data']['download']) {
    // 解码Base64内容
    $pdfContent = base64_decode($response['data']['pdf_content']);
    
    // 设置响应头
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="document.pdf"');
    header('Content-Length: ' . strlen($pdfContent));
    
    // 输出PDF内容
    echo $pdfContent;
    exit;
}

// 输出JSON响应
echo json_encode($response, JSON_UNESCAPED_UNICODE);
