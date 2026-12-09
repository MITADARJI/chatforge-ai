<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$activeChatbot = $activeChatbot ?? null;
$entries = $entries ?? [];
$search = (string) ($search ?? '');
$status = (string) ($status ?? 'all');
$csrf = Security::csrfToken();
?>

<?php if ($activeChatbot === null): ?>
  <div class="card shadow-sm"><div class="card-body text-center py-5">
    <p class="text-body-secondary mb-3">Create a chatbot first to manage its Knowledge Base.</p>
    <a href="/chatbots/create" class="btn btn-primary btn-sm">Create Chatbot</a>
  </div></div>
<?php else: ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <form method="GET" action="/knowledge-base" class="d-flex flex-wrap align-items-center gap-2">
        <label for="kb-bot" class="form-label mb-0 fw-semibold small">Active Chatbot</label>
        <select id="kb-bot" name="chatbot_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <?php foreach ($chatbots as $bot): ?>
            <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $activeChatbot['id'] ? 'selected' : '' ?>>
              <?= Security::escape((string) $bot['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="search" value="<?= Security::escape($search) ?>" class="form-control form-control-sm w-auto" placeholder="Search knowledge...">
        <select name="status" class="form-select form-select-sm w-auto">
          <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
          <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
      </form>
      <span class="small text-body-secondary">Entries: <strong><?= count($entries) ?></strong></span>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card shadow-sm mb-3">
        <div class="card-header"><h2 class="card-title h6 mb-0">Add Manual Knowledge Entry</h2></div>
        <form method="POST" action="/knowledge-base/store" class="card-body">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
          <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
          <div class="mb-2">
            <label class="form-label small fw-semibold">Title *</label>
            <input type="text" name="title" required maxlength="180" class="form-control form-control-sm" placeholder="e.g. Holiday Shipping Cutoff">
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Content *</label>
            <textarea name="content" rows="4" required class="form-control form-control-sm" placeholder="Enter verified policy or reference text..."></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select form-select-sm">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <button type="submit" class="btn btn-sm btn-primary">Save Manual Entry</button>
        </form>
      </div>

      <div class="card shadow-sm">
        <div class="card-header"><h2 class="card-title h6 mb-0">Upload Plain Text (.txt) File</h2></div>
        <form method="POST" action="/knowledge-base/upload" enctype="multipart/form-data" class="card-body">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
          <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
          <p class="small text-body-secondary">Validated UTF-8 <code>.txt</code> files (max 1 MB) are stored securely outside the public web root.</p>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Document Title (optional)</label>
            <input type="text" name="title" maxlength="180" class="form-control form-control-sm" placeholder="Defaults to filename">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Plain Text File (.txt) *</label>
            <input type="file" name="txt_file" accept=".txt,text/plain" required class="form-control form-control-sm">
          </div>
          <button type="submit" class="btn btn-sm btn-dark">Upload &amp; Index TXT</button>
        </form>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-header"><h2 class="card-title h6 mb-0">Knowledge Articles — <?= Security::escape((string) $activeChatbot['name']) ?></h2></div>
        <div class="list-group list-group-flush">
          <?php if (empty($entries)): ?>
            <div class="p-4 text-center small text-body-secondary">No knowledge entries found for this chatbot.</div>
          <?php else: ?>
            <?php foreach ($entries as $entry): ?>
              <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-semibold small"><?= Security::escape((string) $entry['title']) ?></div>
                    <div class="text-body-secondary small mt-1"><?= Security::escape(mb_substr((string) $entry['content'], 0, 240)) ?><?= mb_strlen((string) $entry['content']) > 240 ? '...' : '' ?></div>
                  </div>
                  <span class="small fw-semibold <?= ($entry['status'] === 'active') ? 'text-success' : 'text-muted' ?>"><?= Security::escape(ucfirst((string) $entry['status'])) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 small text-body-secondary">
                  <span>Source: <strong><?= $entry['source_type'] === 'txt_upload' ? 'TXT (' . Security::escape((string) ($entry['original_filename'] ?? '')) . ')' : 'Manual' ?></strong></span>
                  <div class="d-flex gap-2">
                    <form method="POST" action="/knowledge-base/toggle-status" class="m-0">
                      <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                      <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
                      <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                      <button type="submit" class="btn btn-link btn-sm p-0"><?= ($entry['status'] === 'active') ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="POST" action="/knowledge-base/delete" class="m-0">
                      <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                      <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
                      <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                      <button type="submit" class="btn btn-link btn-sm text-danger p-0">Delete</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
