<?php

declare(strict_types=1);

use App\Helpers\Security;
use App\Helpers\View;

$pageTitle = $pageTitle ?? 'Dashboard';
$appName = $appName ?? 'ChatForge AI';
$activeRoute = $activeRoute ?? '/dashboard';
$userName = (string) ($_SESSION['user_name'] ?? 'Administrator');
$userEmail = (string) ($_SESSION['user_email'] ?? '');
$mustChangePassword = !empty($_SESSION['must_change_password']);
$csrfToken = Security::csrfToken();
$notifications = View::notifications();
$unreadNotifications = View::unreadNotificationCount();

$toastQueue = [];
if (!empty($success)) {
    $sText = (string) $success;
    $isDelete = preg_match('/\b(delet|remov)/i', $sText) === 1;
    $toastQueue[] = [
        'type' => $isDelete ? 'delete' : 'success',
        'title' => $isDelete ? 'Deleted Successfully' : 'Saved Successfully',
        'message' => $sText,
    ];
}
if (!empty($warning)) {
    $toastQueue[] = ['type' => 'warning', 'title' => 'Notice', 'message' => (string) $warning];
}
if (!empty($error)) {
    $toastQueue[] = ['type' => 'error', 'title' => 'Action Failed', 'message' => (string) $error];
}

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
  <link rel="stylesheet" href="/assets/css/chatforge-admin.css?v=3">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
  <nav class="app-header navbar navbar-expand bg-body border-bottom">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle navigation"><i class="bi bi-list"></i></a></li>
        <li class="nav-item d-none d-md-block"><a href="/dashboard" class="nav-link fw-semibold text-body"><?= Security::escape($pageTitle) ?></a></li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center gap-2">
        <!-- Real-Time Notification Bell beside Profile -->
        <li class="nav-item dropdown">
          <button
            type="button"
            id="cf-notif-toggle"
            class="btn btn-sm cf-notif-btn position-relative"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            aria-expanded="false"
            aria-label="Notifications"
          >
            <i class="bi bi-bell"></i>
            <span
              id="cf-notif-badge"
              class="cf-notif-badge<?= $unreadNotifications === 0 ? ' d-none' : '' ?>"
            ><?= $unreadNotifications > 9 ? '9+' : (string) $unreadNotifications ?></span>
          </button>
          <div class="dropdown-menu dropdown-menu-end cf-notif-menu p-0 shadow-lg" aria-labelledby="cf-notif-toggle">
            <div class="px-3 py-2.5 border-bottom bg-light d-flex align-items-center justify-content-between gap-2">
              <span class="fw-bold small text-dark">Notifications</span>
              <div class="d-flex align-items-center gap-2">
                <button type="button" id="cf-notif-mark-read" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 0.72rem;">Mark all read</button>
                <button type="button" id="cf-notif-clear" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary" style="font-size: 0.72rem;">Clear</button>
              </div>
            </div>
            <div id="cf-notif-list" class="cf-notif-list">
              <?php if (empty($notifications)): ?>
                <div class="px-3 py-4 text-center text-body-secondary small" data-cf-empty="1">
                  <i class="bi bi-bell d-block fs-5 mb-1 opacity-50"></i>
                  No recent activity yet. Changes appear here in real time.
                </div>
              <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                  <?php
                    $nType = (string) ($n['type'] ?? 'success');
                    $nIcon = match ($nType) {
                        'delete' => 'bi-trash3 text-danger',
                        'error' => 'bi-exclamation-triangle text-danger',
                        'warning' => 'bi-exclamation-circle text-warning',
                        'info' => 'bi-info-circle text-primary',
                        default => 'bi-check-circle text-success',
                    };
                    $nUnread = empty($n['read']);
                  ?>
                  <div class="cf-notif-item<?= $nUnread ? ' is-unread' : '' ?>">
                    <i class="bi <?= Security::escape($nIcon) ?> mt-1 flex-shrink-0"></i>
                    <div class="flex-grow-1 min-w-0">
                      <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold text-dark text-truncate" style="font-size:0.78rem;"><?= Security::escape((string) ($n['title'] ?? 'Update')) ?></span>
                        <span class="font-monospace text-body-secondary flex-shrink-0" style="font-size:0.68rem;"><?= Security::escape((string) ($n['time'] ?? '')) ?></span>
                      </div>
                      <div class="text-body-secondary" style="font-size:0.74rem; line-height:1.35;"><?= Security::escape((string) ($n['message'] ?? '')) ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </li>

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

  <!-- Top-Right Toast Banner Stack -->
  <div id="cf-toast-stack" class="cf-toast-stack" aria-live="polite" aria-atomic="false">
    <?php foreach ($toastQueue as $t): ?>
      <?php
        $tType = (string) $t['type'];
        $tIcon = match ($tType) {
            'delete' => 'bi-trash3',
            'error' => 'bi-exclamation-triangle',
            'warning' => 'bi-exclamation-circle',
            default => 'bi-check-circle-fill',
        };
      ?>
      <div class="cf-toast cf-toast-<?= Security::escape($tType) ?>" role="status">
        <span class="cf-toast-icon"><i class="bi <?= Security::escape($tIcon) ?>"></i></span>
        <div class="flex-grow-1 min-w-0">
          <div class="cf-toast-title"><?= Security::escape((string) $t['title']) ?></div>
          <div class="cf-toast-msg"><?= Security::escape((string) $t['message']) ?></div>
        </div>
        <button type="button" class="btn-close cf-toast-close" aria-label="Close" onclick="this.closest('.cf-toast').remove()"></button>
      </div>
    <?php endforeach; ?>
  </div>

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
<script>
(function () {
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var badge = document.getElementById('cf-notif-badge');
  var list = document.getElementById('cf-notif-list');
  var toastStack = document.getElementById('cf-toast-stack');
  var markBtn = document.getElementById('cf-notif-mark-read');
  var clearBtn = document.getElementById('cf-notif-clear');

  var notifToggle = document.getElementById('cf-notif-toggle');
  if (notifToggle && toastStack) {
    notifToggle.addEventListener('show.bs.dropdown', function () {
      toastStack.classList.add('d-none');
    });
    notifToggle.addEventListener('hide.bs.dropdown', function () {
      toastStack.classList.remove('d-none');
    });
  }

  // Auto-dismiss initial server-rendered toasts
  if (toastStack) {
    toastStack.querySelectorAll('.cf-toast').forEach(function (el) {
      setTimeout(function () { if (el.parentNode) el.remove(); }, 4500);
    });
  }

  function setBadgeCount(count) {
    if (!badge) return;
    if (count > 0) {
      badge.textContent = count > 9 ? '9+' : String(count);
      badge.classList.remove('d-none');
    } else {
      badge.textContent = '0';
      badge.classList.add('d-none');
    }
  }

  if (markBtn) {
    markBtn.addEventListener('click', function () {
      fetch('/notifications/mark-read', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf }
      }).then(function () {
        setBadgeCount(0);
        if (list) {
          list.querySelectorAll('.cf-notif-item.is-unread').forEach(function (el) {
            el.classList.remove('is-unread');
          });
        }
      });
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      fetch('/notifications/clear', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf }
      }).then(function () {
        setBadgeCount(0);
        if (list) {
          list.textContent = '';
          var empty = document.createElement('div');
          empty.className = 'px-3 py-4 text-center text-body-secondary small';
          empty.textContent = 'No recent activity yet. Changes appear here in real time.';
          list.appendChild(empty);
        }
      });
    });
  }

  // Real-time JS helper for AJAX actions (e.g. Playground quick-train)
  window.cfNotify = function (title, message, type) {
    var t = type || 'success';
    if (toastStack) {
      var toast = document.createElement('div');
      toast.className = 'cf-toast cf-toast-' + t;
      toast.setAttribute('role', 'status');

      var iconWrap = document.createElement('span');
      iconWrap.className = 'cf-toast-icon';
      var ic = document.createElement('i');
      ic.className = 'bi ' + (t === 'delete' ? 'bi-trash3' : t === 'error' ? 'bi-exclamation-triangle' : t === 'warning' ? 'bi-exclamation-circle' : 'bi-check-circle-fill');
      iconWrap.appendChild(ic);

      var body = document.createElement('div');
      body.className = 'flex-grow-1 min-w-0';
      var tEl = document.createElement('div');
      tEl.className = 'cf-toast-title';
      tEl.textContent = title || 'Updated';
      var mEl = document.createElement('div');
      mEl.className = 'cf-toast-msg';
      mEl.textContent = message || '';
      body.appendChild(tEl);
      body.appendChild(mEl);

      var close = document.createElement('button');
      close.type = 'button';
      close.className = 'btn-close cf-toast-close';
      close.setAttribute('aria-label', 'Close');
      close.addEventListener('click', function () { toast.remove(); });

      toast.appendChild(iconWrap);
      toast.appendChild(body);
      toast.appendChild(close);
      toastStack.prepend(toast);
      setTimeout(function () { if (toast.parentNode) toast.remove(); }, 4500);
    }

    if (list) {
      var emptyNode = list.querySelector('[data-cf-empty="1"]');
      if (emptyNode) emptyNode.remove();
      var item = document.createElement('div');
      item.className = 'cf-notif-item is-unread';
      var now = new Date();
      var timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0');

      var ic2 = document.createElement('i');
      ic2.className = 'bi mt-1 flex-shrink-0 ' + (t === 'delete' ? 'bi-trash3 text-danger' : t === 'error' ? 'bi-exclamation-triangle text-danger' : 'bi-check-circle text-success');
      var wrap = document.createElement('div');
      wrap.className = 'flex-grow-1 min-w-0';
      var topRow = document.createElement('div');
      topRow.className = 'd-flex justify-content-between align-items-center gap-2';
      var titleSpan = document.createElement('span');
      titleSpan.className = 'fw-semibold text-dark text-truncate';
      titleSpan.style.fontSize = '0.78rem';
      titleSpan.textContent = title || 'Update';
      var timeSpan = document.createElement('span');
      timeSpan.className = 'font-monospace text-body-secondary flex-shrink-0';
      timeSpan.style.fontSize = '0.68rem';
      timeSpan.textContent = timeStr;
      topRow.appendChild(titleSpan);
      topRow.appendChild(timeSpan);

      var msgDiv = document.createElement('div');
      msgDiv.className = 'text-body-secondary';
      msgDiv.style.fontSize = '0.74rem';
      msgDiv.textContent = message || '';

      wrap.appendChild(topRow);
      wrap.appendChild(msgDiv);
      item.appendChild(ic2);
      item.appendChild(wrap);
      list.prepend(item);

      var current = badge && !badge.classList.contains('d-none') ? parseInt(badge.textContent || '0', 10) || 0 : 0;
      setBadgeCount(current + 1);
    }
  };
})();
</script>
</body>
</html>
