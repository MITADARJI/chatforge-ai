<?php

declare(strict_types=1);

use App\Helpers\Security;

$pageTitle = $pageTitle ?? 'Dashboard';
$appName = $appName ?? 'ChatForge AI';
$activeRoute = $activeRoute ?? '/dashboard';
$userName = (string) ($_SESSION['user_name'] ?? 'Administrator');
$userEmail = (string) ($_SESSION['user_email'] ?? '');
$mustChangePassword = !empty($_SESSION['must_change_password']);
$csrfToken = Security::csrfToken();

$sidebarItems = [
    ['label' => 'Dashboard', 'path' => '/dashboard', 'icon' => 'bi-speedometer2'],
    ['label' => 'My Chatbots', 'path' => '/chatbots', 'icon' => 'bi-robot'],
    ['label' => 'Create Chatbot', 'path' => '/chatbots/create', 'icon' => 'bi-plus-circle'],
    ['label' => 'Training Center', 'path' => '/training', 'icon' => 'bi-journal-text'],
    ['label' => 'Training Categories', 'path' => '/training/categories', 'icon' => 'bi-folder2-open'],
    ['label' => 'Knowledge Base', 'path' => '/knowledge-base', 'icon' => 'bi-book'],
    ['label' => 'Chatbot Playground', 'path' => '/playground', 'icon' => 'bi-terminal'],
    ['label' => 'Conversations', 'path' => '/conversations', 'icon' => 'bi-chat-left-text'],
    ['label' => 'Leads', 'path' => '/leads', 'icon' => 'bi-person-lines-fill'],
    ['label' => 'Appearance Studio', 'path' => '/appearance', 'icon' => 'bi-palette'],
    ['label' => 'Website Integration', 'path' => '/integration', 'icon' => 'bi-code-slash'],
    ['label' => 'Analytics', 'path' => '/analytics', 'icon' => 'bi-graph-up'],
    ['label' => 'Settings', 'path' => '/settings', 'icon' => 'bi-sliders'],
    ['label' => 'My Profile', 'path' => '/profile', 'icon' => 'bi-person-circle'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= Security::escape($csrfToken) ?>">
  <title><?= Security::escape($pageTitle) ?> | <?= Security::escape($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/css/adminlte.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="/assets/css/chatforge-admin.css?v=2">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
  <nav class="app-header navbar navbar-expand bg-body border-bottom">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle navigation"><i class="bi bi-list"></i></a></li>
        <li class="nav-item d-none d-md-block"><a href="/dashboard" class="nav-link fw-semibold text-body"><?= Security::escape($pageTitle) ?></a></li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item dropdown user-menu">
          <a href="#" class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="cf-avatar-circle"><?= Security::escape(strtoupper(substr($userName, 0, 1))) ?></span>
            <span class="d-none d-md-inline"><?= Security::escape($userName) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li class="px-3 py-2 border-bottom">
              <div class="fw-semibold small"><?= Security::escape($userName) ?></div>
              <div class="text-body-secondary small"><?= Security::escape($userEmail) ?></div>
            </li>
            <li><a class="dropdown-item" href="/profile"><i class="bi bi-person-circle me-2"></i>My Profile</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="POST" action="/logout" class="m-0">
                <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
              </form>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>

  <aside class="app-sidebar bg-dark shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="/dashboard" class="brand-link text-decoration-none">
        <span class="cf-brand-mark">CF</span>
        <span class="brand-text fw-bold"><?= Security::escape($appName) ?></span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2" aria-label="Main navigation">
        <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
          <?php foreach ($sidebarItems as $item): ?>
            <li class="nav-item">
              <a href="<?= Security::escape($item['path']) ?>" class="nav-link <?= $activeRoute === $item['path'] ? 'active' : '' ?>">
                <i class="nav-icon bi <?= Security::escape($item['icon']) ?>"></i>
                <p><?= Security::escape($item['label']) ?></p>
              </a>
            </li>
          <?php endforeach; ?>
          <li class="nav-item mt-2 pt-2 border-top border-secondary-subtle">
            <form method="POST" action="/logout" class="px-2">
              <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
              <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger-emphasis">
                <i class="nav-icon bi bi-box-arrow-right"></i><p>Logout</p>
              </button>
            </form>
          </li>
        </ul>
      </nav>
    </div>
  </aside>

  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-sm-6"><h1 class="h4 mb-0 fw-semibold"><?= Security::escape($pageTitle) ?></h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-end mb-0 small">
              <li class="breadcrumb-item"><a href="/dashboard">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><?= Security::escape($pageTitle) ?></li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">
        <?php if ($mustChangePassword): ?>
          <div class="alert alert-warning d-flex align-items-center justify-content-between gap-3" role="alert">
            <div><i class="bi bi-shield-exclamation me-2"></i><strong>Default Password Active:</strong> Please change your initial administrator password before production deployment.</div>
            <?php if ($activeRoute !== '/profile'): ?>
              <a href="/profile" class="btn btn-sm btn-warning fw-semibold text-nowrap">Change Password</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= Security::escape((string) $error) ?></div><?php endif; ?>
        <?php if (!empty($warning)): ?><div class="alert alert-warning" role="alert"><?= Security::escape((string) $warning) ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert alert-success" role="alert"><?= Security::escape((string) $success) ?></div><?php endif; ?>
        <?= $content ?>
      </div>
    </div>
  </main>

  <footer class="app-footer small text-body-secondary">
    <div class="float-end d-none d-sm-inline">Rule-Based Q&amp;A Engine &middot; Phase 1&ndash;6 Complete</div>
    <strong>&copy; <?= date('Y') ?> <?= Security::escape($appName) ?>.</strong> All rights reserved.
  </footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/js/adminlte.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" crossorigin="anonymous"></script>
</body>
</html>
