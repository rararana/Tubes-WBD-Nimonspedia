<?php
ini_set('memory_limit', '256M');
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$imagePath = $_GET['path'] ?? '';
$targetWidth = (int)($_GET['w'] ?? 200);

if (empty($imagePath)) {
    http_response_code(400); 
    exit;
}

$fileName = basename($imagePath);
if (empty($fileName) || $fileName === '..' || $fileName === '.') {
     http_response_code(400);
     exit;
}


$allowedImageDir = realpath(__DIR__ . '/../../../public/images/products');
$fullPath = $allowedImageDir . '/' . $fileName;

if ($allowedImageDir === false || !file_exists($fullPath) || strpos(realpath($fullPath), $allowedImageDir) !== 0) {
    http_response_code(404); 
    exit;
}

try {
    list($width, $height, $type) = getimagesize($fullPath);
    if ($width <= 0 || $height <= 0) {
        http_response_code(500); 
        exit;
    }

    $aspectRatio = $height / $width;
    $targetHeight = (int)($targetWidth * $aspectRatio);
    $thumb = imagecreatetruecolor($targetWidth, $targetHeight);

    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($fullPath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($fullPath);
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            break;
        case IMAGETYPE_WEBP:
            $source = imagecreatefromwebp($fullPath);
            break;
        default:
            http_response_code(415); // Unsupported Media Type
            exit;
    }
    
    if ($source === false) {
        http_response_code(500); exit;
    }

    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            header('Content-Type: image/jpeg');
            imagejpeg($thumb, null, 85);
            break;
        case IMAGETYPE_PNG:
            header('Content-Type: image/png');
            imagepng($thumb);
            break;
        case IMAGETYPE_WEBP:
            header('Content-Type: image/webp');
            imagewebp($thumb, null, 85);
            break;
    }

    imagedestroy($source);
    imagedestroy($thumb);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    exit;
}
?>