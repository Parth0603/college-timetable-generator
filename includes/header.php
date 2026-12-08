<?php
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(COLLEGE_NAME) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to content</a>
<div class="app-shell d-flex">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="app-main flex-grow-1">
<header class="topbar sticky-top d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle icon-button" type="button" aria-label="Open navigation" aria-controls="app-sidebar" aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i></button>
        <span class="topbar-title"><?= e($pageTitle) ?></span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="topbar-user d-none d-md-inline"><i class="bi bi-person-circle" aria-hidden="true"></i> <?= e(current_admin()['name'] ?? 'Administrator') ?></span>
        <a class="btn btn-outline-secondary btn-sm text-nowrap" href="<?= e(url('logout.php')) ?>">Sign out</a>
    </div>
</header>
<main class="content-grid" id="main-content" tabindex="-1">
<?php if (empty($customPageHeading)): ?>
    <h1 class="page-heading"><?= e($pageTitle) ?></h1>
<?php endif; ?>
<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>
