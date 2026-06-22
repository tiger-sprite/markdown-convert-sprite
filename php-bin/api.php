<?php
/**
 * api.php
 *
 * API Entry File
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set content type
header('Content-Type: application/json');

// Load autoloader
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

// Check if autoloader loaded successfully
if (!class_exists('GAConvert\\ExportPDF\\Controller\\APIController')) {
    echo json_encode([
        'success' => false,
        'error' => 'Autoloader not found or classes not loaded correctly. Please run composer install.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Use namespace
use GAConvert\ExportPDF\Controller\APIController;

// Create API controller instance
$controller = new APIController();

// Prepare request data
$request = [];

// Handle GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $request = $_GET;
}
// Handle POST request
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle Content-Type
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
    
    // Handle JSON request
    if (strpos($contentType, 'application/json') !== false) {
        $input = file_get_contents('php://input');
        $request = json_decode($input, true) ?? [];
    }
    // Handle form request
    else {
        $request = $_POST;
        
        // Handle file upload
        if (!empty($_FILES)) {
            foreach ($_FILES as $key => $file) {
                if ($file['error'] === UPLOAD_ERR_OK) {
                    // If it is a Markdown file, read its content
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if ($ext === 'md' || $ext === 'markdown') {
                        $request['markdown'] = file_get_contents($file['tmp_name']);
                    }
                    // Save the uploaded file path
                    $request['file_path'] = $file['tmp_name'];
                    $request['file_name'] = $file['name'];
                }
            }
        }
    }
}

// Process request and get response
$response = $controller->handleRequest($request);

// Check if PDF content should be output
if (isset($response['data']['pdf_content']) && isset($response['data']['download']) && $response['data']['download']) {
    // Decode Base64 content
    $pdfContent = base64_decode($response['data']['pdf_content']);
    
    // Set response headers
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="document.pdf"');
    header('Content-Length: ' . strlen($pdfContent));
    
    // Output PDF content
    echo $pdfContent;
    exit;
}

// Output JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
