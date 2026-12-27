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
    body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
    .login-bg-green {
      background-color: #E7F3EC;
      background-image:
        linear-gradient(
          135deg,
          rgba(236, 246, 240, 0.46) 0%,
          rgba(222, 239, 229, 0.34) 52%,
          rgba(236, 246, 240, 0.50) 100%
        ),
        url("signin.png");
      background-size: cover;
      background-position: right bottom;
      background-repeat: no-repeat;
      background-attachment: fixed;
      filter: brightness(1.08) saturate(0.95);
    }
  </style>
</head>
<body class="min-h-screen bg-[#F4FBF6] text-slate-800 antialiased">
  <div class="min-h-screen grid lg:grid-cols-12">
    <aside class="hidden lg:flex lg:col-span-6 flex-col justify-between p-12 login-bg-green border-r border-emerald-200/80">
      <div class="flex items-center gap-3.5">
        <div class="relative h-12 w-12 rounded-full bg-white border border-emerald-300 shadow-sm overflow-hidden flex items-center justify-center shrink-0">
          <img
            src="logo.png"
            alt="BrgySync Logo"
            class="h-full w-full object-contain p-0.5"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
          />
          <span class="hidden font-bold tracking-tight text-[#14532D] text-sm flex items-center justify-center">
            BS
          </span>
        </div>
        <div>
          <p class="font-bold text-base tracking-tight text-[#14532D]">BrgySync</p>
          <p class="text-xs text-slate-600">Resident Profiling System</p>
        </div>
      </div>

      <div class="space-y-6 max-w-lg">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 border border-emerald-300/80 text-xs text-[#166534] font-medium">
          <span class="h-2 w-2 rounded-full bg-[#15803D]"></span>
          Authorized Municipal & Barangay Access
        </div>
        <h1 class="text-4xl font-bold tracking-tight leading-tight text-[#14532D]">
          Unified, duplicate-free barangay profiling.
        </h1>
        <p class="text-slate-600 text-base leading-relaxed">
          Manage leaders and members across Barobo, Amaga, Tambis, and custom localities with database-enforced uniqueness checks and capacity limits.
        </p>
        <div class="grid grid-cols-3 gap-4 pt-2">
          <div class="p-4 rounded-xl bg-white/75 backdrop-blur-xs border border-emerald-200/80">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">1 / Brgy</p>
            <p class="text-xs text-slate-600 mt-0.5">Leader allocation</p>
          </div>
          <div class="p-4 rounded-xl bg-white/75 backdrop-blur-xs border border-emerald-200/80">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">15 Max</p>
            <p class="text-xs text-slate-600 mt-0.5">Members per place</p>
          </div>
          <div class="p-4 rounded-xl bg-white/75 backdrop-blur-xs border border-emerald-200/80">
            <p class="text-xl font-bold text-[#14532D] tabular-nums">Global</p>
            <p class="text-xs text-slate-600 mt-0.5">Name deduplication</p>
          </div>
        </div>
      </div>

      <p class="text-xs text-slate-600">
        XAMPP · Apache · MySQLi · Protected Session Registry
      </p>
    </aside>

    <main class="lg:col-span-6 flex items-center justify-center p-6 sm:p-12 bg-white">
      <div class="w-full max-w-md space-y-8">
        <div class="flex items-center gap-3 lg:hidden">
          <div class="relative h-10 w-10 rounded-full bg-white border border-emerald-300 shadow-sm overflow-hidden flex items-center justify-center shrink-0">
            <img
              src="logo.png"
              alt="BrgySync Logo"
              class="h-full w-full object-contain p-0.5"
              onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
            />
            <span class="hidden font-bold text-sm text-[#14532D] flex items-center justify-center">BS</span>
          </div>
          <div>
            <p class="font-bold text-[#14532D]">BrgySync</p>
            <p class="text-xs text-slate-500">Resident Profiling System</p>
          </div>
        </div>

        <div class="space-y-2">
          <h2 class="text-2xl font-bold tracking-tight text-[#14532D]">Sign in to your account</h2>
          <p class="text-sm text-slate-500">Enter your administrator credentials to access the profiling dashboard.</p>
        </div>

        <?php if ($error !== ''): ?>
          <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form method="post" class="space-y-5" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf']) ?>" />

          <div class="space-y-1.5">
            <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
            <input
              id="email"
              name="email"
              type="email"
              required
              autofocus
              value="<?= htmlspecialchars($emailInput) ?>"
              placeholder="Enter your email"
              class="w-full rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#166534] focus:ring-2 focus:ring-emerald-600/15"
            />
          </div>

          <div class="space-y-1.5">
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input
              id="password"
              name="password"
              type="password"
              required
              placeholder="Enter your password"
              class="w-full rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#166534] focus:ring-2 focus:ring-emerald-600/15"
            />
          </div>

          <button
            type="submit"
            class="w-full rounded-lg bg-[#166534] hover:bg-[#14532D] active:bg-[#052E16] text-white font-semibold py-2.5 text-sm transition cursor-pointer shadow-sm"
          >
            Sign in
          </button>
        </form>
        <div class="pt-4 border-t border-emerald-100 text-xs text-slate-500">
          Authorized personnel only. Credentials are managed in MySQL.
        </div>
      </div>
    </main>
  </div>
</body>
</html>