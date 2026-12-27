<?php
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$adminName = $_SESSION['full_name'] ?? 'BrgySync Admin';
$csrfToken = $_SESSION['csrf_token'];

$page = $_GET['page'] ?? 'home';
if (!in_array($page, ['home', 'barangays', 'about'], true)) {
  $page = 'home';
}

$requestedFolderId = isset($_GET['folder']) ? (int)$_GET['folder'] : 0;

$barangays = [];
$resPlaces = $conn->query('SELECT id, name FROM barangays ORDER BY name ASC');
if ($resPlaces) {
  while ($row = $resPlaces->fetch_assoc()) {
    $barangays[] = [
      'id' => (int)$row['id'],
      'name' => (string)$row['name'],
    ];
  }
}

$profiles = [];
$cols = [];
$colRes = $conn->query('SHOW COLUMNS FROM brgysync_profiles');
if ($colRes) {
  while ($c = $colRes->fetch_assoc()) {
    $cols[] = $c['Field'];
  }
}
$designationExpr = in_array('designation', $cols, true)
  ? 'designation'
  : (in_array('role', $cols, true) ? 'role AS designation' : "'Member' AS designation");
$batchExpr = in_array('batch_label', $cols, true) ? 'batch_label' : "'Batch 1' AS batch_label";
$leaderExpr = in_array('listed_by_leader', $cols, true) ? 'listed_by_leader' : "'' AS listed_by_leader";

$resProfiles = $conn->query(
  "SELECT id, barangay_id, full_name, {$designationExpr}, {$batchExpr}, {$leaderExpr}, sex, birth_date, purok
   FROM brgysync_profiles
   ORDER BY full_name ASC"
);
if ($resProfiles) {
  while ($row = $resProfiles->fetch_assoc()) {
    $profiles[] = [
      'id' => (int)$row['id'],
      'barangay_id' => (int)$row['barangay_id'],
      'full_name' => (string)$row['full_name'],
      'designation' => (string)($row['designation'] ?? 'Member'),
      'batch_label' => (string)($row['batch_label'] ?? 'Batch 1'),
      'listed_by_leader' => (string)($row['listed_by_leader'] ?? ''),
      'sex' => (string)($row['sex'] ?? ''),
      'birth_date' => (string)($row['birth_date'] ?? ''),
      'purok' => (string)($row['purok'] ?? ''),
    ];
  }
}

$activeId = $barangays[0]['id'] ?? 0;
if ($requestedFolderId > 0) {
  foreach ($barangays as $b) {
    if ($b['id'] === $requestedFolderId) {
      $activeId = $b['id'];
      break;
    }
  }
} else {
  if (!empty($_SESSION['active_folder_id'])) {
    $sessionFolderId = (int) $_SESSION['active_folder_id'];
    foreach ($barangays as $b) {
      if ((int) $b['id'] === $sessionFolderId) {
        $activeId = $b['id'];
        break;
      }
    }
  } else {
    foreach ($barangays as $b) {
      if (strcasecmp($b['name'], 'Amaga') === 0) {
        $activeId = $b['id'];
        break;
      }
    }
  }
}

