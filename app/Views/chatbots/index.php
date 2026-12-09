<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<int, array<string, mixed>> $chatbots */
$csrfToken = Security::csrfToken();
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <span class="fw-semibold small">Owned Chatbots (<?= count($chatbots) ?>)</span>
    <a href="/chatbots/create" class="btn btn-primary btn-sm">Create Chatbot</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead><tr><th>Name</th><th>Public ID</th><th>Threshold</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($chatbots as $bot): ?>
          <tr>
            <td><a href="/chatbots/show?id=<?= (int) $bot['id'] ?>" class="fw-semibold text-decoration-none"><?= Security::escape((string) $bot['name']) ?></a></td>
            <td><code><?= Security::escape((string) $bot['public_id']) ?></code></td>
            <td class="font-monospace"><?= (int) $bot['matching_threshold'] ?>%</td>
            <td><?= Security::escape((string) $bot['status']) ?></td>
            <td class="text-end">
              <a href="/training?chatbot_id=<?= (int) $bot['id'] ?>" class="btn btn-link btn-sm p-0 me-2">Training</a>
              <a href="/playground?chatbot_id=<?= (int) $bot['id'] ?>" class="btn btn-link btn-sm p-0 me-2">Playground</a>
              <a href="/chatbots/edit?id=<?= (int) $bot['id'] ?>" class="btn btn-link btn-sm p-0 me-2">Edit</a>
              <form method="POST" action="/chatbots/delete" class="d-inline">
                <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $bot['id'] ?>">
                <button type="submit" class="btn btn-link btn-sm p-0 text-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
