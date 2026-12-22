<?php

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? 'dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <header class="sidebar-brand">
                <a href="index.php" class="brand-link">
                    <strong><?= e(APP_NAME) ?></strong>
                    <small><?= e(APP_SUBTITLE) ?></small>
                </a>
            </header>

            <nav class="side-nav" aria-label="Primary navigation">
                <a href="index.php" class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                    Dashboard
                </a>
                <a href="task_form.php" class="nav-link <?= $activePage === 'new_task' ? 'active' : '' ?>">
                    + New Task
                </a>
                <a href="statistics.php" class="nav-link <?= $activePage === 'statistics' ? 'active' : '' ?>">
                    Statistics &amp; Reports
                </a>
                <a href="categories_tags.php" class="nav-link <?= $activePage === 'categories_tags' ? 'active' : '' ?>">
                    Categories &amp; Tags
                </a>
            </nav>

            <div class="sidebar-foot">
                <span>PHP &middot; PDO &middot; MySQL</span>
            </div>
        </aside>

        <div class="app-main">
            <main class="page-content">
                <?php if ($flash !== null): ?>
                    <?php
                    $allowedTypes = ['success', 'error', 'warning', 'info'];
                    $flashType = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';
                    ?>
                    <div class="alert alert-<?= e($flashType) ?>" role="alert">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endif; ?>
