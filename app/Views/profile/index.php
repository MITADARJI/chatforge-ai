<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var array<string, mixed>|null $user */
$csrfToken = Security::csrfToken();
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold small">Administrator Profile</div>
      <form method="POST" action="/profile/update" class="card-body">
        <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
        <div class="mb-3">
          <label for="profile-name" class="form-label small fw-semibold">Full Name</label>
          <input type="text" id="profile-name" name="name" class="form-control" value="<?= Security::escape((string) ($user['name'] ?? '')) ?>" required>
        </div>
        <div class="mb-3">
          <label for="profile-email" class="form-label small fw-semibold">Email Address</label>
          <input type="email" id="profile-email" name="email" class="form-control" value="<?= Security::escape((string) ($user['email'] ?? '')) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Save Profile</button>
      </form>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold small">Change Password</div>
      <form method="POST" action="/profile/password" class="card-body">
        <input type="hidden" name="_csrf_token" value="<?= Security::escape($csrfToken) ?>">
        <div class="mb-3">
          <label for="cur-pw" class="form-label small fw-semibold">Current Password</label>
          <input type="password" id="cur-pw" name="current_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label for="new-pw" class="form-label small fw-semibold">New Password (min 10 chars)</label>
          <input type="password" id="new-pw" name="new_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label for="conf-pw" class="form-label small fw-semibold">Confirm Password</label>
          <input type="password" id="conf-pw" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-dark btn-sm">Update Password</button>
      </form>
    </div>
  </div>
</div>
