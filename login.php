<?php
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}

if (empty($_SESSION['login_csrf'])) {
  $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = $_POST['csrf_token'] ?? '';
  $emailInput = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  $attempts = $_SESSION['login_attempts'] ?? 0;
  $lockUntil = $_SESSION['login_lock_until'] ?? 0;

  if ($lockUntil > time()) {
    $wait = $lockUntil - time();
    $error = "Too many failed sign-in attempts. Try again in {$wait} seconds.";
  } elseif (!hash_equals($_SESSION['login_csrf'], $token)) {
    $error = 'Invalid form token. Refresh the page and try again.';
  } elseif ($emailInput === '' || $password === '') {
    $error = 'Please enter both your email address and password.';
  } else {
    $stmt = $conn->prepare('SELECT id, full_name, email, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $emailInput);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password_hash'])) {
      unset($_SESSION['login_attempts'], $_SESSION['login_lock_until'], $_SESSION['login_csrf']);
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int)$user['id'];
      $_SESSION['full_name'] = $user['full_name'];
      $_SESSION['email'] = $user['email'];
      $_SESSION['role'] = 'admin';
      header('Location: index.php');
      exit;
    }

    $attempts++;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
      $_SESSION['login_lock_until'] = time() + 60;
      $_SESSION['login_attempts'] = 0;
    }
    $error = 'Invalid credentials. Check your email and password.';
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BrgySync — Sign In</title>
  <link rel="icon" type="image/png" href="logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: #f4fbf6;
      color: #0f2419;
      -webkit-font-smoothing: antialiased;
    }
    .login-shell {
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1fr;
    }
    @media (min-width: 1024px) {
      .login-shell { grid-template-columns: 1.05fr 0.95fr; }
    }
    .login-aside {
      display: none;
      flex-direction: column;
      justify-content: space-between;
      padding: 3rem;
      background-color: #e7f3ec;
      background-image:
        linear-gradient(135deg, rgba(236, 246, 240, 0.72) 0%, rgba(215, 236, 224, 0.62) 55%, rgba(236, 246, 240, 0.76) 100%),
        url("signin.png");
      background-size: cover;
      background-position: right bottom;
      background-repeat: no-repeat;
      border-right: 1px solid rgba(15, 81, 50, 0.14);
    }
    @media (min-width: 1024px) {
      .login-aside { display: flex; }
    }
    .brand-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.375rem 0.75rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(15, 81, 50, 0.2);
      color: #14532d;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .stat-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 0.875rem;
      padding-top: 0.5rem;
    }
    .stat-card {
      padding: 1rem;
      border-radius: 0.875rem;
      background: rgba(255, 255, 255, 0.88);
      border: 1px solid rgba(15, 81, 50, 0.16);
      box-shadow: 0 8px 20px -18px rgba(15, 36, 25, 0.45);
    }
    .login-main {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 1.5rem;
      background: #ffffff;
    }
    @media (min-width: 640px) {
      .login-main { padding: 3rem; }
    }
    .login-card {
      width: 100%;
      max-width: 27rem;
      background: #ffffff;
      border: 1px solid #d7e6dd;
      border-radius: 1.25rem;
      padding: 2rem;
      box-shadow: 0 18px 40px -28px rgba(15, 36, 25, 0.35);
    }
    .field-label {
      display: block;
      font-size: 0.8125rem;
      font-weight: 600;
      color: #1e3a2b;
      margin-bottom: 0.375rem;
    }
    .field-input {
      width: 100%;
      height: 2.875rem;
      padding: 0.625rem 0.875rem;
      border-radius: 0.6875rem;
      border: 1px solid #bfd4c7;
      background: #f6fbf8;
      color: #0f2419;
      font-size: 0.9375rem;
      outline: none;
      transition: border-color 140ms ease, box-shadow 140ms ease, background-color 140ms ease;
    }
    .field-input:focus {
      background: #ffffff;
      border-color: #0f5132;
      box-shadow: 0 0 0 3px rgba(15, 81, 50, 0.14);
    }
    .submit-btn {
      width: 100%;
      height: 2.95rem;
      border: 0;
      border-radius: 0.6875rem;
      background: linear-gradient(180deg, #166534 0%, #0f5132 100%);
      color: #ffffff;
      font-size: 0.9375rem;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 8px 18px -10px rgba(15, 81, 50, 0.75);
      transition: transform 120ms ease, filter 140ms ease;
    }
    .submit-btn:hover { filter: brightness(1.05); }
    .submit-btn:active { transform: translateY(1px); }
    .tabular-nums { font-variant-numeric: tabular-nums; }
  </style>
</head>
<body>
  <div class="login-shell">
    <aside class="login-aside">
      <div class="flex items-center gap-3.5">
        <div class="h-12 w-12 rounded-full bg-white border border-emerald-900/15 shadow-xs overflow-hidden flex items-center justify-center shrink-0">
          <img
            src="logo.png"
            alt="BrgySync Logo"
            class="h-full w-full object-contain p-0.5"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
          />
          <span class="hidden font-bold tracking-tight text-[#14532D] text-sm">BS</span>
        </div>
        <div>
          <p class="font-bold text-base tracking-tight text-[#14532D]">BrgySync</p>
          <p class="text-xs text-slate-600">Resident Profiling System</p>
        </div>
      </div>

      <div class="space-y-5 max-w-lg">
        <div class="brand-badge">
          <span class="h-2 w-2 rounded-full bg-[#15803D]"></span>
          Authorized Municipal & Barangay Access
        </div>
        <h1 class="text-4xl font-bold tracking-tight leading-tight text-[#14532D]">
          Unified, duplicate-free barangay profiling.
        </h1>
        <p class="text-slate-700 text-base leading-relaxed">
          Manage leaders and members across Barobo, Amaga, Tambis, and custom localities with database-enforced uniqueness checks and capacity limits.
        </p>
        <div class="stat-grid">
          <div class="stat-card">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">1 / Brgy</p>
            <p class="text-xs text-slate-600 mt-0.5">Leader allocation</p>
          </div>
          <div class="stat-card">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">15 Max</p>
            <p class="text-xs text-slate-600 mt-0.5">Members per place</p>
          </div>
          <div class="stat-card">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">Global</p>
            <p class="text-xs text-slate-600 mt-0.5">Name deduplication</p>
          </div>
        </div>
      </div>

      <p class="text-xs text-slate-600">
        XAMPP · Apache · MySQLi · Protected Session Registry
      </p>
    </aside>

    <main class="login-main">
      <div class="login-card space-y-6">
        <div class="flex items-center gap-3 lg:hidden">
          <div class="h-10 w-10 rounded-full bg-white border border-emerald-900/15 shadow-xs overflow-hidden flex items-center justify-center shrink-0">
            <img
              src="logo.png"
              alt="BrgySync Logo"
              class="h-full w-full object-contain p-0.5"
              onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
            />
            <span class="hidden font-bold text-sm text-[#14532D]">BS</span>
          </div>
          <div>
            <p class="font-bold text-[#14532D]">BrgySync</p>
            <p class="text-xs text-slate-500">Resident Profiling System</p>
          </div>
        </div>

        <div class="space-y-1.5">
          <p class="text-[11px] font-semibold uppercase tracking-widest text-[#0f5132]">Municipal Portal</p>
          <h2 class="text-2xl font-bold tracking-tight text-[#14532D]">Sign in to your account</h2>
          <p class="text-sm text-slate-500">Enter your administrator credentials to access the profiling dashboard.</p>
        </div>

        <?php if ($error !== ''): ?>
          <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form method="post" class="space-y-4" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf']) ?>" />

          <div>
            <label for="email" class="field-label">Email address</label>
            <input
              id="email"
              name="email"
              type="email"
              required
              autofocus
              value="<?= htmlspecialchars($emailInput) ?>"
              placeholder="admin@brgysync.local"
              class="field-input"
            />
          </div>

          <div>
            <label for="password" class="field-label">Password</label>
            <input
              id="password"
              name="password"
              type="password"
              required
              placeholder="Enter your password"
              class="field-input"
            />
          </div>

          <button type="submit" class="submit-btn">
            Sign in
          </button>
        </form>

        <div class="pt-3.5 border-t border-emerald-900/10 text-xs text-slate-500">
          Authorized personnel only. Credentials are managed in MySQL.
        </div>
      </div>
    </main>
  </div>
</body>
</html>