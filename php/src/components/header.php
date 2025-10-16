<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - Nimonspedia' : 'Nimonspedia' ?></title>
    
    <!-- Base styles (always loaded) -->
    <link rel="stylesheet" href="/frontend/css/base.css">
    <link rel="stylesheet" href="/frontend/css/navbar.css">
    <link rel="stylesheet" href="/frontend/css/footer.css">
    
    <!-- Page-specific styles -->
    <?php if (isset($pageCSS) && is_array($pageCSS)): ?>
        <?php foreach ($pageCSS as $css): ?>
            <link rel="stylesheet" href="/frontend/css/<?= htmlspecialchars($css) ?>.css">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Quill.js for rich text editor (only if needed) -->
    <?php if (isset($useQuill) && $useQuill): ?>
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/navbar.php'; ?>
