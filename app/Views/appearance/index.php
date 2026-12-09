<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$activeChatbot = $activeChatbot ?? null;
$settings = $settings ?? [];
$suggestedQuestions = $suggestedQuestions ?? [];
$allowedIcons = $allowedIcons ?? [];
$csrf = Security::csrfToken();
?>

<?php if ($activeChatbot === null): ?>
  <div class="card shadow-sm">
    <div class="card-body text-center py-5">
      <p class="mb-3 text-body-secondary">Create a chatbot first to customize its widget appearance.</p>
      <a href="/chatbots/create" class="btn btn-primary">Create Chatbot</a>
    </div>
  </div>
<?php else: ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
      <form method="GET" action="/appearance" class="d-flex align-items-center gap-2">
        <label for="appearance-bot" class="form-label mb-0 fw-semibold small text-nowrap">Active Chatbot</label>
        <select id="appearance-bot" name="chatbot_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($chatbots as $bot): ?>
            <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $activeChatbot['id'] ? 'selected' : '' ?>>
              <?= Security::escape((string) $bot['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="/integration?chatbot_id=<?= (int) $activeChatbot['id'] ?>" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-code-slash me-1"></i>Website Integration
      </a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-header">
          <h2 class="card-title h6 mb-0">Widget Branding &amp; Theme</h2>
        </div>
        <form method="POST" action="/appearance/update" enctype="multipart/form-data">
          <div class="card-body">
            <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
            <input type="hidden" name="chatbot_id" value="<?= (int) $activeChatbot['id'] ?>">

            <div class="row g-3 mb-3">
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Primary Color</label>
                <input type="color" name="primary_color" class="form-control form-control-color w-100" value="<?= Security::escape((string) ($settings['primary_color'] ?? '#1E40AF')) ?>">
              </div>
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Header Background</label>
                <input type="color" name="header_bg_color" class="form-control form-control-color w-100" value="<?= Security::escape((string) ($settings['header_bg_color'] ?? '#0F172A')) ?>">
              </div>
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Bot Bubble (Secondary)</label>
                <input type="color" name="secondary_color" class="form-control form-control-color w-100" value="<?= Security::escape((string) ($settings['secondary_color'] ?? '#E2E8F0')) ?>">
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Chat Background</label>
                <input type="color" name="chat_bg_color" class="form-control form-control-color w-100" value="<?= Security::escape((string) ($settings['chat_bg_color'] ?? '#FFFFFF')) ?>">
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Text Color</label>
                <input type="color" name="text_color" class="form-control form-control-color w-100" value="<?= Security::escape((string) ($settings['text_color'] ?? '#0F172A')) ?>">
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Position</label>
                <select name="widget_position" class="form-select form-select-sm">
                  <option value="bottom-right" <?= ($settings['widget_position'] ?? 'bottom-right') === 'bottom-right' ? 'selected' : '' ?>>Bottom Right</option>
                  <option value="bottom-left" <?= ($settings['widget_position'] ?? '') === 'bottom-left' ? 'selected' : '' ?>>Bottom Left</option>
                </select>
              </div>
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Width (300-480px)</label>
                <input type="number" name="widget_width" min="300" max="480" class="form-control form-control-sm" value="<?= (int) ($settings['widget_width'] ?? 380) ?>">
              </div>
              <div class="col-sm-4">
                <label class="form-label small fw-semibold">Height (420-720px)</label>
                <input type="number" name="widget_height" min="420" max="720" class="form-control form-control-sm" value="<?= (int) ($settings['widget_height'] ?? 560) ?>">
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Launcher Icon</label>
                <select name="launcher_icon" class="form-select form-select-sm">
                  <?php foreach ($allowedIcons as $icon): ?>
                    <option value="<?= Security::escape($icon) ?>" <?= ($settings['launcher_icon'] ?? 'bi-chat-dots-fill') === $icon ? 'selected' : '' ?>><?= Security::escape($icon) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Input Placeholder</label>
                <input type="text" name="input_placeholder" maxlength="150" class="form-control form-control-sm" value="<?= Security::escape((string) ($settings['input_placeholder'] ?? 'Type your question...')) ?>">
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold">Suggested Quick-Reply Prompts (one per line, max 6)</label>
              <textarea name="suggested_questions" rows="3" class="form-control form-control-sm"><?= Security::escape(implode("\n", $suggestedQuestions)) ?></textarea>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Business Logo (PNG/JPG/WEBP, max 2MB)</label>
                <input type="file" name="business_logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                <?php if (!empty($settings['business_logo_path'])): ?>
                  <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rm-logo">
                    <label class="form-check-label small" for="rm-logo">Remove current logo</label>
                  </div>
                <?php endif; ?>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Bot Avatar (PNG/JPG/WEBP, max 2MB)</label>
                <input type="file" name="bot_avatar" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                <?php if (!empty($settings['bot_avatar_path'])): ?>
                  <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="remove_avatar" value="1" id="rm-avatar">
                    <label class="form-check-label small" for="rm-avatar">Remove current avatar</label>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="row g-3 align-items-center">
              <div class="col-sm-6">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="lead_capture_enabled" value="1" id="lead-enabled" <?= !empty($settings['lead_capture_enabled']) ? 'checked' : '' ?>>
                  <label class="form-check-label small fw-semibold" for="lead-enabled">Enable Lead Capture Form</label>
                </div>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-semibold">Lead Trigger Mode</label>
                <select name="lead_trigger_mode" class="form-select form-select-sm">
                  <option value="after_fallback" <?= ($settings['lead_trigger_mode'] ?? 'after_fallback') === 'after_fallback' ? 'selected' : '' ?>>After Fallback</option>
                  <option value="before_chat" <?= ($settings['lead_trigger_mode'] ?? '') === 'before_chat' ? 'selected' : '' ?>>Before Chat</option>
                  <option value="manual" <?= ($settings['lead_trigger_mode'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual Button</option>
                </select>
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-primary btn-sm">Save Appearance Settings</button>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="card-title h6 mb-0">Live Widget Preview</h2>
          <a href="/integration/demo?chatbot_id=<?= (int) $activeChatbot['id'] ?>" target="_blank" rel="noopener" class="small">Open Full Page Demo</a>
        </div>
        <div class="card-body bg-light">
          <div class="border rounded-3 overflow-hidden shadow-sm mx-auto" style="max-width: <?= (int) ($settings['widget_width'] ?? 380) ?>px; background: <?= Security::escape((string) ($settings['chat_bg_color'] ?? '#FFFFFF')) ?>; color: <?= Security::escape((string) ($settings['text_color'] ?? '#0F172A')) ?>;">
            <div class="p-3 text-white d-flex align-items-center justify-content-between" style="background: <?= Security::escape((string) ($settings['header_bg_color'] ?? '#0F172A')) ?>;">
              <div class="fw-semibold small"><?= Security::escape((string) $activeChatbot['name']) ?></div>
              <span class="small opacity-75">&times;</span>
            </div>
            <div class="p-3" style="min-height: 220px;">
              <div class="p-2 rounded-3 small mb-2" style="background: <?= Security::escape((string) ($settings['secondary_color'] ?? '#E2E8F0')) ?>;">
                <?= Security::escape((string) $activeChatbot['welcome_message']) ?>
              </div>
              <div class="p-2 rounded-3 small text-white ms-auto" style="max-width: 78%; background: <?= Security::escape((string) ($settings['primary_color'] ?? '#1E40AF')) ?>;">
                How can I check my order status?
              </div>
            </div>
            <div class="p-2 border-top bg-white d-flex gap-2">
              <input type="text" disabled class="form-control form-control-sm" placeholder="<?= Security::escape((string) ($settings['input_placeholder'] ?? 'Type your question...')) ?>">
              <button type="button" disabled class="btn btn-sm text-white" style="background: <?= Security::escape((string) ($settings['primary_color'] ?? '#1E40AF')) ?>;">Send</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