function navClass(bool $active): string {
  return $active
    ? 'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-[#166534] text-white shadow-sm'
    : 'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-white/85 hover:bg-white border border-emerald-200 text-[#14532D]';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BrgySync Registry — <?= ucfirst($page) ?></title>
  <link rel="icon" type="image/png" href="logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root {
      --bg-canvas: #f3f7f4;
      --surface: #ffffff;
      --border-soft: #d4e5da;
      --ink-primary: #0f291e;
      --accent: #14532d;
    }
    html, body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      overflow-x: hidden;
      background: radial-gradient(circle at top right, #e6f2ea 0%, var(--bg-canvas) 55%);
      color: var(--ink-primary);
      -webkit-font-smoothing: antialiased;
    }
    #searchDropdown, #previewFolderList {
      -webkit-overflow-scrolling: touch;
    }
    #activeFolderCard, #kpiCarouselViewport {
      touch-action: pan-y;
      user-select: none;
    }
    .surface-card {
      border-color: var(--border-soft);
      box-shadow: 0 1px 2px rgba(15, 41, 30, 0.04), 0 10px 24px -18px rgba(15, 41, 30, 0.24);
    }
    .kpi-accent {
      border-left: 3px solid var(--accent);
    }
    a, button {
      transition: background-color 140ms ease, border-color 140ms ease, transform 140ms ease, box-shadow 140ms ease;
    }
    button:active, a.rounded-lg:active {
      transform: translateY(1px);
    }
    [data-profile-row-id] {
      scroll-margin-top: 7.5rem;
    }
    @media print {
      .no-print { display: none !important; }
      body { background: #ffffff !important; }
    }
  </style>
</head>
<body class="min-h-screen text-slate-800 antialiased">
  <header class="no-print sticky top-0 z-20 bg-[#DCECE2]/92 backdrop-blur-md border-b border-emerald-200/80 shadow-xs">
    <div class="w-full h-14 sm:h-16 overflow-hidden border-b border-emerald-300/80 bg-[#14532D]">
    <img
      src="Hugpong%20Surigao%20Green%20Banner.png"
      alt="Hugpong Surigao Banner"
      class="w-full h-full object-cover object-center scale-110"
      onerror="this.parentElement.classList.add('hidden');"
    />
  </div>
    <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
      <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
        <div class="relative h-9 w-9 sm:h-11 sm:w-11 rounded-full bg-white border border-emerald-300 shadow-sm overflow-hidden flex items-center justify-center shrink-0">
          <img
            src="logo.png"
            alt="BrgySync Logo"
            class="h-full w-full object-contain p-0.5"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
          />
          <span class="hidden font-bold tracking-tight text-[#14532D] text-sm">BS</span>
        </div>
        
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="font-bold text-sm sm:text-lg tracking-tight text-[#14532D] truncate">BrgySync Registry</h1>
            <span class="px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-white/95 border border-emerald-300 text-[#166534]">
              Unique Lock Active
            </span>
          </div>
          <p class="text-[11px] sm:text-xs text-slate-600 truncate">Municipality of Barobo · Multi-Barangay Resident Profiling</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 w-full sm:w-auto justify-start sm:justify-end">
        <span class="hidden md:inline-flex items-center px-3 py-1.5 rounded-lg bg-white/90 border border-emerald-200 text-xs font-medium text-[#14532D]">
          <span class="inline-block h-2 w-2 rounded-full bg-emerald-600 mr-1.5"></span>
          <?= htmlspecialchars($adminName) ?>
        </span>
        <?php if ($page === 'barangays'): ?>
          <button
            type="button"
            id="openBulkImportBtn"
            class="min-h-[38px] px-3 sm:px-3.5 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-xs font-semibold text-white transition cursor-pointer"
          >
            Import Batch
          </button>
          <button
            type="button"
            id="exportCsvBtn"
            class="min-h-[38px] px-3 sm:px-3.5 py-2 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-300 text-xs font-semibold text-[#14532D] transition cursor-pointer"
          >
            Export CSV
          </button>
          <button
            type="button"
            onclick="window.print()"
            class="min-h-[38px] px-3 sm:px-3.5 py-2 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-300 text-xs font-semibold text-[#14532D] transition cursor-pointer"
          >
            Print Roster
          </button>
        <?php endif; ?>
        <a
          href="logout.php"
          class="min-h-[38px] inline-flex items-center px-3 sm:px-3.5 py-2 rounded-lg bg-white hover:bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 transition"
        >
          Sign Out
        </a>
      </div>
    </div>

    <nav class="max-w-7xl mx-auto px-3 sm:px-6 pb-2.5 flex items-center gap-1.5 overflow-x-auto">
      <a href="index.php?page=home" class="<?= navClass($page === 'home') ?>">Home</a>
      <a href="index.php?page=barangays" class="<?= navClass($page === 'barangays') ?>">Barangays</a>
      <a href="entry.php" class="<?= navClass(false) ?>">Register</a>
      <a href="index.php?page=about" class="<?= navClass($page === 'about') ?>">About</a>
    </nav>
  </header>

  <main class="max-w-7xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
    <div id="toastBanner" class="no-print hidden rounded-xl border px-4 py-3 text-sm font-medium"></div>

    <?php if ($page === 'home'): ?>
      <section class="surface-card rounded-2xl bg-white border border-emerald-200/80 p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5 max-w-2xl">
          <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#14532D]">Welcome to BrgySync</h2>
          <p class="text-xs sm:text-sm text-slate-600">
            Manage multi-barangay resident records for the Municipality of Barobo with global duplicate prevention, per-batch quotas, and fast folder browsing.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?page=barangays" class="px-4 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-xs font-semibold transition shadow-sm">
            Open Barangay Folders
          </a>
          <a href="entry.php" class="px-4 py-2.5 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-300 text-[#14532D] text-xs font-semibold transition">
            + Register Resident
          </a>
        </div>
      </section>

      <section class="grid grid-cols-1 lg:grid-cols-4 gap-3 sm:gap-4 items-stretch">
        <div class="surface-card lg:col-span-3 rounded-2xl bg-white/80 border border-emerald-200/80 p-2.5 sm:p-3 space-y-2">
          <div class="flex items-center justify-between gap-2 px-1">
            <span id="kpiSlideLabel" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
              Registry Overview · Synced with Active Folder
            </span>
            <span
              id="folderQuotaBadge"
              class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-900"
            >
              Ready
            </span>
          </div>

          <div
            id="kpiCarouselViewport"
            tabindex="0"
            class="overflow-hidden rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-600/30"
          >
            <div
              id="kpiCarouselTrack"
              class="flex transition-transform duration-300 ease-out will-change-transform"
              data-slide="0"
            >
              <div class="w-full shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Registered Places</p>
                  <p id="kpiPlaces" class="mt-1 sm:mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#14532D] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Active barangay folders</p>
                </div>
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Assigned Leaders</p>
                  <p id="kpiLeaders" class="mt-1 sm:mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#14532D] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Per batch / folder</p>
                </div>
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Members</p>
                  <p id="kpiMembers" class="mt-1 sm:mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#14532D] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Min 10 / Max 15 per batch</p>
                </div>
              </div>

              <div class="w-full shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Folder Members</p>
                  <p id="kpiFolderMembers" class="mt-1 sm:mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#14532D] tabular-nums">0</p>
                  <p id="kpiFolderPlaceSub" class="mt-1 text-[11px] sm:text-xs text-slate-500 truncate">Active barangay</p>
                </div>
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Folder Leader</p>
                  <p id="kpiFolderLeader" class="mt-1 sm:mt-1.5 text-lg sm:text-xl font-bold text-[#14532D] truncate">Unassigned</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Per batch / folder</p>
                </div>
                <div class="kpi-accent rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 shadow-xs">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Quota Status</p>
                  <p id="kpiFolderQuota" class="mt-1 sm:mt-1.5 text-lg sm:text-xl font-bold text-[#14532D] truncate">—</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Target: 10–15 per batch</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          id="activeFolderCard"
          tabindex="0"
          aria-label="Active Folder — swipe or use arrows to browse barangays"
          class="surface-card rounded-2xl bg-white border border-emerald-200/80 p-3.5 sm:p-4 flex flex-col justify-between focus:outline-none focus:ring-2 focus:ring-emerald-600/30"
        >
          <div class="flex items-center justify-between gap-1.5">
            <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Active Folder</p>
            <div class="flex items-center gap-1">
              <span id="kpiActiveIndex" class="text-[10px] font-semibold text-slate-400 tabular-nums mr-0.5">0/0</span>
              <select
                id="activeFolderJump"
                aria-label="Jump to barangay folder"
                class="rounded-md border border-emerald-200 bg-[#F7FCF8] px-1.5 py-0.5 text-[10px] font-semibold text-[#14532D] max-w-[110px]"
              ></select>
              <button
                type="button"
                id="prevFolderBtn"
                aria-label="Previous barangay"
                class="h-6 w-6 rounded-md border border-emerald-200 bg-[#F7FCF8] hover:bg-[#DCECE2] text-[#14532D] text-xs font-bold flex items-center justify-center cursor-pointer"
              >
                ‹
              </button>
              <button
                type="button"
                id="nextFolderBtn"
                aria-label="Next barangay"
                class="h-6 w-6 rounded-md border border-emerald-200 bg-[#F7FCF8] hover:bg-[#DCECE2] text-[#14532D] text-xs font-bold flex items-center justify-center cursor-pointer"
              >
                ›
              </button>
            </div>
          </div>

          <div class="mt-1">
            <p id="kpiActiveName" class="text-xl sm:text-2xl font-bold tracking-tight text-[#14532D] truncate">—</p>
            <p id="kpiActiveCap" class="mt-0.5 text-[11px] sm:text-xs text-slate-500 tabular-nums">0 members</p>
          </div>

          <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
            <span id="kpiActiveLeader" class="text-slate-600 truncate">Leader: Unassigned</span>
            <a id="kpiActiveLink" href="index.php?page=barangays" class="shrink-0 font-semibold text-[#166534] hover:underline">
              Open →
            </a>
          </div>
        </div>
      </section>

    <?php elseif ($page === 'about'): ?>
      <section class="surface-card rounded-2xl bg-white border border-emerald-200/80 p-5 sm:p-6 space-y-5">
        <div>
          <h2 class="text-xl font-bold tracking-tight text-[#14532D]">About BrgySync</h2>
          <p class="text-xs sm:text-sm text-slate-600 mt-1">
            BrgySync is a multi-barangay resident profiling and folder management system built for the Municipality of Barobo.
          </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div class="rounded-xl bg-[#F7FCF8] border border-emerald-200 p-4 space-y-1">
            <h3 class="text-sm font-bold text-[#14532D]">Unique Lock Protection</h3>
            <p class="text-xs text-slate-600">Normalized names and first/last name signatures are checked globally across all barangays to block duplicate resident records.</p>
          </div>
          <div class="rounded-xl bg-[#F7FCF8] border border-emerald-200 p-4 space-y-1">
            <h3 class="text-sm font-bold text-[#14532D]">Per-Batch Quotas</h3>
            <p class="text-xs text-slate-600">Every batch inside a barangay folder tracks its own leader and 10 minimum to 15 maximum member quota.</p>
          </div>
          <div class="rounded-xl bg-[#F7FCF8] border border-emerald-200 p-4 space-y-1">
            <h3 class="text-sm font-bold text-[#14532D]">Fast Search & Exports</h3>
            <p class="text-xs text-slate-600">Filter residents instantly by name, purok, or designation, edit inline via modal, print rosters, or export clean CSV files.</p>
          </div>
        </div>
      </section>
    <?php else: ?>
      <section class="surface-card rounded-2xl bg-white border border-emerald-200/80 p-4 sm:p-5 space-y-4 sm:space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div>
            <h2 class="text-base sm:text-lg font-bold tracking-tight text-[#14532D]">Barangay Folders</h2>
            <p id="searchStatusText" class="text-xs text-slate-500">Click any barangay card to preview its records or jump straight to its full folder.</p>
          </div>
          <div class="no-print flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2 w-full lg:w-auto">
            <div id="searchBoxWrap" class="relative w-full sm:w-72 md:w-80">
              <input
                id="folderSearch"
                type="text"
                autocomplete="off"
                placeholder="Search name, purok, designation, batch..."
                class="w-full min-h-[42px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
              />
              <div
                id="searchDropdown"
                class="hidden fixed sm:absolute left-3 right-3 sm:left-0 sm:right-0 mt-1.5 z-40 rounded-xl bg-white border border-emerald-200 shadow-xl max-h-[60vh] sm:max-h-80 overflow-y-auto"
              ></div>
            </div>
            <button
              type="button"
              id="toggleAllFoldersBtn"
              class="min-h-[42px] rounded-lg border border-emerald-300 bg-[#F4FBF6] hover:bg-[#DCECE2] px-3 py-2 text-xs font-semibold text-[#14532D] transition cursor-pointer"
            >
              Expand All Folders
            </button>
          </div>
        </div>

        <div id="foldersGrid" class="no-print grid gap-3 sm:gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-3"></div>
        <div id="folderDetailsContainer" class="space-y-4 scroll-mt-28"></div>
      </section>
    <?php endif; ?>
  </main>

  <?php if ($page === 'barangays'): ?>
    <div id="folderPreviewModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-0 sm:p-4">
      <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-200 shadow-xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 bg-[#DCECE2] border-b border-emerald-200">
          <div class="min-w-0 pr-2">
            <h3 id="previewFolderTitle" class="text-sm font-bold text-[#14532D] truncate">Folder Preview</h3>
            <p id="previewFolderMeta" class="text-[11px] text-slate-600 truncate">0 members</p>
          </div>
          <button
            type="button"
            id="closePreviewModal"
            class="h-8 w-8 rounded-lg bg-white/80 hover:bg-white text-slate-600 text-sm font-bold cursor-pointer shrink-0"
          >
            ×
          </button>
        </div>

        <div id="previewFolderList" class="p-4 space-y-2 max-h-60 overflow-y-auto text-sm"></div>

        <div class="flex items-center justify-between gap-2 px-4 py-3 bg-[#F4FBF6] border-t border-emerald-100">
          <a
            id="previewAddResidentLink"
            href="entry.php"
            class="text-xs font-semibold text-[#166534] hover:underline"
          >
            + Add Resident
          </a>
          <div class="flex items-center gap-2">
            <button
              type="button"
              id="cancelPreviewBtn"
              class="min-h-[36px] px-3 py-1.5 rounded-lg border border-emerald-200 bg-white hover:bg-emerald-50 text-xs font-semibold text-slate-700 cursor-pointer"
            >
              Close
            </button>
            <button
              type="button"
              id="openFullFolderBtn"
              class="min-h-[36px] px-3.5 py-1.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-xs font-semibold text-white cursor-pointer"
            >
              View Full Folder
            </button>
          </div>
        </div>
      </div>
    </div>

    <div id="editProfileModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-0 sm:p-4">
      <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-200 shadow-xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 bg-[#DCECE2] border-b border-emerald-200">
          <h3 class="text-sm font-bold text-[#14532D]">Edit Resident</h3>
          <button
            type="button"
            id="closeEditModal"
            class="h-8 w-8 rounded-lg bg-white/80 hover:bg-white text-slate-600 text-sm font-bold cursor-pointer shrink-0"
          >
            ×
          </button>
        </div>

        <form id="editProfileForm" class="p-4 space-y-3 text-sm">
          <input type="hidden" id="edit_id" name="id" />

          <div>
            <label for="edit_full_name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
            <input
              type="text"
              id="edit_full_name"
              name="full_name"
              required
              class="w-full min-h-[40px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="edit_designation" class="block text-xs font-semibold text-slate-700 mb-1">Designation</label>
              <select
                id="edit_designation"
                name="designation"
                class="w-full min-h-[40px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
              >
                <option value="Member">Member</option>
                <option value="Leader">Leader</option>
              </select>
            </div>
            <div>
              <label for="edit_sex" class="block text-xs font-semibold text-slate-700 mb-1">Sex</label>
              <select
                id="edit_sex"
                name="sex"
                class="w-full min-h-[40px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
              >
                <option value="">—</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="edit_birth_date" class="block text-xs font-semibold text-slate-700 mb-1">Birth Date</label>
              <input
                type="date"
                id="edit_birth_date"
                name="birth_date"
                class="w-full min-h-[40px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
              />
            </div>
            <div>
              <label for="edit_purok" class="block text-xs font-semibold text-slate-700 mb-1">Purok</label>
              <input
                type="text"
                id="edit_purok"
                name="purok"
                placeholder="e.g. Purok - 1"
                class="w-full min-h-[40px] rounded-lg bg-[#F7FCF8] border border-emerald-200 px-3 py-2 text-sm text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
              />
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button
              type="button"
              id="cancelEditBtn"
              class="min-h-[38px] px-3.5 py-2 rounded-lg border border-emerald-200 bg-white hover:bg-emerald-50 text-xs font-semibold text-slate-700 cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="submit"
              id="saveEditBtn"
              class="min-h-[38px] px-4 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-xs font-semibold text-white cursor-pointer"
            >
              Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>

    <div id="bulkImportModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-0 sm:p-4">
      <div class="w-full max-w-2xl rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-200 shadow-xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 bg-[#DCECE2] border-b border-emerald-200">
          <div>
            <h3 class="text-sm font-bold text-[#14532D]">Import Another Batch</h3>
            <p class="text-[11px] text-slate-600">Select Batch 1, Batch 2, ... and leader, then paste rows or upload .csv / .tsv / .xlsx</p>
          </div>
          <button type="button" id="closeBulkImportBtn" class="h-8 w-8 rounded-lg bg-white/80 hover:bg-white text-slate-600 text-sm font-bold cursor-pointer">×</button>
        </div>

        <form id="bulkImportForm" class="p-4 space-y-3 text-sm">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <div>
              <label for="bulkBarangaySelect" class="block text-xs font-semibold text-slate-700 mb-1">Barangay</label>
              <select id="bulkBarangaySelect" class="w-full rounded-lg border border-emerald-200 bg-[#F7FCF8] px-2.5 py-1.5 text-xs font-semibold text-[#14532D]"></select>
            </div>
            <div>
              <label for="bulkBatchLabelInput" class="block text-xs font-semibold text-slate-700 mb-1">Batch</label>
              <input id="bulkBatchLabelInput" type="text" list="modalBatchList" value="Batch 2" class="w-full rounded-lg border border-emerald-200 bg-[#F7FCF8] px-2.5 py-1.5 text-xs text-slate-800" />
              <datalist id="modalBatchList">
                <option value="Batch 1"></option>
                <option value="Batch 2"></option>
                <option value="Batch 3"></option>
              </datalist>
            </div>
            <div>
              <label for="bulkBatchLeaderInput" class="block text-xs font-semibold text-slate-700 mb-1">Leader</label>
              <input id="bulkBatchLeaderInput" type="text" placeholder="Leader for this batch" class="w-full rounded-lg border border-emerald-200 bg-[#F7FCF8] px-2.5 py-1.5 text-xs text-slate-800" />
            </div>
          </div>

          <div class="flex items-center justify-between gap-2">
            <input
              type="file"
              id="bulkImportFile"
              accept=".csv,.tsv,.xlsx"
              class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border file:border-emerald-300 file:bg-[#F4FBF6] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#14532D]"
            />
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer shrink-0">
              <input type="checkbox" id="bulkAllowNearDup" class="rounded border-emerald-300 text-[#166534]" />
              Allow near-name matches
            </label>
          </div>

          <textarea
            id="bulkRawRows"
            rows="6"
            placeholder="Juan Dela Cruz | Member | Male | 1998-05-12 | Purok - 1
Maria Santos | Member | Female | 2001-09-20 | Purok - 3"
            class="w-full rounded-lg border border-emerald-200 bg-[#F7FCF8] p-3 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#166534]"
          ></textarea>

          <div id="bulkDuplicatesBox" class="hidden max-h-56 overflow-y-auto rounded-lg border border-rose-200 bg-rose-50/70 divide-y divide-rose-100 text-xs"></div>

          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" id="cancelBulkImportBtn" class="min-h-[38px] px-3.5 py-2 rounded-lg border border-emerald-200 bg-white hover:bg-emerald-50 text-xs font-semibold text-slate-700 cursor-pointer">
              Close
            </button>
            <button type="submit" id="submitBulkImportBtn" class="min-h-[38px] px-4 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-xs font-semibold text-white cursor-pointer">
              Run Batch Import
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <script>
    const CURRENT_PAGE = <?= json_encode($page, JSON_UNESCAPED_SLASHES) ?>;
    const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
    const MIN_MEMBERS = 10;
    const MAX_MEMBERS = 15;
    const HISTORY_KEY = 'brgysync_search_history_v1';
    const ACTIVE_FOLDER_KEY = 'brgysync_active_folder_id_v1';

    let initialActiveId = <?= json_encode((int)$activeId) ?>;
    const requestedFolderId = <?= json_encode($requestedFolderId) ?>;
    const initialPlaces = <?= json_encode($barangays, JSON_UNESCAPED_SLASHES) ?>;
    if (requestedFolderId <= 0) {
      try {
        const savedId = Number(localStorage.getItem(ACTIVE_FOLDER_KEY) || 0);
        if (savedId > 0 && initialPlaces.some((p) => Number(p.id) === savedId)) {
          initialActiveId = savedId;
        }
      } catch {}
    }

    let state = {
      places: initialPlaces,
      profiles: <?= json_encode($profiles, JSON_UNESCAPED_SLASHES) ?>,
      activePlaceId: initialActiveId,
      highlightedProfileId: null,
      expandAll: false,
      batchFilter: 'all',
    };

    let kpiSlide = 0;

    function getBatchLabel(profile) {
      return (profile?.batch_label || 'Batch 1').trim() || 'Batch 1';
    }

    function getBatchLeader(rows, fallbackLeader) {
      const designated = rows.find((r) => (r.designation || '').toLowerCase() === 'leader');
      if (designated) return designated.full_name;
      const attributed = rows.find((r) => String(r.listed_by_leader || '').trim() !== '');
      return attributed ? String(attributed.listed_by_leader).trim() : (fallbackLeader || 'Unassigned');
    }

    function getFolderLeader(rows, fallbackLeader = 'Unassigned') {
      if (!Array.isArray(rows) || !rows.length) return fallbackLeader;

      const batch1Rows = rows.filter((r) => {
        const label = getBatchLabel(r);
        const match = label.match(/(\d+)/);
        return label.toLowerCase() === 'batch 1' || (match && Number(match[1]) === 1);
      });
      const batch1Leader = batch1Rows.find((r) => (r.designation || '').toLowerCase() === 'leader');
      if (batch1Leader) return batch1Leader.full_name;

      const anyLeader = rows.find((r) => (r.designation || '').toLowerCase() === 'leader');
      if (anyLeader) return anyLeader.full_name;

      const batch1Attributed = batch1Rows.find((r) => String(r.listed_by_leader || '').trim() !== '');
      if (batch1Attributed) return String(batch1Attributed.listed_by_leader).trim();

      const anyAttributed = rows.find((r) => String(r.listed_by_leader || '').trim() !== '');
      return anyAttributed ? String(anyAttributed.listed_by_leader).trim() : fallbackLeader;
    }

    function resolveProfileBatchLeader(profile) {
      const batch = getBatchLabel(profile);
      const batchRows = state.profiles.filter(
        (r) => Number(r.barangay_id) === Number(profile.barangay_id) && getBatchLabel(r) === batch
      );
      return getBatchLeader(batchRows, 'Unassigned');
    }

    function getBatchQuotaMeta(memberCount) {
      const pct = Math.min(100, Math.round((memberCount / MAX_MEMBERS) * 100));
      if (memberCount < MIN_MEMBERS) {
        return {
          pct,
          status: `Min ${MIN_MEMBERS} (need ${MIN_MEMBERS - memberCount})`,
          badgeCls: 'bg-amber-50 border-amber-300 text-amber-800',
          barCls: 'bg-amber-500',
        };
      }
      if (memberCount >= MAX_MEMBERS) {
        return {
          pct: 100,
          status: `Max ${MAX_MEMBERS}/${MAX_MEMBERS}`,
          badgeCls: 'bg-rose-50 border-rose-300 text-rose-800',
          barCls: 'bg-rose-600',
        };
      }
      return {
        pct,
        status: `Quota Met (${MIN_MEMBERS}–${MAX_MEMBERS})`,
        badgeCls: 'bg-emerald-50 border-emerald-300 text-[#14532D]',
        barCls: 'bg-[#166534]',
      };
    }

    function setKpiSlide(next) {
      const kpiTrack = document.getElementById('kpiCarouselTrack');
      const kpiSlideLabel = document.getElementById('kpiSlideLabel');
      const totalSlides = kpiTrack ? kpiTrack.children.length : 1;
      if (!kpiTrack || totalSlides <= 1) return;
      kpiSlide = (next + totalSlides) % totalSlides;
      kpiTrack.style.transform = `translateX(-${kpiSlide * 100}%)`;
      kpiTrack.dataset.slide = String(kpiSlide);
      if (kpiSlideLabel) {
        kpiSlideLabel.textContent = kpiSlide === 0
          ? 'Registry Overview · Synced with Active Folder'
          : 'Folder Breakdown · Synced with Active Folder';
      }
    }

    function persistActiveFolder() {
      const id = Number(state.activePlaceId || 0);
      if (id <= 0) return;
      try {
        localStorage.setItem(ACTIVE_FOLDER_KEY, String(id));
      } catch (e) {}
      fetch('api/set_folder.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': CSRF_TOKEN,
        },
        body: JSON.stringify({ folder_id: id, csrf_token: CSRF_TOKEN }),
      }).catch(() => {});
    }

    function getFolderQuotaBadge(memberCount, hasLeader) {
      if (memberCount < MIN_MEMBERS) {
        return { label: `Below Quota (${memberCount}/${MIN_MEMBERS})`, cls: 'bg-amber-100 text-amber-900 border-amber-300' };
      }
      if (memberCount >= MAX_MEMBERS) {
        return { label: `At Cap (${MAX_MEMBERS}/${MAX_MEMBERS})`, cls: 'bg-rose-100 text-rose-900 border-rose-300' };
      }
      if (!hasLeader) {
        return { label: 'Quota Met · No Leader', cls: 'bg-sky-100 text-sky-900 border-sky-300' };
      }
      return { label: 'Ready', cls: 'bg-emerald-100 text-emerald-900 border-emerald-300' };
    }

    function syncFolderJumpSelect() {
      const select = document.getElementById('activeFolderJump');
      if (!select || !Array.isArray(state.places)) return;
      if (select.options.length !== state.places.length) {
        select.innerHTML = state.places
          .map((p, idx) => `<option value="${Number(p.id)}">${idx + 1}. ${p.name}</option>`)
          .join('');
      }
      select.value = String(state.activePlaceId || '');
    }

    function stepActiveFolder(delta) {
      if (!state.places.length) return;
      const currentIdx = Math.max(0, state.places.findIndex((p) => Number(p.id) === Number(state.activePlaceId)));
      const nextIdx = (currentIdx + delta + state.places.length) % state.places.length;
      state.activePlaceId = Number(state.places[nextIdx].id);
      persistActiveFolder();
      setKpiSlide(1);
      updateKpis();
    }

    function updateKpis() {
      const kpiPlaces = document.getElementById('kpiPlaces');
      if (!kpiPlaces) return;
      const totalLeaders = state.profiles.filter((p) => (p.designation || '').toLowerCase() === 'leader').length;
      const totalMembersOnly = state.profiles.filter((p) => (p.designation || '').toLowerCase() !== 'leader').length;
      const activeIdx = state.places.findIndex((p) => Number(p.id) === Number(state.activePlaceId));
      const safeIdx = activeIdx >= 0 ? activeIdx : 0;
      const activePlace = state.places[safeIdx] || null;
      if (activePlace) state.activePlaceId = Number(activePlace.id);

      const placeProfiles = activePlace
        ? state.profiles.filter((p) => Number(p.barangay_id) === Number(activePlace.id))
        : [];
      const activeLeaderName = getFolderLeader(placeProfiles, 'Unassigned');
      const hasLeader = activeLeaderName !== 'Unassigned';
      const activeMemberCount = placeProfiles.filter((p) => (p.designation || '').toLowerCase() !== 'leader').length;

      kpiPlaces.textContent = String(state.places.length);
      document.getElementById('kpiLeaders').textContent = String(totalLeaders);
      document.getElementById('kpiMembers').textContent = String(totalMembersOnly);
      document.getElementById('kpiActiveName').textContent = activePlace ? activePlace.name : '—';
      document.getElementById('kpiActiveCap').textContent = `${activeMemberCount} members`;
      document.getElementById('kpiActiveIndex').textContent = state.places.length
        ? `${safeIdx + 1}/${state.places.length}`
        : '0/0';
      document.getElementById('kpiActiveLeader').textContent = `Leader: ${activeLeaderName}`;
      document.getElementById('kpiActiveLink').href = activePlace
        ? `index.php?page=barangays&folder=${activePlace.id}`
        : 'index.php?page=barangays';

      const folderMembersEl = document.getElementById('kpiFolderMembers');
      const folderPlaceSubEl = document.getElementById('kpiFolderPlaceSub');
      const folderLeaderEl = document.getElementById('kpiFolderLeader');
      const folderQuotaEl = document.getElementById('kpiFolderQuota');

      if (folderMembersEl) folderMembersEl.textContent = String(activeMemberCount);
      if (folderPlaceSubEl) folderPlaceSubEl.textContent = activePlace ? `${activePlace.name} folder` : 'Active barangay';
      if (folderLeaderEl) folderLeaderEl.textContent = activeLeaderName;
      if (folderQuotaEl) {
        folderQuotaEl.textContent = activeMemberCount < MIN_MEMBERS
          ? `Need ${MIN_MEMBERS - activeMemberCount}`
          : activeMemberCount >= MAX_MEMBERS
            ? 'Full (15/15)'
            : 'Quota Met';
      }

      const badgeEl = document.getElementById('folderQuotaBadge');
      if (badgeEl) {
        const badge = getFolderQuotaBadge(activeMemberCount, hasLeader);
        badgeEl.textContent = badge.label;
        badgeEl.className = `inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`;
      }

      syncFolderJumpSelect();
    }

    if (CURRENT_PAGE === 'home') {
      updateKpis();

      document.getElementById('activeFolderJump')?.addEventListener('change', (e) => {
        const nextId = Number(e.target.value || 0);
        if (!nextId) return;
        state.activePlaceId = nextId;
        persistActiveFolder();
        setKpiSlide(1);
        updateKpis();
      });

      document.getElementById('prevFolderBtn')?.addEventListener('click', (e) => {
        e.stopPropagation();
        stepActiveFolder(-1);
      });
      document.getElementById('nextFolderBtn')?.addEventListener('click', (e) => {
        e.stopPropagation();
        stepActiveFolder(1);
      });

      const activeCard = document.getElementById('activeFolderCard');
      let swipeStartX = 0;
      let swipeStartY = 0;
      let swipePointerId = null;

      activeCard?.addEventListener('pointerdown', (e) => {
        if (e.target.closest('button, a, select')) return;
        swipeStartX = e.clientX;
        swipeStartY = e.clientY;
        swipePointerId = e.pointerId;
      });

      activeCard?.addEventListener('pointerup', (e) => {
        if (swipePointerId !== e.pointerId) return;
        const dx = e.clientX - swipeStartX;
        const dy = e.clientY - swipeStartY;
        swipePointerId = null;
        if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
          stepActiveFolder(dx < 0 ? 1 : -1);
        }
      });

      activeCard?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
          e.preventDefault();
          stepActiveFolder(-1);
        } else if (e.key === 'ArrowRight') {
          e.preventDefault();
          stepActiveFolder(1);
        }
      });

      const kpiViewport = document.getElementById('kpiCarouselViewport');
      let kpiStartX = 0;
      let kpiStartY = 0;
      let kpiPointerId = null;

      kpiViewport?.addEventListener('pointerdown', (e) => {
        if (e.target.closest('button, a')) return;
        kpiStartX = e.clientX;
        kpiStartY = e.clientY;
        kpiPointerId = e.pointerId;
      });

      kpiViewport?.addEventListener('pointerup', (e) => {
        if (kpiPointerId !== e.pointerId) return;
        const dx = e.clientX - kpiStartX;
        const dy = e.clientY - kpiStartY;
        kpiPointerId = null;
        if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
          setKpiSlide(dx < 0 ? kpiSlide + 1 : kpiSlide - 1);
        }
      });

      kpiViewport?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
          e.preventDefault();
          setKpiSlide(kpiSlide - 1);
        } else if (e.key === 'ArrowRight') {
          e.preventDefault();
          setKpiSlide(kpiSlide + 1);
        }
      });
    }

    if (CURRENT_PAGE === 'barangays') {
      persistActiveFolder();
      const placeMapById = new Map(state.places.map((p) => [Number(p.id), p.name]));
      const searchInput = document.getElementById('folderSearch');
      const searchDropdown = document.getElementById('searchDropdown');
      const searchBoxWrap = document.getElementById('searchBoxWrap');

      const previewModal = document.getElementById('folderPreviewModal');
      const previewTitle = document.getElementById('previewFolderTitle');
      const previewMeta = document.getElementById('previewFolderMeta');
      const previewList = document.getElementById('previewFolderList');
      const previewAddLink = document.getElementById('previewAddResidentLink');
      const openFullFolderBtn = document.getElementById('openFullFolderBtn');
      let previewPlaceId = null;

      const editModal = document.getElementById('editProfileModal');
      const editForm = document.getElementById('editProfileForm');

      const bulkModal = document.getElementById('bulkImportModal');
      const bulkForm = document.getElementById('bulkImportForm');
      const bulkSelect = document.getElementById('bulkBarangaySelect');
      const bulkBatchLabelInput = document.getElementById('bulkBatchLabelInput');
      const bulkBatchLeaderInput = document.getElementById('bulkBatchLeaderInput');
      const bulkFile = document.getElementById('bulkImportFile');
      const bulkTextarea = document.getElementById('bulkRawRows');
      const bulkNearDup = document.getElementById('bulkAllowNearDup');
      const bulkDupBox = document.getElementById('bulkDuplicatesBox');

      function escapeHtml(value) {
        return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function normalizeText(value) {
        return String(value ?? '')
          .toLowerCase()
          .replace(/[^a-z0-9\s]+/g, ' ')
          .replace(/\s+/g, ' ')
          .trim();
      }

      function getSearchTokens() {
        return normalizeText(searchInput.value).split(' ').filter(Boolean);
      }

      function matchesTokens(haystack, tokens) {
        if (!tokens.length) return true;
        const normHay = normalizeText(haystack);
        return tokens.every((tok) => normHay.includes(tok));
      }

      function loadSearchHistory() {
        try {
          const parsed = JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
          return Array.isArray(parsed) ? parsed.slice(0, 8) : [];
        } catch {
          return [];
        }
      }

      function saveSearchHistory(item) {
        const label = String(item || '').trim();
        if (!label) return;
        const next = [label, ...loadSearchHistory().filter((x) => x.toLowerCase() !== label.toLowerCase())].slice(0, 8);
        try {
          localStorage.setItem(HISTORY_KEY, JSON.stringify(next));
        } catch {}
      }

      function clearSearchHistory() {
        try {
          localStorage.removeItem(HISTORY_KEY);
        } catch {}
        renderSearchDropdown();
      }

      function getMatchingProfiles(tokens) {
        if (!tokens.length) return [];
        return state.profiles.filter((p) => {
          const brgyName = placeMapById.get(Number(p.barangay_id)) || '';
          const batchLeader = resolveProfileBatchLeader(p);
          const hay = [
            p.full_name,
            brgyName,
            p.designation,
            p.batch_label,
            p.listed_by_leader,
            batchLeader,
            p.purok,
            p.sex,
          ].join(' ');
          return matchesTokens(hay, tokens);
        });
      }

      function positionMobileDropdown() {
        if (window.innerWidth >= 640) {
          searchDropdown.style.top = '';
          return;
        }
        const rect = searchInput.getBoundingClientRect();
        searchDropdown.style.top = `${Math.round(rect.bottom + 6)}px`;
      }

      function renderSearchDropdown() {
        const tokens = getSearchTokens();
        const history = loadSearchHistory();

        if (!tokens.length) {
          if (!history.length) {
            searchDropdown.classList.add('hidden');
            searchDropdown.innerHTML = '';
            return;
          }
          searchDropdown.innerHTML = `
            <div class="flex items-center justify-between px-3 py-2 border-b border-emerald-100 bg-[#F7FCF8]">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Recent Searches</span>
              <button type="button" id="clearHistoryBtn" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                Clear
              </button>
            </div>
            <div class="divide-y divide-emerald-50">
              ${history.map((term) => `
                <button
                  type="button"
                  data-history-term="${escapeHtml(term)}"
                  class="w-full text-left px-3 py-2.5 text-xs font-medium text-slate-700 hover:bg-[#F4FBF6] flex items-center justify-between cursor-pointer"
                >
                  <span class="truncate">${escapeHtml(term)}</span>
                  <span class="text-[10px] text-slate-400">History</span>
                </button>
              `).join('')}
            </div>
          `;
          positionMobileDropdown();
          searchDropdown.classList.remove('hidden');
          document.getElementById('clearHistoryBtn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            clearSearchHistory();
          });
          searchDropdown.querySelectorAll('[data-history-term]').forEach((btn) => {
            btn.addEventListener('click', () => {
              searchInput.value = btn.getAttribute('data-history-term') || '';
              renderSearchDropdown();
            });
          });
          return;
        }

        const matches = getMatchingProfiles(tokens).slice(0, 12);
        if (!matches.length) {
          searchDropdown.innerHTML = `<div class="px-3 py-3 text-xs text-slate-500">No matching resident names found.</div>`;
          positionMobileDropdown();
          searchDropdown.classList.remove('hidden');
          return;
        }

        searchDropdown.innerHTML = `
          <div class="px-3 py-1.5 border-b border-emerald-100 bg-[#F7FCF8] text-[11px] font-semibold uppercase tracking-wider text-slate-500">
            Matching Residents (${matches.length})
          </div>
          <div class="divide-y divide-emerald-50">
            ${matches.map((p) => {
              const brgyName = placeMapById.get(Number(p.barangay_id)) || 'Folder';
              const batch = getBatchLabel(p);
              const batchLeader = resolveProfileBatchLeader(p);
              return `
                <button
                  type="button"
                  data-select-profile-id="${p.id}"
                  data-select-barangay-id="${p.barangay_id}"
                  data-select-batch="${escapeHtml(batch)}"
                  data-select-name="${escapeHtml(p.full_name)}"
                  class="w-full text-left px-3 py-2.5 hover:bg-[#F4FBF6] flex items-center justify-between gap-2 cursor-pointer"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 truncate">${escapeHtml(p.full_name)}</p>
                    <p class="text-[11px] text-slate-500 truncate">${escapeHtml(brgyName)} · ${escapeHtml(batch)} · Leader: <span class="font-medium text-[#14532D]">${escapeHtml(batchLeader)}</span> · ${escapeHtml(p.designation || 'Member')}</p>
                  </div>
                </button>
              `;
            }).join('')}
          </div>
        `;
        positionMobileDropdown();
        searchDropdown.classList.remove('hidden');

        let searchScrollRafId = null;

        function glideWindowToY(targetY, duration = 600) {
          if (searchScrollRafId !== null) {
            cancelAnimationFrame(searchScrollRafId);
            searchScrollRafId = null;
          }

          const startY = window.scrollY;
          const maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
          const endY = Math.max(0, Math.min(targetY, maxY));
          const distance = endY - startY;

          if (Math.abs(distance) < 2) return;

          const startTime = performance.now();
          const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

          const tick = (now) => {
            const progress = Math.min(1, (now - startTime) / duration);
            window.scrollTo({ top: Math.round(startY + distance * easeOutCubic(progress)), behavior: 'auto' });

            if (progress < 1) {
              searchScrollRafId = requestAnimationFrame(tick);
            } else {
              searchScrollRafId = null;
            }
          };

          searchScrollRafId = requestAnimationFrame(tick);
        }

        searchDropdown.querySelectorAll('[data-select-profile-id]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const profileId = Number(btn.getAttribute('data-select-profile-id'));
            const barangayId = Number(btn.getAttribute('data-select-barangay-id'));
            const batch = btn.getAttribute('data-select-batch') || 'Batch 1';
            const fullName = btn.getAttribute('data-select-name') || '';

            saveSearchHistory(fullName);
            state.activePlaceId = barangayId;
            persistActiveFolder();
            state.highlightedProfileId = profileId;
            if (!state.expandAll) {
              state.batchFilter = batch;
            }

            searchDropdown.classList.add('hidden');
            renderAll();

            const scrollToTarget = (duration = 600) => {
              const header = document.querySelector('header');
              const headerHeight = header ? header.getBoundingClientRect().height : 112;
              const candidates = Array.from(
                document.querySelectorAll(`#folderDetailsContainer [data-profile-row-id="${profileId}"]`)
              );
              const visibleRow = candidates.find((el) => el.getBoundingClientRect().height > 0);
              const target = visibleRow || document.getElementById('folderDetailsContainer');
              if (!target) return;

              const rect = target.getBoundingClientRect();
              const y = rect.top + window.scrollY - headerHeight - 20;
              glideWindowToY(Math.max(0, y), duration);
            };

            requestAnimationFrame(() => {
              scrollToTarget(600);
              setTimeout(() => scrollToTarget(350), 140);
            });
          });
        });
      }

      function showToast(message, isError = false) {
        const banner = document.getElementById('toastBanner');
        banner.className = `no-print rounded-xl border px-4 py-3 text-sm font-medium ${
          isError
            ? 'bg-rose-50 border-rose-200 text-rose-700'
            : 'bg-emerald-50 border-emerald-200 text-[#14532D]'
        }`;
        banner.textContent = message;
        banner.classList.remove('hidden');
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => banner.classList.add('hidden'), 4000);
      }

      function openFolderPreview(placeId) {
        const targetId = Number(placeId);
        const place = state.places.find((p) => Number(p.id) === targetId);
        if (!place) return;

        previewPlaceId = targetId;
        const members = state.profiles.filter((r) => Number(r.barangay_id) === targetId);
        const membersOnly = members.filter((r) => (r.designation || '').toLowerCase() !== 'leader');
        const batches = [...new Set(members.map((r) => getBatchLabel(r)))];

        previewTitle.textContent = `${place.name} Folder`;
        previewMeta.textContent = `${membersOnly.length} members • ${batches.length || 1} batch(es) • ${MIN_MEMBERS}–${MAX_MEMBERS} per batch`;
        previewAddLink.href = `entry.php?barangay_id=${targetId}`;

        if (!members.length) {
          previewList.innerHTML = `<p class="text-xs text-slate-500 italic py-2">No residents recorded in this folder yet.</p>`;
        } else {
          const shown = members.slice(0, 5);
          const remaining = members.length - shown.length;
          previewList.innerHTML = shown
            .map((m) => `
              <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-100 bg-[#F7FCF8] px-3 py-2">
                <div class="min-w-0">
                  <p class="text-xs font-medium text-slate-800 truncate">${escapeHtml(m.full_name)}</p>
                  <p class="text-[10px] text-slate-500 truncate">${escapeHtml(getBatchLabel(m))} · Leader: ${escapeHtml(resolveProfileBatchLeader(m))}</p>
                </div>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                  (m.designation || '').toLowerCase() === 'leader'
                    ? 'bg-emerald-100 text-[#14532D]'
                    : 'bg-slate-100 text-slate-600'
                }">${escapeHtml(m.designation || 'Member')}</span>
              </div>
            `)
            .join('') + (remaining > 0 ? `<p class="text-[11px] text-slate-500 pt-1">+ ${remaining} more resident(s) in full folder</p>` : '');
        }

        previewModal.classList.remove('hidden');
      }

      function closeFolderPreview() {
        previewModal.classList.add('hidden');
      }

      function openEditProfileModal(profileId) {
        const profile = state.profiles.find((p) => Number(p.id) === Number(profileId));
        if (!profile) return;

        document.getElementById('edit_id').value = String(profile.id);
        document.getElementById('edit_full_name').value = profile.full_name || '';
        document.getElementById('edit_designation').value = profile.designation || 'Member';
        document.getElementById('edit_sex').value = profile.sex || '';
        document.getElementById('edit_birth_date').value = profile.birth_date || '';
        document.getElementById('edit_purok').value = profile.purok || '';
        editModal.classList.remove('hidden');
      }

      function closeEditProfileModal() {
        editModal.classList.add('hidden');
      }

      function openBulkModal() {
        const targetId = Number(state.activePlaceId || (state.places[0]?.id ?? 0));
        bulkSelect.innerHTML = state.places
          .map((p) => `<option value="${Number(p.id)}">${escapeHtml(p.name)}</option>`)
          .join('');
        bulkSelect.value = String(targetId);

        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === targetId);
        const existingBatches = [...new Set(folderRows.map((r) => getBatchLabel(r)))];
        const nextNum = existingBatches.length ? existingBatches.length + 1 : 1;
        bulkBatchLabelInput.value = `Batch ${nextNum}`;

        const folderLeader = folderRows.find((r) => (r.designation || '').toLowerCase() === 'leader');
        bulkBatchLeaderInput.value = folderLeader?.full_name || '';

        bulkDupBox.classList.add('hidden');
        bulkDupBox.innerHTML = '';
        bulkModal.classList.remove('hidden');
      }

      document.getElementById('closePreviewModal').addEventListener('click', closeFolderPreview);
      document.getElementById('cancelPreviewBtn').addEventListener('click', closeFolderPreview);
      previewModal.addEventListener('click', (e) => {
        if (e.target === previewModal) closeFolderPreview();
      });

      document.getElementById('closeEditModal').addEventListener('click', closeEditProfileModal);
      document.getElementById('cancelEditBtn').addEventListener('click', closeEditProfileModal);
      editModal.addEventListener('click', (e) => {
        if (e.target === editModal) closeEditProfileModal();
      });

      document.getElementById('openBulkImportBtn')?.addEventListener('click', openBulkModal);
      document.getElementById('closeBulkImportBtn')?.addEventListener('click', () => bulkModal.classList.add('hidden'));
      document.getElementById('cancelBulkImportBtn')?.addEventListener('click', () => bulkModal.classList.add('hidden'));
      bulkModal?.addEventListener('click', (e) => { if (e.target === bulkModal) bulkModal.classList.add('hidden'); });

      bulkForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = document.getElementById('submitBulkImportBtn');
        const brgyName = bulkSelect.options[bulkSelect.selectedIndex]?.text || '';
        const batchLabel = bulkBatchLabelInput.value.trim() || 'Batch 1';
        const batchLeader = bulkBatchLeaderInput.value.trim();
        const allowNear = bulkNearDup.checked;

        submitBtn.disabled = true;
        bulkDupBox.classList.add('hidden');
        bulkDupBox.innerHTML = '';

        try {
          let res;
          if (bulkFile.files && bulkFile.files.length > 0) {
            const fd = new FormData();
            fd.append('csrf_token', CSRF_TOKEN);
            fd.append('batch_label', batchLabel);
            fd.append('batch_leader', batchLeader);
            fd.append('allow_near_duplicate', allowNear ? '1' : '0');
            fd.append('import_file', bulkFile.files[0]);
            res = await fetch('api/bulk_import_profiles.php', { method: 'POST', body: fd });
          } else {
            const lines = bulkTextarea.value
              .split(/\r?\n/)
              .map((l) => l.trim())
              .filter(Boolean)
              .map((line) => {
                const parts = line.split(/[|\t,]/).map((s) => s.trim());
                const firstIsBrgy = state.places.some((p) => p.name.toLowerCase() === (parts[0] || '').toLowerCase());
                const row = firstIsBrgy ? parts : [brgyName, ...parts];
                return row.map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',');
              });
            if (!lines.length) throw new Error('Paste at least one resident row or choose a file.');
            res = await fetch('api/bulk_import_profiles.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                csrf_token: CSRF_TOKEN,
                batch_label: batchLabel,
                batch_leader: batchLeader,
                allow_near_duplicate: allowNear,
                raw_rows: lines.join('\n'),
              }),
            });
          }

          const data = await res.json().catch(() => ({}));
          if (!res.ok || data.ok === false) throw new Error(data.error || 'Batch import failed.');

          const dups = Array.isArray(data.duplicates) ? data.duplicates : [];
          if (dups.length) {
            bulkDupBox.innerHTML = dups.map((d) => {
              const holders = (d.matches || [])
                .map((m) => `${escapeHtml(m.barangay_name)} · ${escapeHtml(m.batch_label || 'Batch 1')} · Leader: <strong>${escapeHtml(m.leader_name)}</strong>`)
                .join(' | ');
              return `
                <div class="p-2.5">
                  <p class="font-semibold text-rose-900">Line ${d.line}: ${escapeHtml(d.full_name)} (${escapeHtml(d.type)} duplicate)</p>
                  <p class="text-rose-800">${holders || 'Existing match found'}</p>
                </div>
              `;
            }).join('');
            bulkDupBox.classList.remove('hidden');
          }

          showToast(`Imported ${data.imported_count || 0}, skipped ${data.skipped_count || 0}.`);
          if ((data.imported_count || 0) > 0) {
            setTimeout(() => window.location.reload(), 900);
          }
        } catch (err) {
          showToast(err.message, true);
        } finally {
          submitBtn.disabled = false;
        }
      });

      openFullFolderBtn.addEventListener('click', () => {
        if (previewPlaceId === null) return;
        state.activePlaceId = Number(previewPlaceId);
        state.batchFilter = 'all';
        persistActiveFolder();
        state.expandAll = false;
        document.getElementById('toggleAllFoldersBtn').textContent = 'Expand All Folders';
        closeFolderPreview();
        renderAll();

        const fullSection = document.getElementById('folderDetailsContainer');
        if (fullSection) {
          fullSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });

      function renderProfileRows(rows, isMobile) {
        if (!rows.length) {
          return isMobile
            ? '<p class="p-4 text-center text-xs text-slate-500">No resident records in this batch.</p>'
            : '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No resident records in this batch.</td></tr>';
        }

        return rows
          .map((p) => {
            const isHighlighted = Number(p.id) === Number(state.highlightedProfileId);
            const badgeCls = (p.designation || '').toLowerCase() === 'leader'
              ? 'bg-emerald-100 text-[#14532D]'
              : 'bg-slate-100 text-slate-700';

            if (isMobile) {
              return `
                <div data-profile-row-id="${p.id}" class="p-3.5 space-y-2 ${isHighlighted ? 'bg-emerald-100/80 ring-1 ring-inset ring-emerald-400' : 'bg-white'}">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-sm text-slate-900 break-words">${escapeHtml(p.full_name)}</p>
                      <p class="text-xs text-slate-500">${escapeHtml(p.sex || '—')} · ${escapeHtml(p.birth_date || '—')}</p>
                    </div>
                    <span class="shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${badgeCls}">${escapeHtml(p.designation || 'Member')}</span>
                  </div>
                  <div class="flex items-center justify-between text-xs text-slate-600 pt-1">
                    <span>Purok: <strong class="text-slate-800">${escapeHtml(p.purok || '—')}</strong></span>
                    <div class="no-print inline-flex items-center gap-3">
                      <button type="button" data-edit-id="${escapeHtml(p.id)}" class="font-semibold text-[#166534] hover:text-[#14532D] cursor-pointer">Edit</button>
                      <button type="button" data-delete-id="${escapeHtml(p.id)}" class="font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Delete</button>
                    </div>
                  </div>
                </div>
              `;
            }

            return `
              <tr data-profile-row-id="${p.id}" class="${isHighlighted ? 'bg-emerald-100/80 ring-1 ring-inset ring-emerald-400' : 'hover:bg-[#F4FBF6]/80'}">
                <td class="px-4 py-3 font-medium text-slate-900">${escapeHtml(p.full_name)}</td>
                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeCls}">${escapeHtml(p.designation || 'Member')}</span></td>
                <td class="px-4 py-3 text-slate-600">${escapeHtml(p.sex || '—')} · ${escapeHtml(p.birth_date || '—')}</td>
                <td class="px-4 py-3 text-slate-700">${escapeHtml(p.purok || '—')}</td>
                <td class="no-print px-4 py-3 text-right">
                  <div class="inline-flex items-center gap-3">
                    <button type="button" data-edit-id="${escapeHtml(p.id)}" class="text-xs font-semibold text-[#166534] hover:text-[#14532D] cursor-pointer">Edit</button>
                    <button type="button" data-delete-id="${escapeHtml(p.id)}" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Delete</button>
                  </div>
                </td>
              </tr>
            `;
          })
          .join('');
      }

      function renderFolderTableHtml(place) {
        const allInPlace = state.profiles.filter((p) => Number(p.barangay_id) === Number(place.id));
        const membersOnly = allInPlace.filter((p) => (p.designation || '').toLowerCase() !== 'leader');
        const grouped = new Map();

        allInPlace.forEach((p) => {
          const batch = getBatchLabel(p);
          if (!grouped.has(batch)) grouped.set(batch, []);
          grouped.get(batch).push(p);
        });

        const batchNames = Array.from(grouped.keys()).sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
        const activeBatchFilter = state.batchFilter && (state.batchFilter === 'all' || grouped.has(state.batchFilter))
          ? state.batchFilter
          : 'all';

        const visibleBatches = activeBatchFilter === 'all' ? batchNames : [activeBatchFilter];
        const folderLeader = getFolderLeader(allInPlace, 'Unassigned');

        const filterButtonsHtml = batchNames.length > 1
          ? `
            <div class="no-print flex flex-wrap items-center gap-1.5 px-3.5 sm:px-4 py-2.5 bg-[#F7FCF8] border-b border-emerald-100">
              <button type="button" data-batch-filter="all" class="px-2.5 py-1 rounded-md text-xs font-semibold cursor-pointer ${activeBatchFilter === 'all' ? 'bg-[#166534] text-white' : 'bg-white border border-emerald-200 text-[#14532D]'}">All Batches (${membersOnly.length})</button>
              ${batchNames.map((b) => {
                const rows = grouped.get(b) || [];
                const count = rows.filter((r) => (r.designation || '').toLowerCase() !== 'leader').length;
                const active = activeBatchFilter === b;
                return `<button type="button" data-batch-filter="${escapeHtml(b)}" class="px-2.5 py-1 rounded-md text-xs font-semibold cursor-pointer ${active ? 'bg-[#166534] text-white' : 'bg-white border border-emerald-200 text-[#14532D]'}">${escapeHtml(b)} (${count}/${MAX_MEMBERS})</button>`;
              }).join('')}
            </div>
          `
          : '';

        const batchSectionsHtml = visibleBatches.length
          ? visibleBatches.map((batchName) => {
              const rows = grouped.get(batchName) || [];
              const batchMembers = rows.filter((r) => (r.designation || '').toLowerCase() !== 'leader').length;
              const batchLeader = getBatchLeader(rows, 'Unassigned');
              const quota = getBatchQuotaMeta(batchMembers);
              return `
                <div class="border-t border-emerald-200 first:border-t-0">
                  <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-[#F4FBF6]">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span class="rounded-md bg-[#166534] px-2 py-0.5 text-xs font-semibold text-white">${escapeHtml(batchName)}</span>
                      <span class="text-xs font-semibold text-slate-700 tabular-nums">${batchMembers} / ${MAX_MEMBERS} members</span>
                      <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold ${quota.badgeCls}">${escapeHtml(quota.status)}</span>
                    </div>
                    <span class="text-xs font-semibold text-[#14532D]">Batch Leader: ${escapeHtml(batchLeader)}</span>
                  </div>
                  <div class="h-1.5 w-full bg-emerald-100 overflow-hidden">
                    <div class="h-full ${quota.barCls}" style="width:${quota.pct}%"></div>
                  </div>
                  <div class="md:hidden divide-y divide-emerald-100">${renderProfileRows(rows, true)}</div>
                  <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                      <thead class="bg-white text-[11px] uppercase tracking-wider text-slate-600 border-b border-emerald-100">
                        <tr>
                          <th class="px-4 py-2.5">Full Name</th>
                          <th class="px-4 py-2.5">Designation</th>
                          <th class="px-4 py-2.5">Sex / Birth Date</th>
                          <th class="px-4 py-2.5">Purok</th>
                          <th class="no-print px-4 py-2.5 text-right">Actions</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-emerald-50">${renderProfileRows(rows, false)}</tbody>
                    </table>
                  </div>
                </div>
              `;
            }).join('')
          : '<p class="p-4 text-center text-xs text-slate-500">No resident records in this folder yet.</p>';

        return `
          <div class="rounded-xl border border-emerald-200 overflow-hidden bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 sm:px-4 py-3 bg-[#DCECE2]/70 border-b border-emerald-200">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="h-3 w-3 rounded-sm bg-[#166534]"></span>
                <h3 class="font-bold text-sm sm:text-base text-[#14532D]">${escapeHtml(place.name)} Folder</h3>
                <span class="text-xs text-slate-600 tabular-nums">(${membersOnly.length} members · ${batchNames.length || 1} batch(es) · ${MIN_MEMBERS}–${MAX_MEMBERS}/batch)</span>
              </div>
              <div class="flex items-center gap-3 flex-wrap">
                <span class="text-xs font-medium text-[#166534]">Folder Leader: ${escapeHtml(folderLeader)}</span>
                <a href="entry.php?barangay_id=${place.id}" class="no-print text-xs font-semibold text-[#14532D] underline hover:text-[#166534]">+ Add Resident</a>
              </div>
            </div>
            ${filterButtonsHtml}
            <div>${batchSectionsHtml}</div>
          </div>
        `;
      }

      function renderAll() {
        const activePlace = state.places.find((p) => Number(p.id) === Number(state.activePlaceId)) || state.places[0] || null;

        const grid = document.getElementById('foldersGrid');
        grid.innerHTML = state.places
          .map((place) => {
            const placeProfiles = state.profiles.filter((p) => Number(p.barangay_id) === Number(place.id));
            const cardLeader = getFolderLeader(placeProfiles, 'Unassigned');
            const membersOnly = placeProfiles.filter((p) => (p.designation || '').toLowerCase() !== 'leader');
            const memberCount = membersOnly.length;
            const batchCount = new Set(placeProfiles.map((p) => getBatchLabel(p))).size || 1;
            const isActive = activePlace && Number(place.id) === Number(activePlace.id);
            const quota = getBatchQuotaMeta(memberCount);

            return `
              <button
                type="button"
                data-folder-id="${place.id}"
                class="text-left rounded-xl border p-3.5 sm:p-4 transition cursor-pointer ${
                  isActive && !state.expandAll
                    ? 'bg-[#E9F5EE] border-[#166534] ring-2 ring-emerald-600/20'
                    : 'bg-[#F7FCF8] border-emerald-200 hover:bg-[#F0FAF4]'
                }"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="inline-flex items-center gap-2 font-bold text-[#14532D] truncate">
                    <span class="h-3 w-5 rounded-t-sm bg-[#166534] shrink-0"></span>
                    <span class="truncate">${escapeHtml(place.name)}</span>
                  </span>
                  <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums shrink-0 ${quota.badgeCls}">
                    ${memberCount} mem · ${batchCount}b
                  </span>
                </div>
                <div class="mt-3 h-1.5 w-full rounded-full bg-emerald-100 overflow-hidden">
                  <div class="h-full ${quota.barCls}" style="width:${quota.pct}%"></div>
                </div>
                <p class="mt-2.5 text-xs text-slate-600 truncate">
                  Leader: <span class="font-medium text-slate-800">${escapeHtml(cardLeader)}</span>
                  <span class="ml-1.5 text-[11px] font-medium text-[#166534]">· ${escapeHtml(quota.status)}</span>
                </p>
              </button>
            `;
          })
          .join('');

        grid.querySelectorAll('[data-folder-id]').forEach((btn) => {
          btn.addEventListener('click', () => {
            openFolderPreview(Number(btn.getAttribute('data-folder-id')));
          });
        });

        const details = document.getElementById('folderDetailsContainer');
        if (!state.places.length) {
          details.innerHTML = '<p class="text-sm text-slate-500">No barangay folders registered yet. Use <strong>Register</strong> to add one.</p>';
        } else if (state.expandAll) {
          details.innerHTML = state.places.map((p) => renderFolderTableHtml(p)).join('');
        } else {
          details.innerHTML = activePlace ? renderFolderTableHtml(activePlace) : '';
        }

        details.querySelectorAll('[data-edit-id]').forEach((btn) => {
          btn.addEventListener('click', () => openEditProfileModal(Number(btn.getAttribute('data-edit-id'))));
        });

        details.querySelectorAll('[data-delete-id]').forEach((btn) => {
          btn.addEventListener('click', () => deleteProfile(Number(btn.getAttribute('data-delete-id'))));
        });

        details.querySelectorAll('[data-batch-filter]').forEach((btn) => {
          btn.addEventListener('click', () => {
            state.batchFilter = btn.getAttribute('data-batch-filter') || 'all';
            renderAll();
          });
        });
      }

      editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('saveEditBtn');
        const payload = {
          id: Number(document.getElementById('edit_id').value),
          full_name: document.getElementById('edit_full_name').value.trim(),
          designation: document.getElementById('edit_designation').value,
          sex: document.getElementById('edit_sex').value,
          birth_date: document.getElementById('edit_birth_date').value,
          purok: document.getElementById('edit_purok').value.trim(),
          csrf_token: CSRF_TOKEN,
        };

        saveBtn.disabled = true;
        try {
          const res = await fetch('api/update_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
          });
          const data = await res.json().catch(() => ({}));
          if (!res.ok || data.ok === false) {
            throw new Error(data.error || 'Failed to update record.');
          }

          const idx = state.profiles.findIndex((p) => Number(p.id) === Number(payload.id));
          if (idx !== -1) {
            state.profiles[idx] = {
              ...state.profiles[idx],
              full_name: payload.full_name,
              designation: payload.designation,
              sex: payload.sex,
              birth_date: payload.birth_date,
              purok: payload.purok,
            };
            state.profiles.sort((a, b) => a.full_name.localeCompare(b.full_name));
            state.highlightedProfileId = payload.id;
          }

          closeEditProfileModal();
          renderAll();
          showToast('Resident record updated.');
        } catch (err) {
          showToast(err.message, true);
        } finally {
          saveBtn.disabled = false;
        }
      });

      async function deleteProfile(id) {
        if (!confirm('Remove this resident record from the folder?')) return;
        try {
          const res = await fetch('api/delete_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, csrf_token: CSRF_TOKEN }),
          });
          const data = await res.json().catch(() => ({}));
          if (!res.ok || data.ok === false) {
            throw new Error(data.error || 'Failed to delete record.');
          }
          state.profiles = state.profiles.filter((p) => Number(p.id) !== Number(id));
          if (Number(state.highlightedProfileId) === Number(id)) {
            state.highlightedProfileId = null;
          }
          renderAll();
          showToast('Resident record removed.');
        } catch (err) {
          showToast(err.message, true);
        }
      }

      searchInput.addEventListener('focus', renderSearchDropdown);
      searchInput.addEventListener('input', renderSearchDropdown);
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          searchDropdown.classList.add('hidden');
          closeEditProfileModal();
        }
      });

      window.addEventListener('resize', () => {
        if (!searchDropdown.classList.contains('hidden')) {
          positionMobileDropdown();
        }
      });

      document.addEventListener('click', (e) => {
        if (!searchBoxWrap.contains(e.target) && !searchDropdown.contains(e.target)) {
          searchDropdown.classList.add('hidden');
        }
      });

      document.getElementById('toggleAllFoldersBtn').addEventListener('click', (e) => {
        state.expandAll = !state.expandAll;
        e.currentTarget.textContent = state.expandAll ? 'Single Folder View' : 'Expand All Folders';
        renderAll();
      });

      document.getElementById('exportCsvBtn').addEventListener('click', () => {
        const placeMap = Object.fromEntries(state.places.map((p) => [Number(p.id), p.name]));
        const headers = ['Barangay', 'Batch', 'Leader', 'Full Name', 'Designation', 'Sex', 'Birth Date', 'Purok'];
        const lines = [headers.join(',')];
        state.profiles.forEach((p) => {
          const row = [
            placeMap[Number(p.barangay_id)] || '',
            getBatchLabel(p),
            resolveProfileBatchLeader(p),
            p.full_name,
            p.designation,
            p.sex,
            p.birth_date,
            p.purok,
          ].map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`);
          lines.push(row.join(','));
        });
        const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'brgysync-folders.csv';
        a.click();
        URL.revokeObjectURL(url);
      });

      renderAll();
    }
  </script>
</body>
</html>