<?php
// Atur sebelum include: $pageTitle, $activePage, $layout ('public' atau 'dashboard')
require_once __DIR__ . '/auth.php';
$pageTitle  = $pageTitle  ?? 'Travana';
$activePage = $activePage ?? '';
$layout     = $layout     ?? 'public';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Travana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="layout-<?= e($layout) ?>">
<?php if ($layout === 'dashboard'): ?>
<div class="dashboard">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="dashboard-content">
        <button class="btn btn-travana d-lg-none mb-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">&#9776; Menu</button>
        <?php if (empty($customTopbar)): ?><h1 class="h3 mb-4"><?= e($pageTitle) ?></h1><?php endif; ?>
        <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
        <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
<?php else: ?>
<?php include __DIR__ . '/navbar.php'; ?>
<main>
<?php endif; ?>
