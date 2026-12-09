<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$chatbotFilter = $chatbotFilter ?? null;
$report = $report ?? [];
$dailyTrend = $report['daily_trend'] ?? [];
$topQuestions = $report['top_questions'] ?? [];
$unansweredClusters = $report['unanswered_clusters'] ?? [];
?>

<div class="card shadow-sm mb-3">
  <form method="GET" action="/analytics" class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <label for="an-bot" class="form-label mb-0 fw-semibold small">Scope</label>
      <select id="an-bot" name="chatbot_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <option value="">All Chatbots</option>
        <?php foreach ($chatbots as $bot): ?>
          <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $chatbotFilter ? 'selected' : '' ?>>
            <?= Security::escape((string) $bot['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <span class="small text-body-secondary">Rule-Based Engine Performance Metrics</span>
  </form>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-lg-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="small text-body-secondary">Rule Match Rate</div>
      <div class="h3 fw-bold mb-0"><?= Security::escape((string) ($report['match_rate_pct'] ?? 0)) ?>%</div>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="small text-body-secondary">Matched / Fallback Replies</div>
      <div class="h3 fw-bold mb-0"><?= (int) ($report['matched_replies'] ?? 0) ?> / <?= (int) ($report['fallback_replies'] ?? 0) ?></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="small text-body-secondary">Total Conversations</div>
      <div class="h3 fw-bold mb-0"><?= (int) ($report['total_conversations'] ?? 0) ?></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="small text-body-secondary">Lead Conversion Rate</div>
      <div class="h3 fw-bold mb-0"><?= Security::escape((string) ($report['lead_conversion_pct'] ?? 0)) ?>%</div>
    </div></div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-header"><h2 class="card-title h6 mb-0">Matched vs Fallback Replies (Last 14 Days)</h2></div>
  <div class="card-body">
    <canvas id="cfAnalyticsChart" height="90"></canvas>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header"><h2 class="card-title h6 mb-0">Top Matched Training Questions</h2></div>
      <div class="list-group list-group-flush small">
        <?php if (empty($topQuestions)): ?>
          <div class="p-3 text-body-secondary">No matched Q&amp;As recorded yet.</div>
        <?php else: ?>
          <?php foreach ($topQuestions as $q): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold"><?= Security::escape((string) $q['question']) ?></div>
                <div class="text-body-secondary"><?= Security::escape((string) $q['chatbot_name']) ?></div>
              </div>
              <span class="font-monospace fw-semibold"><?= (int) $q['hit_count'] ?> hits</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header"><h2 class="card-title h6 mb-0">Pending Unanswered Question Clusters</h2></div>
      <div class="list-group list-group-flush small">
        <?php if (empty($unansweredClusters)): ?>
          <div class="p-3 text-body-secondary">No pending unanswered questions.</div>
        <?php else: ?>
          <?php foreach ($unansweredClusters as $u): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold"><?= Security::escape((string) $u['question']) ?></div>
                <div class="text-body-secondary"><?= Security::escape((string) $u['chatbot_name']) ?></div>
              </div>
              <span class="font-monospace fw-semibold text-warning-emphasis"><?= (int) $u['occurrence_count'] ?>x</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var canvas = document.getElementById('cfAnalyticsChart');
  if (!canvas || typeof Chart === 'undefined') return;
  var trend = <?= json_encode($dailyTrend, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  new Chart(canvas.getContext('2d'), {
    type: 'bar',
    data: {
      labels: trend.map(function (r) { return r.day_key; }),
      datasets: [
        { label: 'Matched', data: trend.map(function (r) { return Number(r.matched || 0); }), backgroundColor: '#1E40AF' },
        { label: 'Fallback', data: trend.map(function (r) { return Number(r.fallback || 0); }), backgroundColor: '#D97706' }
      ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
  });
});
</script>
