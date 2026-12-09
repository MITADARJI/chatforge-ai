<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var string $mode */
/** @var array<string, mixed>|null $chatbot */
/** @var array<int, array<string, mixed>>|null $industryTemplates */
$csrfToken = Security::csrfToken();
$isEdit = $mode === 'edit' && $chatbot !== null;
$templates = $industryTemplates ?? [];
?>
<?php if (!$isEdit && !empty($templates)): ?>
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <div>
        <h2 class="card-title h6 mb-0 fw-semibold">Business Sector Blueprints (All Industries)</h2>
        <div class="small text-body-secondary">Click any business sector to pre-fill settings and auto-seed starter categories, Q&amp;As, and quick prompts.</div>
      </div>
      <button type="button" id="cf-reset-template" class="btn btn-outline-secondary btn-sm d-none">Reset to Blank</button>
    </div>
    <div class="card-body">
      <div class="row g-2">
        <?php foreach ($templates as $tpl): ?>
          <div class="col-md-6 col-lg-3">
            <button
              type="button"
              class="btn btn-outline-secondary text-start w-100 h-100 p-2 cf-template-btn"
              data-template="<?= Security::escape((string) json_encode($tpl, JSON_UNESCAPED_UNICODE)) ?>"
            >
              <div class="d-flex justify-content-between align-items-center gap-1">
                <span class="fw-semibold small text-body"><?= Security::escape((string) $tpl['sector']) ?></span>
                <span class="small font-monospace text-body-secondary"><?= count((array) $tpl['qas']) ?> Q&amp;As</span>
              </div>
              <div class="small text-body-secondary mt-1"><?= Security::escape((string) $tpl['tagline']) ?></div>
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="card shadow-sm">
  <form method="POST" action="<?= $isEdit ? '/chatbots/update' : '/chatbots/store' ?>" class="card-body">
    <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
    <input type="hidden" name="template_id" id="cf-template-id" value="">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $chatbot['id'] ?>"><?php endif; ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Chatbot Name *</label>
        <input type="text" name="name" id="cf-name" class="form-control" value="<?= Security::escape((string) ($chatbot['name'] ?? '')) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Website URL</label>
        <input type="url" name="website_url" id="cf-url" class="form-control" value="<?= Security::escape((string) ($chatbot['website_url'] ?? '')) ?>">
      </div>
      <div class="col-12">
        <label class="form-label small fw-semibold">Description</label>
        <textarea name="description" id="cf-desc" rows="2" class="form-control"><?= Security::escape((string) ($chatbot['description'] ?? '')) ?></textarea>
      </div>
      <div class="col-12">
        <label class="form-label small fw-semibold">Welcome Message</label>
        <textarea name="welcome_message" id="cf-welcome" rows="2" class="form-control"><?= Security::escape((string) ($chatbot['welcome_message'] ?? 'Hello! How can I help you today?')) ?></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Fallback Message</label>
        <textarea name="fallback_message" id="cf-fallback" rows="2" class="form-control"><?= Security::escape((string) ($chatbot['fallback_message'] ?? 'I do not have an exact answer for that yet.')) ?></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">No-Match Message</label>
        <textarea name="no_match_message" id="cf-nomatch" rows="2" class="form-control"><?= Security::escape((string) ($chatbot['no_match_message'] ?? 'I could not find a matching answer.')) ?></textarea>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Matching Threshold (30-100)</label>
        <input type="number" name="matching_threshold" id="cf-threshold" min="30" max="100" class="form-control" value="<?= (int) ($chatbot['matching_threshold'] ?? 70) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Primary Color</label>
        <input type="color" name="primary_color" id="cf-color" class="form-control form-control-color" value="<?= Security::escape((string) ($chatbot['primary_color'] ?? '#1E40AF')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Input Placeholder</label>
        <input type="text" name="input_placeholder" id="cf-placeholder" class="form-control" value="<?= Security::escape((string) ($chatbot['input_placeholder'] ?? 'Type your question...')) ?>">
      </div>
    </div>
    <div class="mt-4">
      <button type="submit" class="btn btn-primary btn-sm"><?= $isEdit ? 'Save Changes' : 'Create Chatbot' ?></button>
    </div>
  </form>
</div>

<?php if (!$isEdit && !empty($templates)): ?>
<script>
(function () {
  const buttons = document.querySelectorAll('.cf-template-btn');
  const resetBtn = document.getElementById('cf-reset-template');
  const tplInput = document.getElementById('cf-template-id');
  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const tpl = JSON.parse(btn.getAttribute('data-template') || '{}');
      buttons.forEach(function (b) { b.classList.remove('border-primary', 'bg-primary-subtle'); });
      btn.classList.add('border-primary', 'bg-primary-subtle');
      tplInput.value = tpl.id || '';
      document.getElementById('cf-name').value = tpl.default_name || '';
      document.getElementById('cf-url').value = tpl.website_url || '';
      document.getElementById('cf-desc').value = tpl.description || '';
      document.getElementById('cf-welcome').value = tpl.welcome_message || '';
      document.getElementById('cf-fallback').value = tpl.fallback_message || '';
      document.getElementById('cf-nomatch').value = tpl.no_match_message || '';
      document.getElementById('cf-threshold').value = tpl.matching_threshold || 70;
      document.getElementById('cf-color').value = tpl.primary_color || '#1E40AF';
      document.getElementById('cf-placeholder').value = tpl.input_placeholder || 'Type your question...';
      if (resetBtn) resetBtn.classList.remove('d-none');
    });
  });
  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      buttons.forEach(function (b) { b.classList.remove('border-primary', 'bg-primary-subtle'); });
      tplInput.value = '';
      document.getElementById('cf-name').value = '';
      document.getElementById('cf-url').value = '';
      document.getElementById('cf-desc').value = '';
      resetBtn.classList.add('d-none');
    });
  }
})();
</script>
<?php endif; ?>
