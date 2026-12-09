<?php

declare(strict_types=1);

use App\Helpers\Security;

$chatbots = $chatbots ?? [];
$leads = $leads ?? [];
$allowedStatuses = $allowedStatuses ?? [];
$chatbotFilter = $chatbotFilter ?? null;
$statusFilter = (string) ($statusFilter ?? 'all');
$search = (string) ($search ?? '');
$csrf = Security::csrfToken();
$exportQuery = http_build_query([
    'chatbot_id' => $chatbotFilter ?? '',
    'status' => $statusFilter,
    'search' => $search,
]);
?>

<div class="card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="GET" action="/leads" class="d-flex flex-wrap align-items-center gap-2">
      <select name="chatbot_id" class="form-select form-select-sm w-auto">
        <option value="">All Chatbots</option>
        <?php foreach ($chatbots as $bot): ?>
          <option value="<?= (int) $bot['id'] ?>" <?= (int) $bot['id'] === (int) $chatbotFilter ? 'selected' : '' ?>>
            <?= Security::escape((string) $bot['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-select form-select-sm w-auto">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Stages</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= Security::escape($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= Security::escape(ucfirst($st)) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="search" value="<?= Security::escape($search) ?>" class="form-control form-control-sm w-auto" placeholder="Search name, email, phone...">
      <button type="submit" class="btn btn-sm btn-primary">Filter</button>
    </form>

    <a href="/leads/export?<?= Security::escape($exportQuery) ?>" class="btn btn-sm btn-outline-dark">
      <i class="bi bi-download me-1"></i>Export CSV
    </a>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Lead Contact</th>
          <th>Chatbot</th>
          <th>Note</th>
          <th>Stage</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($leads)): ?>
          <tr><td colspan="5" class="text-center py-4 text-body-secondary">No leads match your current filter.</td></tr>
        <?php else: ?>
          <?php foreach ($leads as $lead): ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= Security::escape((string) $lead['name']) ?></div>
                <div class="text-body-secondary"><?= Security::escape((string) $lead['email']) ?><?= !empty($lead['phone']) ? ' &middot; ' . Security::escape((string) $lead['phone']) : '' ?></div>
              </td>
              <td><?= Security::escape((string) $lead['chatbot_name']) ?></td>
              <td><?= Security::escape(mb_substr((string) ($lead['message'] ?? '—'), 0, 90)) ?></td>
              <td>
                <form method="POST" action="/leads/status" class="d-flex gap-1">
                  <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                  <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($allowedStatuses as $st): ?>
                      <option value="<?= Security::escape($st) ?>" <?= $lead['status'] === $st ? 'selected' : '' ?>><?= Security::escape(ucfirst($st)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td class="text-end">
                <form method="POST" action="/leads/delete" class="m-0">
                  <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                  <button type="submit" class="btn btn-link btn-sm text-danger p-0">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
