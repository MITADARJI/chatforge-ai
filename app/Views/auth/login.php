<?php

declare(strict_types=1);

use App\Helpers\Security;

$csrfToken = Security::csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In | <?= Security::escape((string) ($appName ?? 'ChatForge AI')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/css/adminlte.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="/assets/css/chatforge-admin.css?v=2">
</head>
<body class="login-page" style="background-color: #F4F6F9;">
<div class="login-box" style="width: 420px; max-width: 94vw;">
  <div class="text-center mb-4">
    <div class="cf-brand-mark mx-auto mb-2" style="width: 40px; height: 40px; font-size: 0.95rem; border-radius: 9px;">CF</div>
    <h1 class="h4 fw-bold mb-1 text-dark">ChatForge AI</h1>
    <p class="text-body-secondary small mb-0">Multi-Chatbot Administration &middot; Rule-Based PHP Engine</p>
  </div>
  <div class="card">
    <div class="card-body p-4">
      <h2 class="h6 fw-bold mb-1">Administrator Sign In</h2>
      <p class="text-body-secondary small mb-4">Session authentication with CSRF token validation and login rate limiting.</p>
      <?php if (!empty($error)): ?><div class="alert alert-danger small" role="alert"><?= Security::escape((string) $error) ?></div><?php endif; ?>
      <?php if (!empty($success)): ?><div class="alert alert-success small" role="alert"><?= Security::escape((string) $success) ?></div><?php endif; ?>
      <form method="POST" action="/login">
        <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
        <div class="mb-3">
          <label for="email" class="form-label small fw-semibold">Administrator Email</label>
          <input type="email" id="email" name="email" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label small fw-semibold">Password</label>
          <input type="password" id="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Sign In to Dashboard</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
