<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<string, int> $kpis */
/** @var array<int, array<string, mixed>> $recentConversations */
/** @var array<int, array<string, mixed>> $mostUsedChatbots */
/** @var array<int, array<string, mixed>> $popularQuestions */
/** @var array<int, array<string, mixed>> $unansweredQuestions */
?>
<div class="row g-3 mb-4">
  <?php
    $cards = [
      ['Total Chatbots', $kpis['total_chatbots']],
      ['Active Chatbots', $kpis['active_chatbots']],
      ['Total Training Questions', $kpis['total_training_questions']],
      ['Total Conversations', $kpis['total_conversations']],
      ['Total Messages', $kpis['total_messages']],
      ['Total Leads', $kpis['total_leads']],
    ];
    foreach ($cards as [$label, $val]):
  ?>
    <div class="col-sm-6 col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="small text-body-secondary"><?= Security::escape($label) ?></div>
          <div class="h3 fw-bold mb-0 tabular-nums"><?= (int) $val ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold small">Most Used Chatbots</div>
      <div class="list-group list-group-flush small">
        <?php foreach ($mostUsedChatbots as $bot): ?>
          <div class="list-group-item d-flex justify-content-between">
            <span><?= Security::escape((string) $bot['name']) ?></span>
            <span class="font-monospace"><?= (int) $bot['conversations'] ?> chats</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold small">Pending Unanswered Questions</div>
      <div class="list-group list-group-flush small">
        <?php foreach ($unansweredQuestions as $uq): ?>
          <div class="list-group-item d-flex justify-content-between">
            <span><?= Security::escape((string) $uq['question']) ?></span>
            <span class="font-monospace"><?= (int) $uq['occurrence_count'] ?>x</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
