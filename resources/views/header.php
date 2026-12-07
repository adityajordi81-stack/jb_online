<?php
$pageTitle = $pageTitle ?? 'Jual beli akun game';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10110f">
    <title><?= e($pageTitle) ?> — <?= e(STORE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <?php require __DIR__ . '/../../public/assets/bootstrap/bootstrap.php'; ?>
    <link rel="stylesheet" href="public/assets/style.css?v=12">
    <script src="public/assets/app.js" defer></script>
</head>
<body>
