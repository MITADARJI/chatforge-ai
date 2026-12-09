<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<int, array<string, mixed>> $chatbots */
/** @var array<string, mixed>|null $selectedChatbot */
/** @var int $activeTrainingCount */
/** @var array<int, string> $sampleQuestions */
/** @var array<int, array<string, mixed>> $unanswered */

$csrfToken = Security::csrfToken();
$samples = is_array($sampleQuestions ?? null) ? array_slice($sampleQuestions, 0, 3) : [];
?>
<?php if ($selectedChatbot === null): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <p class="text-body-secondary mb-3">Create a chatbot and add Q&amp;A training data before testing in the Playground.</p>
      <a href="/chatbots/create" class="btn btn-primary btn-sm">Create Chatbot</a>
    </div>
  </div>
<?php else: ?>
  <?php
    $botId = (int) $selectedChatbot['id'];
    $botName = (string) $selectedChatbot['name'];
    $defaultThreshold = (int) ($selectedChatbot['matching_threshold'] ?? 70);
  ?>
  <div class="card mb-3">
    <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
      <form method="GET" action="/playground" class="d-flex flex-wrap align-items-center gap-2 m-0">
        <label for="pg-chatbot-select" class="small fw-semibold mb-0 text-body-secondary">Active Chatbot</label>
        <select id="pg-chatbot-select" name="chatbot_id" class="form-select form-select-sm w-auto fw-medium" onchange="this.form.submit()">
          <?php foreach ($chatbots as $bot): ?>
            <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === $botId ? 'selected' : '' ?>>
              <?= Security::escape((string) $bot['name']) ?> (<?= Security::escape((string) $bot['public_id']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <div class="d-flex flex-wrap align-items-center gap-3 small">
        <div class="d-flex align-items-center gap-2">
          <label for="pg-threshold-range" class="mb-0 text-body-secondary">Test Threshold</label>
          <input type="range" id="pg-threshold-range" min="30" max="100" value="<?= $defaultThreshold ?>" class="form-range" style="width: 110px;">
          <strong id="pg-threshold-label" class="font-monospace"><?= $defaultThreshold ?>%</strong>
        </div>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" id="pg-typo-toggle" checked>
          <label class="form-check-label" for="pg-typo-toggle">Typo Tolerance</label>
        </div>
        <span class="text-body-secondary">Active Q&amp;As: <strong class="text-body font-monospace"><?= $activeTrainingCount ?></strong></span>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card h-100 d-flex flex-column">
        <div class="card-header d-flex align-items-center justify-content-between gap-3">
          <div class="min-w-0">
            <h2 class="card-title mb-0"><?= Security::escape($botName) ?></h2>
            <div class="small text-body-secondary mt-1">Isolated Rule-Based Engine &middot; Zero External AI</div>
          </div>
          <button type="button" id="pg-clear-chat" class="btn btn-outline-secondary btn-sm flex-shrink-0">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Clear Chat
          </button>
        </div>

        <div id="pg-chat-stream" class="cf-pg-stream">
          <div class="cf-pg-bot-bubble">
            <div class="fw-semibold small mb-1" style="color: #1E40AF;"><?= Security::escape($botName) ?></div>
            <div style="white-space: pre-line;"><?= Security::escape((string) $selectedChatbot['welcome_message']) ?></div>
          </div>
        </div>

        <?php if (!empty($samples)): ?>
          <div class="cf-pg-quickbar">
            <span class="small fw-semibold text-body-secondary me-1" style="font-size: 0.72rem;">Quick test:</span>
            <?php foreach ($samples as $sampleQ): ?>
              <button type="button" class="cf-pg-quick-btn" data-sample="<?= Security::escape($sampleQ) ?>">
                <?= Security::escape($sampleQ) ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form id="pg-chat-form" class="card-footer d-flex gap-2">
          <input type="text" id="pg-query-input" class="form-control" placeholder="Ask <?= Security::escape($botName) ?> a test question..." maxlength="500" required>
          <button type="submit" class="btn btn-primary text-nowrap px-3">
            <i class="bi bi-send me-1"></i>Test Question
          </button>
        </form>
      </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h2 class="card-title mb-0">Match Diagnostics</h2>
          <span id="pg-diag-badge" class="small fw-semibold"></span>
        </div>
        <div id="pg-diagnostics" class="card-body small">
          <p class="text-body-secondary mb-0">Send a test question in the Playground to inspect text normalization, confidence score, strategy selection, matched keywords, and top candidate rankings.</p>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title mb-0">Quick-Add to Training Center</h2>
        </div>
        <form method="POST" action="/playground/quick-train" class="card-body small">
          <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
          <input type="hidden" name="chatbot_id" value="<?= $botId ?>">
          <div class="mb-2">
            <label for="qt-question" class="form-label fw-semibold">Question *</label>
            <input type="text" id="qt-question" name="question" class="form-control form-control-sm" placeholder="Visitor question to train..." required>
          </div>
          <div class="mb-2">
            <label for="qt-answer" class="form-label fw-semibold">Approved Answer *</label>
            <textarea id="qt-answer" name="answer" rows="2" class="form-control form-control-sm" placeholder="Exact trained response..." required></textarea>
          </div>
          <div class="mb-3">
            <label for="qt-keywords" class="form-label fw-semibold">Keywords (comma-separated)</label>
            <input type="text" id="qt-keywords" name="keywords" class="form-control form-control-sm" placeholder="optional keywords">
          </div>
          <button type="submit" class="btn btn-dark btn-sm">Save to Training Center</button>
        </form>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const form = document.getElementById('pg-chat-form');
    const input = document.getElementById('pg-query-input');
    const stream = document.getElementById('pg-chat-stream');
    const diag = document.getElementById('pg-diagnostics');
    const diagBadge = document.getElementById('pg-diag-badge');
    const range = document.getElementById('pg-threshold-range');
    const rangeLabel = document.getElementById('pg-threshold-label');
    const typoToggle = document.getElementById('pg-typo-toggle');
    const clearBtn = document.getElementById('pg-clear-chat');
    const qtQuestion = document.getElementById('qt-question');
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const botId = <?= $botId ?>;
    const botName = <?= json_encode($botName, JSON_UNESCAPED_UNICODE) ?>;

    range.addEventListener('input', function () { rangeLabel.textContent = range.value + '%'; });

    clearBtn.addEventListener('click', function () {
      while (stream.children.length > 1) stream.removeChild(stream.lastChild);
      diagBadge.textContent = '';
      diag.textContent = 'Send a test question in the Playground to inspect text normalization, confidence score, strategy selection, matched keywords, and top candidate rankings.';
    });

    function renderDiagnostics(r) {
      diag.textContent = '';
      diagBadge.textContent = r.matched ? 'Above Threshold' : 'Below Threshold';
      diagBadge.style.color = r.matched ? '#059669' : '#B45309';

      const scoreHead = document.createElement('div');
      scoreHead.className = 'd-flex justify-content-between align-items-center small';
      const scoreLbl = document.createElement('span');
      scoreLbl.className = 'text-body-secondary';
      scoreLbl.textContent = 'Confidence Score';
      const scoreNum = document.createElement('span');
      scoreNum.className = 'font-monospace fw-bold';
      scoreNum.textContent = r.score + ' / ' + r.threshold + ' required';
      scoreHead.appendChild(scoreLbl);
      scoreHead.appendChild(scoreNum);
      diag.appendChild(scoreHead);

      const track = document.createElement('div');
      track.className = 'cf-diag-track';
      const fill = document.createElement('div');
      fill.className = 'cf-diag-fill';
      fill.style.width = Math.max(0, Math.min(100, Number(r.score || 0))) + '%';
      fill.style.backgroundColor = r.matched ? '#059669' : '#D97706';
      track.appendChild(fill);
      diag.appendChild(track);

      function addRow(label, value, isMono) {
        const row = document.createElement('div');
        row.className = 'cf-diag-row';
        const l = document.createElement('span');
        l.className = 'cf-diag-label';
        l.textContent = label;
        const v = document.createElement('span');
        v.className = 'cf-diag-val' + (isMono ? ' font-monospace fw-normal' : '');
        v.textContent = value;
        row.appendChild(l);
        row.appendChild(v);
        diag.appendChild(row);
      }

      addRow('Winning Strategy', String(r.match_type || 'none'), false);
      addRow('Normalized Query', String(r.normalized_query || '—'), true);
      const signals = Array.isArray(r.matched_keywords) && r.matched_keywords.length > 0
        ? r.matched_keywords.join(', ')
        : 'None';
      addRow('Matched Signals', signals, true);

      if (Array.isArray(r.candidates) && r.candidates.length > 0) {
        const divider = document.createElement('div');
        divider.className = 'border-top mt-2 pt-2';
        const sub = document.createElement('div');
        sub.className = 'fw-semibold small mb-1 text-dark';
        sub.textContent = 'Top Active Candidates (' + botName + ')';
        divider.appendChild(sub);
        r.candidates.slice(0, 5).forEach(function (c) {
          const item = document.createElement('div');
          item.className = 'd-flex justify-content-between gap-2 py-1 small';
          const q = document.createElement('span');
          q.className = 'text-body-secondary text-truncate';
          q.textContent = String(c.question || '');
          const s = document.createElement('span');
          s.className = 'font-monospace text-nowrap';
          s.textContent = String(c.score || 0) + ' (' + String(c.match_type || 'none') + ')';
          item.appendChild(q);
          item.appendChild(s);
          divider.appendChild(item);
        });
        diag.appendChild(divider);
      }
    }

    async function sendQuestion(question) {
      const trimmed = question.trim();
      if (!trimmed) return;
      input.value = '';

      const userRow = document.createElement('div');
      userRow.className = 'd-flex justify-content-end mb-3';
      const userBubble = document.createElement('div');
      userBubble.className = 'cf-pg-user-bubble cf-pg-in';
      userBubble.textContent = trimmed;
      userRow.appendChild(userBubble);
      stream.appendChild(userRow);

      const typingBubble = document.createElement('div');
      typingBubble.className = 'cf-pg-typing cf-pg-in';
      typingBubble.setAttribute('role', 'status');
      typingBubble.setAttribute('aria-label', 'Typing reply');
      const nameSpan = document.createElement('span');
      nameSpan.className = 'fw-medium';
      nameSpan.textContent = botName;
      typingBubble.appendChild(nameSpan);
      const dotsWrap = document.createElement('span');
      dotsWrap.className = 'd-inline-flex align-items-center gap-1';
      for (let i = 0; i < 3; i++) {
        const dot = document.createElement('span');
        dot.className = 'cf-pg-dot';
        dotsWrap.appendChild(dot);
      }
      typingBubble.appendChild(dotsWrap);
      stream.appendChild(typingBubble);
      stream.scrollTop = stream.scrollHeight;

      const body = new URLSearchParams({
        _csrf_token: csrf,
        chatbot_id: String(botId),
        question: trimmed,
        threshold_override: String(range.value),
        typo_tolerance: typoToggle.checked ? '1' : '0'
      });

      const [res] = await Promise.all([
        fetch(<?= json_encode(\App\Helpers\View::url('/playground/test')) ?>, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() }),
        new Promise(function (resolve) { setTimeout(resolve, 420); })
      ]);
      if (typingBubble.parentNode) typingBubble.parentNode.removeChild(typingBubble);

      const data = await res.json();
      if (!data.ok || !data.result) return;
      const r = data.result;
      if (!r.matched) qtQuestion.value = trimmed;

      const bubble = document.createElement('div');
      bubble.className = 'cf-pg-bot-bubble cf-pg-in';
      const head = document.createElement('div');
      head.className = 'd-flex justify-content-between align-items-center gap-2 mb-1 small';
      const title = document.createElement('span');
      title.className = 'fw-semibold text-dark';
      title.textContent = botName;
      const badge = document.createElement('span');
      badge.className = 'font-monospace fw-semibold';
      badge.style.fontSize = '0.75rem';
      badge.style.color = r.matched ? '#059669' : '#B45309';
      badge.textContent = (r.matched ? 'Matched · ' : 'Fallback · ') + r.score + '/' + r.threshold + ' (' + r.match_type + ')';
      head.appendChild(title);
      head.appendChild(badge);
      const text = document.createElement('div');
      text.style.whiteSpace = 'pre-line';
      text.textContent = String(r.answer || '');
      bubble.appendChild(head);
      bubble.appendChild(text);
      stream.appendChild(bubble);
      stream.scrollTop = stream.scrollHeight;

      renderDiagnostics(r);
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      sendQuestion(input.value);
    });

    document.querySelectorAll('.cf-pg-quick-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        sendQuestion(btn.getAttribute('data-sample') || '');
      });
    });
  })();
  </script>
<?php endif; ?>
