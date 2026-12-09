<?php

declare(strict_types=1);

use App\Helpers\Security;
?>
<div class="card shadow-sm">
  <div class="card-body p-4">
    <div class="small text-primary fw-semibold mb-1"><?= Security::escape((string) ($phaseLabel ?? 'Upcoming Phase')) ?></div>
    <h2 class="h5 fw-bold"><?= Security::escape((string) ($pageTitle ?? 'Module')) ?></h2>
    <p class="text-body-secondary small mb-3"><?= Security::escape((string) ($description ?? '')) ?></p>
    <a href="/dashboard" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
  </div>
</div>
