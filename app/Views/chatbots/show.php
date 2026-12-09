<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<string, mixed> $chatbot */
?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h2 class="h5 fw-bold mb-1"><?= Security::escape((string) $chatbot['name']) ?></h2>
        <div class="small text-body-secondary">Public ID: <code><?= Security::escape((string) $chatbot['public_id']) ?></code></div>
      </div>
      <div class="d-flex gap-2">
        <a href="/training?chatbot_id=<?= (int) $chatbot['id'] ?>" class="btn btn-primary btn-sm">Open Training Center</a>
        <a href="/playground?chatbot_id=<?= (int) $chatbot['id'] ?>" class="btn btn-outline-primary btn-sm">Open Playground</a>
        <a href="/chatbots/edit?id=<?= (int) $chatbot['id'] ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
      </div>
    </div>
    <dl class="row small mb-0">
      <dt class="col-sm-3 text-body-secondary">Matching Threshold</dt><dd class="col-sm-9 font-monospace"><?= (int) $chatbot['matching_threshold'] ?>%</dd>
      <dt class="col-sm-3 text-body-secondary">Welcome Message</dt><dd class="col-sm-9"><?= Security::escape((string) $chatbot['welcome_message']) ?></dd>
      <dt class="col-sm-3 text-body-secondary">Fallback Message</dt><dd class="col-sm-9"><?= Security::escape((string) $chatbot['fallback_message']) ?></dd>
    </dl>
  </div>
</div>
