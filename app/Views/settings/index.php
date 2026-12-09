<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<string, mixed> $defaults */
$csrfToken = Security::csrfToken();
?>
<div class="card shadow-sm">
  <form method="POST" action="/settings/update" class="card-body">
    <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
    <div class="mb-3">
      <label class="form-label small fw-semibold">Default Matching Threshold (30-100)</label>
      <input type="number" name="matching_threshold" min="30" max="100" class="form-control" value="<?= (int) ($defaults['matching_threshold'] ?? 70) ?>">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Save Platform Defaults</button>
  </form>
</div>
