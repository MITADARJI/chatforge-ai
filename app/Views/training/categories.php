<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<string, mixed>|null $selectedChatbot */
/** @var array<int, array<string, mixed>> $categories */
$csrfToken = Security::csrfToken();
?>
<?php if ($selectedChatbot !== null): ?>
  <?php $botId = (int) $selectedChatbot['id']; ?>
  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold small">Add Category</div>
        <form method="POST" action="/training/categories/store" class="card-body small">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
          <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
          <div class="mb-2"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
          <div class="mb-3"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Create Category</button>
        </form>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Category</th><th>Slug</th><th class="text-end">Items</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($categories as $cat): ?>
                <tr>
                  <td class="fw-semibold"><?= Security::escape((string) $cat['name']) ?></td>
                  <td class="font-monospace"><?= Security::escape((string) $cat['slug']) ?></td>
                  <td class="text-end font-monospace"><?= (int) $cat['item_count'] ?></td>
                  <td class="text-end">
                    <form method="POST" action="/training/categories/delete" class="d-inline">
                      <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
                      <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
                      <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                      <button type="submit" class="btn btn-link btn-sm p-0 text-danger">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
