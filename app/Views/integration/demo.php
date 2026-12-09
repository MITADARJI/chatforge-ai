<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbot = $chatbot ?? [];
$baseUrl = (string) ($baseUrl ?? '');
$publicId = (string) ($chatbot['public_id'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Embed Test — <?= Security::escape((string) ($chatbot['name'] ?? 'Chatbot')) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width: 720px;">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-2">Live Widget Embed Test Page</h1>
        <p class="text-body-secondary mb-3">
          This page loads the standalone <code>widget.js</code> script for
          <strong><?= Security::escape((string) ($chatbot['name'] ?? '')) ?></strong>
          (<code><?= Security::escape($publicId) ?></code>).
          Click the floating launcher button in the corner to test rule-based matching and lead capture.
        </p>
        <a href="/integration?chatbot_id=<?= (int) ($chatbot['id'] ?? 0) ?>" class="btn btn-sm btn-outline-secondary">
          &larr; Back to Website Integration
        </a>
      </div>
    </div>
  </div>
  <script src="<?= Security::escape($baseUrl) ?>/widget.js" data-chatbot-id="<?= Security::escape($publicId) ?>" async></script>
</body>
</html>
