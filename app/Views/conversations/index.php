<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$conversations = $conversations ?? [];
$activeConversation = $activeConversation ?? null;
$messages = $messages ?? [];
$chatbotFilter = $chatbotFilter ?? null;
$statusFilter = (string) ($statusFilter ?? 'all');
$search = (string) ($search ?? '');
$csrf = Security::csrfToken();
?>

<div class="card shadow-sm mb-3">
  <form method="GET" action="/conversations" class="card-body d-flex flex-wrap align-items-center gap-2">
    <select name="chatbot_id" class="form-select form-select-sm w-auto">
      <option value="">All Chatbots</option>
      <?php foreach ($chatbots as $bot): ?>
        <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $chatbotFilter ? 'selected' : '' ?>>
          <?= Security::escape((string) $bot['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select form-select-sm w-auto">
      <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
      <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
      <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
      <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Archived</option>
    </select>
    <input type="text" name="search" value="<?= Security::escape($search) ?>" class="form-control form-control-sm w-auto" placeholder="Search visitor or email...">
    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header"><h2 class="card-title h6 mb-0">Conversation History (<?= count($conversations) ?>)</h2></div>
      <div class="list-group list-group-flush">
        <?php if (empty($conversations)): ?>
          <div class="p-4 text-center small text-body-secondary">No conversations match your filter.</div>
        <?php else: ?>
          <?php foreach ($conversations as $conv): ?>
            <?php $isSelected = $activeConversation !== null && (int) $activeConversation['id'] === (int) $conv['id']; ?>
            <a href="/conversations?id=<?= (int) $conv['id'] ?>" class="list-group-item list-group-item-action <?= $isSelected ? 'active' : '' ?>">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="small"><?= Security::escape((string) ($conv['visitor_name'] ?: $conv['visitor_id'])) ?></strong>
                <span class="small"><?= Security::escape(ucfirst((string) $conv['status'])) ?></span>
              </div>
              <div class="small opacity-75"><?= Security::escape((string) $conv['chatbot_name']) ?> &middot; <?= (int) $conv['message_count'] ?> msgs</div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <?php if ($activeConversation === null): ?>
      <div class="card shadow-sm"><div class="card-body text-center py-5 small text-body-secondary">Select a conversation to inspect its transcript and rule-based match scores.</div></div>
    <?php else: ?>
      <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h2 class="card-title h6 mb-0"><?= Security::escape((string) ($activeConversation['visitor_name'] ?: $activeConversation['visitor_id'])) ?></h2>
            <div class="small text-body-secondary"><?= Security::escape((string) $activeConversation['chatbot_name']) ?></div>
          </div>
          <form method="POST" action="/conversations/status" class="d-flex gap-2">
            <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int) $activeConversation['id'] ?>">
            <select name="status" class="form-select form-select-sm">
              <?php foreach (['open', 'resolved', 'archived'] as $st): ?>
                <option value="<?= $st ?>" <?= $activeConversation['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
          </form>
        </div>

        <div class="card-body bg-light">
          <?php
          $lastVisitorText = '';
          foreach ($messages as $m):
              if ($m['sender_type'] === 'visitor') {
                  $lastVisitorText = (string) $m['message'];
              }
          ?>
            <div class="mb-3 p-3 rounded border bg-white">
              <div class="d-flex justify-content-between small mb-1">
                <strong class="<?= $m['sender_type'] === 'visitor' ? 'text-primary' : 'text-dark' ?>"><?= $m['sender_type'] === 'visitor' ? 'Visitor' : 'Bot' ?></strong>
                <?php if ($m['sender_type'] === 'bot' && $m['match_type'] !== null): ?>
                  <span class="font-monospace <?= $m['match_type'] === 'fallback' ? 'text-warning-emphasis' : 'text-success' ?>">
                    Score: <?= Security::escape((string) ($m['match_score'] ?? 0)) ?> (<?= Security::escape((string) $m['match_type']) ?>)
                  </span>
                <?php endif; ?>
              </div>
              <div class="small"><?= Security::escape((string) $m['message']) ?></div>

              <?php if ($m['sender_type'] === 'bot' && $m['match_type'] === 'fallback' && $lastVisitorText !== ''): ?>
                <form method="POST" action="/conversations/convert-training" class="mt-2 pt-2 border-top">
                  <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                  <input type="hidden" name="conversation_id" value="<?= (int) $activeConversation['id'] ?>">
                  <input type="hidden" name="question" value="<?= Security::escape($lastVisitorText) ?>">
                  <div class="small fw-semibold mb-1">Convert Fallback to Active Training Q&amp;A:</div>
                  <div class="input-group input-group-sm">
                    <input type="text" name="answer" required class="form-control" placeholder="Type approved answer for: <?= Security::escape($lastVisitorText) ?>">
                    <button type="submit" class="btn btn-dark">Save to Training</button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
