<?php
$pageTitle = $pageTitle ?? APP_NAME;
$bookBackUrl = $backToSchedule ?? url('dashboard.php') . (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/timetable/') ? '?spread=timetable' : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Campus Ledger</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(url('assets/css/ledger.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/ledger.css')) ?>" rel="stylesheet">
</head>
<body class="ledger desk">
<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to content</a>
<main class="desk-shell" id="main-content" tabindex="-1">
<div class="book ledger-sheet">
<div class="book-leaf">
<div class="running-head"><a href="<?= e($bookBackUrl) ?>">← Back to Campus Ledger</a></div>
<?php if (empty($customPageHeading)): ?>
    <h1 class="page-heading"><?= e($pageTitle) ?></h1>
<?php endif; ?>
<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>
