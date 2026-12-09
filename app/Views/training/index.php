<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<int, array<string, mixed>> $chatbots */
/** @var array<string, mixed>|null $selectedChatbot */
/** @var array<int, array<string, mixed>> $records */
/** @var array<int, array<string, mixed>> $categories */
$csrfToken = Security::csrfToken();
?>
<?php if ($selectedChatbot !== null): ?>
  <?php $botId = (int) $selectedChatbot['id']; ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
      <form method="GET" action="/training" class="d-flex align-items-center gap-2 m-0">
        <label class="small fw-semibold mb-0">Chatbot:</label>
        <select name="chatbot_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <?php foreach ($chatbots as $bot): ?>
            <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === $botId ? 'selected' : '' ?>><?= Security::escape((string) $bot['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <div class="d-flex gap-2">
        <a href="/training/categories?chatbot_id=<?= $botId ?>" class="btn btn-outline-secondary btn-sm">Categories</a>
        <a href="/training/export?chatbot_id=<?= $botId ?>" class="btn btn-dark btn-sm">Export CSV</a>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold small">Add Training Q&amp;A</div>
        <form method="POST" action="/training/store" class="card-body small">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
          <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
          <div class="mb-2"><label class="form-label fw-semibold">Question *</label><input type="text" name="question" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label fw-semibold">Answer *</label><textarea name="answer" rows="2" class="form-control form-control-sm" required></textarea></div>
          <div class="mb-3"><label class="form-label fw-semibold">Keywords</label><input type="text" name="keywords" class="form-control form-control-sm"></div>
          <button type="submit" class="btn btn-primary btn-sm">Save Training Record</button>
        </form>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold small">CSV Import (question,answer,keywords,category)</div>
        <form method="POST" action="/training/import" enctype="multipart/form-data" class="card-body small">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
          <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
          <div class="mb-2"><input type="file" name="csv_file" accept=".csv,text/csv" class="form-control form-control-sm"></div>
          <div class="mb-3"><textarea name="bulk_csv" rows="3" class="form-control form-control-sm font-monospace" placeholder="question,answer,keywords,category"></textarea></div>
          <button type="submit" class="btn btn-dark btn-sm">Import CSV</button>
        </form>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead><tr><th>Question</th><th>Category</th><th>Keywords</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($records as $rec): ?>
            <tr>
              <td><div class="fw-semibold"><?= Security::escape((string) $rec['question']) ?></div><div class="text-body-secondary"><?= Security::escape((string) $rec['answer']) ?></div></td>
              <td><?= Security::escape((string) ($rec['category_name'] ?? 'Uncategorized')) ?></td>
              <td><?= Security::escape((string) ($rec['keywords'] ?? '')) ?></td>
              <td><?= Security::escape((string) $rec['status']) ?></td>
              <td class="text-end">
                <form method="POST" action="/training/delete" class="d-inline">
                  <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
                  <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
                  <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                  <button type="submit" class="btn btn-link btn-sm p-0 text-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
