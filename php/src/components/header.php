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
    <link rel="stylesheet" href="/public/css/base.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/public/css/navbar.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/public/css/footer.css?v=<?= time() ?>">
    
    <!-- Page-specific styles -->
    <?php if (isset($pageCSS) && is_array($pageCSS)): ?>
        <?php foreach ($pageCSS as $css): ?>
            <link rel="stylesheet" href="/public/css/<?= htmlspecialchars($css) ?>.css?v=<?= time() ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Quill.js for rich text editor (only if needed) -->
    <?php if (isset($useQuill) && $useQuill): ?>
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/components/navbar.php'; ?>
