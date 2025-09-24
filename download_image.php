<?php
require_once 'koneksi.php';

if (isset($_GET['path'])) {
    $image_path = $_GET['path'];
    
    // Security check to prevent directory traversal
    $real_path = realpath($image_path);
    $base_dir = realpath(__DIR__ . '/assets/uploads/products/');
    
    if ($real_path === false || strpos($real_path, $base_dir) !== 0) {
        header('HTTP/1.0 403 Forbidden');
        exit();
    }
    
    if (file_exists($image_path)) {
        $image_info = getimagesize($image_path);
        $mime_type = $image_info['mime'];
        
        header('Content-Type: ' . $mime_type);
        header('Content-Length: ' . filesize($image_path));
        readfile($image_path);
        exit();
    }
}

// If no image found or invalid path
header('HTTP/1.0 404 Not Found');
exit();
?>