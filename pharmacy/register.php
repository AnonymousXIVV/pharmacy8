<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

rx_redirect_if_auth('/account');
$errors = []; $vals = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vals['name']  = trim($_POST['name']  ?? '');
    $vals['email'] = strtolower(trim($_POST['email'] ?? ''));
    $vals['phone'] = trim($_POST['phone'] ?? '');
    $password      = $_POST['password']  ?? '';
    $password2     = $_POST['password2'] ?? '';

    if (!$vals['name'])  $errors[] = 'Full name is required.';
    if (!filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $password2) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        if (rx_one('SELECT id FROM rx_users WHERE email = ?', [$vals['email']])) {
            $errors[] = 'An account with that email already exists.';
        } else {
            $userId = rx_exec('INSERT INTO rx_users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)',
                [$vals['name'], $vals['email'], $vals['phone'] ?: null, rx_hash_password($password)]);
            rx_login_user($userId);
            rx_flash_set('success', 'Account created! Welcome to GrandRX, ' . $vals['name'] . '.');
            header('Location: /account'); exit;
        }
    }
}

$pageTitle = 'Create Account';
$user = null;
require __DIR__ . '/includes/header.php';
?>

<div class="min-h-[75vh] flex items-center justify-center px-4 py-16">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background:linear-gradient(135deg,#4D82F0,#2DD4BF);">
        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
        </svg>
      </div>
      <h1 class="text-2xl font-bold" style="color:#DDE4F0;">Create your account</h1>
      <p class="text-sm mt-1" style="color:#6B7A99;">Join GrandRX for fast, trusted delivery</p>
    </div>

    <div class="rx-card p-7">
      <?php if (!empty($errors)): ?>
        <div class="rounded-xl px-4 py-3 mb-5 space-y-1" style="background:rgba(248,113,113,0.08);border:1px solid rgba(248,113,113,0.2);color:#F87171;">
          <?php foreach ($errors as $e): ?><p class="text-sm">✕ <?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Full Name *</label>
          <input type="text" name="name" required autocomplete="name" value="<?= htmlspecialchars($vals['name'] ?? '') ?>" class="rx-input"/>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Email Address *</label>
          <input type="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($vals['email'] ?? '') ?>" class="rx-input"/>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Phone (optional)</label>
          <input type="tel" name="phone" autocomplete="tel" value="<?= htmlspecialchars($vals['phone'] ?? '') ?>" class="rx-input"/>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Password *</label>
          <input type="password" name="password" required autocomplete="new-password" minlength="8" class="rx-input"/>
          <p class="text-xs mt-1" style="color:#3D4A65;">Minimum 8 characters</p>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Confirm Password *</label>
          <input type="password" name="password2" required autocomplete="new-password" class="rx-input"/>
        </div>
        <button type="submit" class="rx-btn rx-btn-primary w-full justify-center py-3 mt-2">Create Account</button>
      </form>
    </div>

    <p class="text-center text-sm mt-5" style="color:#6B7A99;">
      Already have an account?
      <a href="/login" style="color:#4D82F0;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Sign in</a>
    </p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
