<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$activeChatbot = $activeChatbot ?? null;
$domains = $domains ?? [];
$embedCode = (string) ($embedCode ?? '');
$csrf = Security::csrfToken();
?>

<?php if ($activeChatbot === null): ?>
  <div class="card shadow-sm">
    <div class="card-body text-center py-5">
      <p class="mb-3 text-body-secondary">Create a chatbot first to generate an embed snippet.</p>
      <a href="/chatbots/create" class="btn btn-primary">Create Chatbot</a>
    </div>
  </div>
<?php else: ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <form method="GET" action="/integration" class="d-flex align-items-center gap-2">
        <label for="int-bot" class="form-label mb-0 fw-semibold small text-nowrap">Active Chatbot</label>
        <select id="int-bot" name="chatbot_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($chatbots as $bot): ?>
            <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $activeChatbot['id'] ? 'selected' : '' ?>>
              <?= Security::escape((string) $bot['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="/integration/demo?chatbot_id=<?= (int) $activeChatbot['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary">
        <i class="bi bi-box-arrow-up-right me-1"></i>Launch Live Embed Test Page
      </a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card shadow-sm mb-3">
        <div class="card-header">
          <h2 class="card-title h6 mb-0">Website Embed Code</h2>
        </div>
        <div class="card-body">
          <p class="small text-body-secondary">
            Paste this single script tag before the closing <code>&lt;/body&gt;</code> tag on any authorized website.
          </p>
          <textarea id="cf-embed-code" readonly rows="3" class="form-control font-monospace small bg-light"><?= Security::escape($embedCode) ?></textarea>
          <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="navigator.clipboard.writeText(document.getElementById('cf-embed-code').value)">
            <i class="bi bi-clipboard me-1"></i>Copy Embed Code
          </button>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-header">
          <h2 class="card-title h6 mb-0">Domain Allowlist Enforcement</h2>
        </div>
        <form method="POST" action="/integration/security" class="card-body">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
          <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="enforce_domain_allowlist" value="1" id="enforce-domains" <?= !empty($activeChatbot['enforce_domain_allowlist']) ? 'checked' : '' ?>>
            <label class="form-check-label small fw-semibold" for="enforce-domains">
              Restrict public widget API requests to approved domains only
            </label>
          </div>
          <button type="submit" class="btn btn-sm btn-dark">Save Security Policy</button>
        </form>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header">
          <h2 class="card-title h6 mb-0">Allowed Domains (<?= count($domains) ?>)</h2>
        </div>
        <div class="card-body">
          <form method="POST" action="/integration/domains/store" class="d-flex gap-2 mb-3">
            <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
            <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
            <input type="text" name="domain" class="form-control form-control-sm" placeholder="shop.example.com" required>
            <button type="submit" class="btn btn-sm btn-primary text-nowrap">Add Domain</button>
          </form>

          <?php if (empty($domains)): ?>
            <p class="small text-body-secondary mb-0">No domains configured yet for this chatbot.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0 small">
                <thead>
                  <tr>
                    <th>Domain</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($domains as $d): ?>
                    <tr>
                      <td class="font-monospace"><?= Security::escape((string) $d['domain']) ?></td>
                      <td><?= !empty($d['is_active']) ? '<span class="text-success fw-semibold">Active</span>' : '<span class="text-muted">Inactive</span>' ?></td>
                      <td class="text-end text-nowrap">
                        <form method="POST" action="/integration/domains/toggle" class="d-inline">
                          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                          <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
                          <input type="hidden" name="domain_id" value="<?= (int) $d['id'] ?>">
                          <button type="submit" class="btn btn-link btn-sm p-0 me-2"><?= !empty($d['is_active']) ? 'Disable' : 'Enable' ?></button>
                        </form>
                        <form method="POST" action="/integration/domains/delete" class="d-inline">
                          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                          <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">
                          <input type="hidden" name="domain_id" value="<?= (int) $d['id'] ?>">
                          <button type="submit" class="btn btn-link btn-sm text-danger p-0">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
