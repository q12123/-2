<?php
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

$baseDir = __DIR__;
$configFile = $baseDir . '/.config.json';

// 初始化配置：默认密码 000
if (!file_exists($configFile)) { 
    file_put_contents($configFile, json_encode(['password' => '000'])); 
}
$config = json_decode(file_get_contents($configFile), true);

// 1. 登录验证
if (isset($_GET['action']) && $_GET['action'] === 'login') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (($input['password'] ?? '') === $config['password']) {
        $_SESSION['auth'] = true;
        echo json_encode(['success' => true]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => '密码错误']);
    }
    exit;
}

// 拦截未授权访问
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

// 2. 图片上传：强制保存为 jpg1
if (isset($_GET['action']) && $_GET['action'] === 'upload') {
    if (!isset($_FILES['file'])) {
        echo json_encode(['success' => false, 'message' => '未选择文件']);
        exit;
    }
    $file = $_FILES['file'];
    $targetPath = $baseDir . '/jpg1';
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode(['success' => true, 'url' => 'jpg1?t=' . time()]);
    } else {
        echo json_encode(['success' => false, 'message' => '上传失败']);
    }
    exit;
}

// 3. 修改密码
if (isset($_GET['action']) && $_GET['action'] === 'update_pwd') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['new_password']) && strlen($input['new_password']) >= 3) {
        $config['password'] = $input['new_password'];
        file_put_contents($configFile, json_encode($config));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => '密码太短']);
    }
    exit;
}

// 4. 文件读写逻辑
$method = $_SERVER['REQUEST_METHOD'];
$targetFile = $baseDir . '/index.html';

if ($method === 'GET') {
    echo json_encode([
        'success' => true, 
        'content' => file_exists($targetFile) ? file_get_contents($targetFile) : ""
    ]);
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (file_put_contents($targetFile, $input['content']) !== false) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => '保存失败']);
    }
}
?>