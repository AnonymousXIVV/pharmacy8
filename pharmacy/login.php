<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

rx_redirect_if_auth('/account');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email']    ?? ''));
    $password = $_POST['password'] ?? '';
    $user = rx_one('SELECT * FROM rx_users WHERE email = ? AND status = ?', [$email, 'active']);
    if ($user && rx_verify_password($password, $user['password_hash'])) {
        rx_login_user((int)$user['id']);
        header('Location: ' . ($_GET['redirect'] ?? '/account'));
        exit;
    }
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Login';
$user = null;
require __DIR__ . '/includes/header.php';
?>

<div class="min-h-[75vh] flex items-center justify-center px-4 py-16">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background:linear-gradient(135deg,#4D82F0,#2DD4BF);">
        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 2a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H9.414a1 1 0 00-.707.293L5.293 8.707A1 1 0 005 9.414V19z"/>
        </svg>
      </div>
      <h1 class="text-2xl font-bold" style="color:#DDE4F0;">Welcome back</h1>
      <p class="text-sm mt-1" style="color:#6B7A99;">Sign in to your GrandRX account</p>
    </div>

    <div class="rx-card p-7">
      <?php if ($error): ?>
        <div class="rounded-xl px-4 py-3 mb-5 text-sm flex items-center gap-2" style="background:rgba(248,113,113,0.08);border:1px solid rgba(248,113,113,0.2);color:#F87171;">
          ✕ <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="post" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Email address</label>
          <input type="email" name="email" required autocomplete="email"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="rx-input"/>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Password</label>
          <input type="password" name="password" required autocomplete="current-password" class="rx-input"/>
        </div>
        <button type="submit" class="rx-btn rx-btn-primary w-full justify-center py-3 mt-2">Sign In</button>
      </form>
    </div>

    <p class="text-center text-sm mt-5" style="color:#6B7A99;">
      Don't have an account?
      <a href="/register" style="color:#4D82F0;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Create one free</a>
    </p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
