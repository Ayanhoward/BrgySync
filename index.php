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
$leaderExpr = in_array('listed_by_leader', $cols, true) ? 'listed_by_leader' : "'' AS listed_by_leader";

$resProfiles = $conn->query(
  "SELECT id, barangay_id, full_name, {$designationExpr}, {$leaderExpr}, sex, birth_date, purok
   FROM brgysync_profiles
   ORDER BY id ASC"
);
if ($resProfiles) {
  while ($row = $resProfiles->fetch_assoc()) {
    $profiles[] = [
      'id' => (int)$row['id'],
      'barangay_id' => (int)$row['barangay_id'],
      'full_name' => (string)$row['full_name'],
      'designation' => (string)($row['designation'] ?? 'Member'),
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
    ? 'bs-nav-pill bs-nav-pill--active'
    : 'bs-nav-pill bs-nav-pill--idle';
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
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="assets/brgysync-theme.css" />
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: #e9f3ed;
      color: #0f2419;
    }
    .tabular-nums { font-variant-numeric: tabular-nums; }
    .bs-header {
      position: sticky;
      top: 0;
      z-index: 30;
      background: #dcebe2;
      border-bottom: 1px solid rgba(15, 81, 50, 0.16);
      overflow: hidden;
    }
    .bs-surface {
      position: relative;
      background: rgba(255, 255, 255, 0.96);
      border: 1px solid rgba(15, 81, 50, 0.14);
      box-shadow: 0 12px 28px -22px rgba(15, 36, 25, 0.35);
    }
    .bs-nav-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.42rem 0.9rem;
      border-radius: 0.6rem;
      font-size: 0.8125rem;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
    }
    .bs-nav-pill--idle {
      background: rgba(255, 255, 255, 0.82);
      color: #0f3d26;
      border: 1px solid rgba(15, 81, 50, 0.16);
    }
    .bs-nav-pill--idle:hover { background: #ffffff; }
    .bs-nav-pill--active {
      background: #0f5132;
      color: #ffffff;
      border: 1px solid #0f5132;
    }
    .bs-input {
      width: 100%;
      border-radius: 0.65rem;
      border: 1px solid #bfd4c7;
      background: #f7fbf8;
      color: #0f2419;
      padding: 0.55rem 0.75rem;
      outline: none;
    }
    .bs-input:focus {
      background: #ffffff;
      border-color: #0f5132;
      box-shadow: 0 0 0 3px rgba(15, 81, 50, 0.14);
    }
    .bs-btn-primary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 0.65rem;
      background: #0f5132;
      color: #ffffff;
      font-size: 0.8125rem;
      font-weight: 600;
      padding: 0.55rem 1rem;
      border: 1px solid #0f5132;
      text-decoration: none;
      cursor: pointer;
    }
    .bs-btn-primary:hover { background: #0c4128; }
    .bs-btn-secondary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 0.65rem;
      background: #ffffff;
      color: #0f3d26;
      font-size: 0.8125rem;
      font-weight: 600;
      padding: 0.55rem 0.95rem;
      border: 1px solid #bfd4c7;
      text-decoration: none;
      cursor: pointer;
    }
    .bs-btn-secondary:hover { background: #edf6f0; }
    #searchDropdown, #previewFolderList, #exportPreviewList, #unassignedAssignList {
      -webkit-overflow-scrolling: touch;
    }
    #activeFolderCard, #kpiCarouselViewport {
      touch-action: pan-y;
      user-select: none;
    }
    .kpi-accent {
      border-left: 3px solid var(--accent, #0f5132);
    }
    .folder-card {
      position: relative;
      overflow: hidden;
      transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease, background-color 160ms ease;
    }
    .folder-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 22px -14px rgba(15, 81, 50, 0.35);
    }
    .folder-card-active::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 4px;
      background: var(--accent, #0f5132);
    }
    .toolbar-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
      white-space: nowrap;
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
    @media (min-width: 1180px) {
      .bs-folders-head {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 1rem !important;
      }
      .bs-folders-toolbar {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 0.5rem !important;
        width: auto !important;
        flex-shrink: 0 !important;
      }
      .bs-folders-toolbar #searchBoxWrap {
        width: 16rem !important;
        min-width: 13rem !important;
        flex: 0 1 16rem !important;
      }
      #foldersGrid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
      }
    }
  </style>
</head>
<body class="min-h-screen antialiased">
  <header class="bs-header no-print shadow-2xs">
    <img
      src="Hugpong%20Surigao%20Green%20Banner.png"
      alt=""
      aria-hidden="true"
      class="pointer-events-none select-none absolute inset-0 h-full w-full object-cover object-center opacity-55 brightness-105 contrast-105 scale-105"
      onerror="this.remove();"
    />
    <div
      aria-hidden="true"
      class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#d7e8de]/90 via-[#d7e8de]/55 to-[#d7e8de]/90"
    ></div>

    <div class="relative z-10 max-w-7xl mx-auto px-3 sm:px-6 py-2.5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
      <div class="flex items-center gap-2.5 sm:gap-3.5 min-w-0">
        <div class="relative h-9 w-9 sm:h-11 sm:w-11 rounded-full bg-white border border-emerald-900/15 shadow-xs overflow-hidden flex items-center justify-center shrink-0">
          <img
            src="logo.png"
            alt="BrgySync Logo"
            class="h-full w-full object-contain p-0.5"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
          />
          <span class="hidden font-bold tracking-tight text-[#0f3d26] text-sm">BS</span>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="font-bold text-sm sm:text-lg tracking-tight text-[#0f3d26] truncate">BrgySync Registry</h1>
            <span class="px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-white/95 border border-emerald-900/15 text-[#0f5132]">
              Unique Lock Active
            </span>
          </div>
          <p class="text-[11px] sm:text-xs text-slate-700 truncate">Municipality of Barobo · Multi-Barangay Resident Profiling</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="px-3 py-1.5 rounded-lg bg-white/90 border border-emerald-900/15 text-xs font-medium text-[#0f3d26]">
          <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <a
          href="logout.php"
          class="px-3.5 py-2 rounded-lg bg-white/90 hover:bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 transition"
        >
          Sign Out
        </a>
      </div>
    </div>

    <nav class="relative z-10 max-w-7xl mx-auto px-3 sm:px-6 pb-2.5 flex items-center gap-1.5 overflow-x-auto">
      <a href="index.php?page=home" class="<?= navClass($page === 'home') ?>">Home</a>
      <a href="index.php?page=barangays" class="<?= navClass($page === 'barangays') ?>">Barangays</a>
      <a href="entry.php" class="<?= navClass(false) ?>">Register</a>
      <a href="index.php?page=about" class="<?= navClass($page === 'about') ?>">About</a>
    </nav>
  </header>

  <main class="max-w-7xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
    <div id="toastBanner" class="no-print hidden rounded-xl border px-4 py-3 text-sm font-medium shadow-xs"></div>

    <?php if ($page === 'home'): ?>
      <section class="bs-surface rounded-2xl p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5 max-w-2xl">
          <p class="text-[11px] font-semibold uppercase tracking-widest text-[#0f5132]">Municipal Registry Portal</p>
          <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#0f3d26]">Welcome to BrgySync</h2>
          <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
            Manage multi-barangay resident records for the Municipality of Barobo with global duplicate prevention, leader-based grouping, and fast folder browsing.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?page=barangays" class="bs-btn-primary shadow-xs">
            Open Barangay Folders
          </a>
          <a href="entry.php" class="bs-btn-secondary">
            + Register Resident
          </a>
        </div>
      </section>

      <section class="grid grid-cols-1 lg:grid-cols-4 gap-3 sm:gap-4 items-stretch">
        <div class="bs-surface lg:col-span-3 rounded-2xl p-3 sm:p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2 px-1">
            <span id="kpiSlideLabel" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
              Registry Overview · Synced with Active Folder
            </span>
            <span
              id="folderQuotaBadge"
              class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-100/90 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-950"
            >
              Ready
            </span>
          </div>

          <div
            id="kpiCarouselViewport"
            tabindex="0"
            class="overflow-hidden rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-700/25"
          >
            <div
              id="kpiCarouselTrack"
              class="flex transition-transform duration-300 ease-out will-change-transform"
              data-slide="0"
            >
              <div class="w-full shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Registered Places</p>
                  <p id="kpiPlaces" class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#0f3d26] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Active barangay folders</p>
                </div>
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Assigned Leaders</p>
                  <p id="kpiLeaders" class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#0f3d26] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Across barangay folders</p>
                </div>
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Members</p>
                  <p id="kpiMembers" class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#0f3d26] tabular-nums">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Grouped under leaders</p>
                </div>
              </div>

              <div class="w-full shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Folder Members</p>
                  <p id="kpiFolderMembers" class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#0f3d26] tabular-nums">0</p>
                  <p id="kpiFolderPlaceSub" class="mt-1 text-[11px] sm:text-xs text-slate-500 truncate">Active barangay</p>
                </div>
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Folder Leader</p>
                  <p id="kpiFolderLeader" class="mt-1.5 text-lg sm:text-xl font-bold text-[#0f3d26] truncate">Unassigned</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Primary group leader</p>
                </div>
                <div class="kpi-accent rounded-xl bg-[#fafcfb] border border-emerald-900/10 p-3.5 sm:p-4">
                  <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Leader Groups</p>
                  <p id="kpiFolderGroups" class="mt-1.5 text-lg sm:text-xl font-bold text-[#0f3d26] truncate">0</p>
                  <p class="mt-1 text-[11px] sm:text-xs text-slate-500">Active leader rosters</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          id="activeFolderCard"
          tabindex="0"
          aria-label="Active Folder — swipe or use arrows to browse barangays"
          class="bs-surface rounded-2xl p-3.5 sm:p-4 flex flex-col justify-between focus:outline-none focus:ring-2 focus:ring-emerald-700/25"
        >
          <div class="flex items-center justify-between gap-1.5">
            <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-slate-500">Active Folder</p>
            <div class="flex items-center gap-1">
              <span id="kpiActiveIndex" class="text-[10px] font-semibold text-slate-400 tabular-nums mr-0.5">0/0</span>
              <select
                id="activeFolderJump"
                aria-label="Jump to barangay folder"
                class="rounded-md border border-emerald-900/15 bg-[#f7faf8] px-1.5 py-0.5 text-[10px] font-semibold text-[#0f3d26] max-w-[110px]"
              ></select>
              <button
                type="button"
                id="prevFolderBtn"
                aria-label="Previous barangay"
                class="h-6 w-6 rounded-md border border-emerald-900/15 bg-[#f7faf8] hover:bg-[#dcebe2] text-[#0f3d26] text-xs font-bold flex items-center justify-center cursor-pointer"
              >
                ‹
              </button>
              <button
                type="button"
                id="nextFolderBtn"
                aria-label="Next barangay"
                class="h-6 w-6 rounded-md border border-emerald-900/15 bg-[#f7faf8] hover:bg-[#dcebe2] text-[#0f3d26] text-xs font-bold flex items-center justify-center cursor-pointer"
              >
                ›
              </button>
            </div>
          </div>

          <div class="mt-1">
            <p id="kpiActiveName" class="text-xl sm:text-2xl font-bold tracking-tight text-[#0f3d26] truncate">—</p>
            <p id="kpiActiveCap" class="mt-0.5 text-[11px] sm:text-xs text-slate-500 tabular-nums">0 members</p>
          </div>

          <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
            <span id="kpiActiveLeader" class="text-slate-600 truncate">Leader: Unassigned</span>
            <a id="kpiActiveLink" href="index.php?page=barangays" class="shrink-0 font-semibold text-[#0f5132] hover:underline">
              Open →
            </a>
          </div>
        </div>
      </section>

    <?php elseif ($page === 'about'): ?>
      <section class="bs-surface rounded-2xl p-5 sm:p-6 space-y-5">
        <div class="border-b border-emerald-900/10 pb-3.5">
          <h2 class="text-xl font-bold tracking-tight text-[#0f3d26]">About BrgySync</h2>
          <p class="text-xs sm:text-sm text-slate-600 mt-1">
            BrgySync is a multi-barangay resident profiling and folder management system built for the Municipality of Barobo.
          </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div class="rounded-xl bg-[#f7faf8] border border-emerald-900/10 p-4 space-y-1.5">
            <h3 class="text-sm font-bold text-[#0f3d26]">Unique Lock Protection</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Normalized names and first/last name signatures are checked globally across all barangays to block duplicate resident records.</p>
          </div>
          <div class="rounded-xl bg-[#f7faf8] border border-emerald-900/10 p-4 space-y-1.5">
            <h3 class="text-sm font-bold text-[#0f3d26]">Leader-Based Grouping</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Residents inside each barangay folder are organized directly under their assigned Leader with the leader pinned first.</p>
          </div>
          <div class="rounded-xl bg-[#f7faf8] border border-emerald-900/10 p-4 space-y-1.5">
            <h3 class="text-sm font-bold text-[#0f3d26]">Fast Search & Exports</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Filter residents instantly by name, leader, purok, or designation, edit inline via modal, print rosters, or export clean CSV files.</p>
          </div>
        </div>
      </section>
    <?php else: ?>
      <section class="bs-surface rounded-2xl p-4 sm:p-6 space-y-5">
        <div class="bs-folders-head flex flex-col xl:flex-row xl:items-center justify-between gap-3.5 border-b border-emerald-900/10 pb-4">
          <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-bold tracking-tight text-[#0f3d26]">Barangay Folders</h2>
            <p id="searchStatusText" class="text-xs text-slate-500 mt-0.5">Select any barangay card to preview its roster or jump straight to its full folder.</p>
          </div>
          <div class="bs-folders-toolbar no-print flex flex-wrap xl:flex-nowrap items-center gap-2 w-full xl:w-auto">
            <div id="searchBoxWrap" class="relative w-full sm:w-72 xl:w-64 shrink-0">
              <svg
                class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.3-4.3"></path>
              </svg>
              <input
                id="folderSearch"
                type="text"
                autocomplete="off"
                placeholder="Search name, leader, purok..."
                class="bs-input !pl-9 !pr-3 !py-2 !text-xs sm:!text-sm"
              />
              <div
                id="searchDropdown"
                class="hidden fixed sm:absolute left-3 right-3 sm:left-0 sm:right-0 mt-1.5 z-40 rounded-xl bg-white border border-emerald-900/15 shadow-xl max-h-[60vh] sm:max-h-80 overflow-y-auto"
              ></div>
            </div>
            <button
              type="button"
              id="toggleAllFoldersBtn"
              class="bs-btn-secondary toolbar-btn !min-h-[40px]"
            >
              Expand All
            </button>
            <button
              type="button"
              id="openBulkImportBtn"
              class="bs-btn-primary toolbar-btn !min-h-[40px] shadow-xs"
            >
              Import Under Leader
            </button>
            <button
              type="button"
              id="openExportModalBtn"
              class="bs-btn-secondary toolbar-btn !min-h-[40px]"
            >
              Export CSV
            </button>
          </div>
        </div>

        <div id="foldersGrid" class="no-print grid gap-3 sm:gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-3"></div>
        <div id="folderDetailsContainer" class="space-y-4 scroll-mt-28"></div>
      </section>
    <?php endif; ?>
  </main>

  <?php if ($page === 'barangays'): ?>
    <div id="folderPreviewModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-0 sm:p-4">
      <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-900/15 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3.5 bg-[#dcebe2] border-b border-emerald-900/10">
          <div class="min-w-0 pr-2">
            <h3 id="previewFolderTitle" class="text-sm font-bold text-[#0f3d26] truncate">Folder Preview</h3>
            <p id="previewFolderMeta" class="text-[11px] text-slate-600 truncate tabular-nums">0 members</p>
          </div>
          <button
            type="button"
            id="closePreviewModal"
            class="h-8 w-8 rounded-lg bg-white/85 hover:bg-white text-slate-700 text-sm font-bold cursor-pointer shrink-0"
          >
            ×
          </button>
        </div>

        <div id="previewFolderList" class="p-4 space-y-2 max-h-60 overflow-y-auto text-sm"></div>

        <div class="flex items-center justify-between gap-2 px-4 py-3 bg-[#f7faf8] border-t border-emerald-900/10">
          <a
            id="previewAddResidentLink"
            href="entry.php"
            class="text-xs font-semibold text-[#0f5132] hover:underline"
          >
            + Add Resident
          </a>
          <div class="flex items-center gap-2">
            <button
              type="button"
              id="cancelPreviewBtn"
              class="bs-btn-secondary !min-h-[36px] !px-3 !py-1.5 !text-xs"
            >
              Close
            </button>
            <button
              type="button"
              id="openFullFolderBtn"
              class="bs-btn-primary !min-h-[36px] !px-3.5 !py-1.5 !text-xs"
            >
              View Full Folder
            </button>
          </div>
        </div>
      </div>
    </div>

    <div id="editProfileModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-0 sm:p-4">
      <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-900/15 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3.5 bg-[#dcebe2] border-b border-emerald-900/10">
          <h3 class="text-sm font-bold text-[#0f3d26]">Edit Resident</h3>
          <button
            type="button"
            id="closeEditModal"
            class="h-8 w-8 rounded-lg bg-white/85 hover:bg-white text-slate-700 text-sm font-bold cursor-pointer shrink-0"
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
              class="bs-input !text-sm"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="edit_designation" class="block text-xs font-semibold text-slate-700 mb-1">Designation</label>
              <select
                id="edit_designation"
                name="designation"
                class="bs-input !text-sm"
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
                class="bs-input !text-sm"
              >
                <option value="">—</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
          </div>

          <div>
            <label for="edit_leader" class="block text-xs font-semibold text-slate-700 mb-1">Assigned Leader</label>
            <select
              id="edit_leader"
              name="listed_by_leader"
              class="bs-input !text-sm"
            ></select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="edit_birth_date" class="block text-xs font-semibold text-slate-700 mb-1">Birth Date</label>
              <input
                type="date"
                id="edit_birth_date"
                name="birth_date"
                class="bs-input !text-sm tabular-nums"
              />
            </div>
            <div>
              <label for="edit_purok" class="block text-xs font-semibold text-slate-700 mb-1">Purok</label>
              <input
                type="text"
                id="edit_purok"
                name="purok"
                placeholder="e.g. Purok - 1"
                class="bs-input !text-sm"
              />
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button
              type="button"
              id="cancelEditBtn"
              class="bs-btn-secondary !min-h-[38px] !px-3.5 !py-2 !text-xs"
            >
              Cancel
            </button>
            <button
              type="submit"
              id="saveEditBtn"
              class="bs-btn-primary !min-h-[38px] !px-4 !py-2 !text-xs"
            >
              Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>

    <div id="unassignedAssignModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-0 sm:p-4">
      <div class="w-full max-w-lg rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-900/15 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3.5 bg-[#dcebe2] border-b border-emerald-900/10">
          <div>
            <h3 class="text-sm font-bold text-[#0f3d26]">Assign Residents · Unassigned Leader</h3>
            <p id="unassignedAssignMeta" class="text-[11px] text-slate-600">Select residents in this barangay</p>
          </div>
          <button type="button" id="closeUnassignedModalBtn" class="h-8 w-8 rounded-lg bg-white/85 hover:bg-white text-slate-700 text-sm font-bold cursor-pointer">×</button>
        </div>

        <form id="unassignedAssignForm" class="p-4 space-y-3 text-sm">
          <div class="flex items-center justify-between gap-2 text-xs">
            <span class="font-semibold text-slate-700">Checked = under Unassigned Leader</span>
            <div class="flex items-center gap-2">
              <button type="button" id="unassignedSelectAllBtn" class="font-semibold text-[#0f5132] hover:underline cursor-pointer">Select All</button>
              <button type="button" id="unassignedClearAllBtn" class="font-semibold text-slate-600 hover:underline cursor-pointer">Clear</button>
            </div>
          </div>

          <div id="unassignedAssignList" class="max-h-64 overflow-y-auto rounded-xl border border-emerald-900/15 divide-y divide-emerald-900/10"></div>

          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" id="cancelUnassignedModalBtn" class="bs-btn-secondary !min-h-[38px] !px-3.5 !py-2 !text-xs">Cancel</button>
            <button type="submit" id="saveUnassignedAssignBtn" class="bs-btn-primary !min-h-[38px] !px-4 !py-2 !text-xs">Save Assignments</button>
          </div>
        </form>
      </div>
    </div>

    <div id="bulkImportModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-0 sm:p-4">
      <div class="w-full max-w-2xl rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-900/15 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3.5 bg-[#dcebe2] border-b border-emerald-900/10">
          <div>
            <h3 class="text-sm font-bold text-[#0f3d26]">Import Under Leader</h3>
            <p class="text-[11px] text-slate-600">Select barangay and leader, then paste rows or upload .csv / .tsv / .xlsx</p>
          </div>
          <button type="button" id="closeBulkImportBtn" class="h-8 w-8 rounded-lg bg-white/85 hover:bg-white text-slate-700 text-sm font-bold cursor-pointer">×</button>
        </div>

        <form id="bulkImportForm" class="p-4 space-y-3 text-sm">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div>
              <label for="bulkBarangaySelect" class="block text-xs font-semibold text-slate-700 mb-1">Barangay</label>
              <select id="bulkBarangaySelect" class="bs-input !min-h-0 !py-1.5 !text-xs font-semibold text-[#0f3d26]"></select>
            </div>
            <div>
              <label for="bulkBatchLeaderInput" class="block text-xs font-semibold text-slate-700 mb-1">Leader</label>
              <input id="bulkBatchLeaderInput" type="text" placeholder="Leader for these residents" class="bs-input !min-h-0 !py-1.5 !text-xs" />
            </div>
          </div>

          <div class="flex items-center justify-between gap-2">
            <input
              type="file"
              id="bulkImportFile"
              accept=".csv,.tsv,.xlsx"
              class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border file:border-emerald-900/15 file:bg-[#f7faf8] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#0f3d26]"
            />
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer shrink-0">
              <input type="checkbox" id="bulkAllowNearDup" class="rounded border-emerald-300 text-[#0f5132]" />
              Allow near-name matches
            </label>
          </div>

          <textarea
            id="bulkRawRows"
            rows="6"
            placeholder="Juan Dela Cruz | Member | Male | 1998-05-12 | Purok - 1
Maria Santos | Member | Female | 2001-09-20 | Purok - 3"
            class="bs-input p-3 !text-xs"
          ></textarea>

          <div id="bulkDuplicatesBox" class="hidden max-h-56 overflow-y-auto rounded-lg border border-rose-200 bg-rose-50/80 divide-y divide-rose-100 text-xs"></div>

          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" id="cancelBulkImportBtn" class="bs-btn-secondary !min-h-[38px] !px-3.5 !py-2 !text-xs">
              Close
            </button>
            <button type="submit" id="submitBulkImportBtn" class="bs-btn-primary !min-h-[38px] !px-4 !py-2 !text-xs">
              Run Import
            </button>
          </div>
        </form>
      </div>
    </div>

    <div id="exportCsvModal" class="no-print hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/45 backdrop-blur-[2px] p-0 sm:p-4">
      <div class="w-full max-w-xl rounded-t-2xl sm:rounded-2xl bg-white border border-emerald-900/15 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3.5 bg-[#dcebe2] border-b border-emerald-900/10">
          <div>
            <h3 class="text-sm font-bold text-[#0f3d26]">Export Barangay Roster (CSV)</h3>
            <p class="text-[11px] text-slate-600">Preview and export all leaders & members, 1 leader, or 2 leaders in a barangay</p>
          </div>
          <button type="button" id="closeExportModalBtn" class="h-8 w-8 rounded-lg bg-white/85 hover:bg-white text-slate-700 text-sm font-bold cursor-pointer">×</button>
        </div>

        <form id="exportCsvForm" class="p-4 space-y-3.5 text-sm">
          <div>
            <label for="exportBarangaySelect" class="block text-xs font-semibold text-slate-700 mb-1">Barangay</label>
            <select id="exportBarangaySelect" class="bs-input !py-2 !text-xs font-semibold text-[#0f3d26]"></select>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <label class="flex items-center gap-2 rounded-lg border border-emerald-900/10 bg-[#f7faf8] px-3 py-2 text-xs cursor-pointer">
              <input type="radio" name="exportScope" value="all" checked class="text-[#0f5132]" />
              <span>Entire barangay</span>
            </label>
            <label class="flex items-center gap-2 rounded-lg border border-emerald-900/10 bg-[#f7faf8] px-3 py-2 text-xs cursor-pointer">
              <input type="radio" name="exportScope" value="one" class="text-[#0f5132]" />
              <span>1 leader + members</span>
            </label>
            <label class="flex items-center gap-2 rounded-lg border border-emerald-900/10 bg-[#f7faf8] px-3 py-2 text-xs cursor-pointer">
              <input type="radio" name="exportScope" value="two" class="text-[#0f5132]" />
              <span>2 leaders + members</span>
            </label>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div id="exportLeader1Wrap" class="hidden">
              <label for="exportLeader1Select" class="block text-xs font-semibold text-slate-700 mb-1">Leader 1</label>
              <select id="exportLeader1Select" class="bs-input !py-2 !text-xs"></select>
            </div>
            <div id="exportLeader2Wrap" class="hidden">
              <label for="exportLeader2Select" class="block text-xs font-semibold text-slate-700 mb-1">Leader 2</label>
              <select id="exportLeader2Select" class="bs-input !py-2 !text-xs"></select>
            </div>
          </div>

          <div class="rounded-xl border border-emerald-900/15 bg-[#f7faf8] overflow-hidden">
            <div class="flex items-center justify-between gap-2 px-3 py-2 border-b border-emerald-900/10 bg-[#eef5f0]">
              <p id="exportPreviewCount" class="text-xs font-semibold text-[#0f3d26] tabular-nums">Ready to export: 0 record(s)</p>
              <span id="exportPreviewMeta" class="text-[11px] text-slate-600 tabular-nums"></span>
            </div>
            <div id="exportPreviewList" class="max-h-52 overflow-y-auto divide-y divide-emerald-900/10 text-xs"></div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" id="cancelExportModalBtn" class="bs-btn-secondary !min-h-[38px] !px-3.5 !py-2 !text-xs">
              Cancel
            </button>
            <button type="submit" id="downloadExportCsvBtn" class="bs-btn-primary !min-h-[38px] !px-4 !py-2 !text-xs">
              Download CSV
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <script src="assets/brgysync.js"></script>
  <script>
    const CURRENT_PAGE = <?= json_encode($page, JSON_UNESCAPED_SLASHES) ?>;
    const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
    const HISTORY_KEY = 'brgysync_search_history_v1';
    const ACTIVE_FOLDER_KEY = 'brgysync_active_folder_id_v1';

    const { escapeHtml, normalizeLeaderKey, showToast, apiPost, debounce } = window.BrgySync;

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
      folderClosed: false,
      closedFolderIds: new Set(),
      leaderFilter: 'all',
    };

    let kpiSlide = 0;

    function normLeaderName(v) {
      return normalizeLeaderKey(v);
    }

    function matchLeaderInFolder(attributed, activeLeaders) {
      const targetNorm = normLeaderName(attributed);
      if (!targetNorm) return '';
      const exact = activeLeaders.find((l) => normLeaderName(l) === targetNorm);
      if (exact) return exact;
      const prefixMatches = activeLeaders.filter((l) => normLeaderName(l).startsWith(`${targetNorm} `));
      return prefixMatches.length === 1 ? prefixMatches[0] : '';
    }

    function getPrimaryFolderLeader(rows) {
      const activeLeaders = rows.filter((r) => (r.designation || '').toLowerCase() === 'leader');
      if (!activeLeaders.length) return '';

      const seen = new Set();
      const leaders = [];

      activeLeaders.forEach((r) => {
        const clean = String(r.full_name || '').trim().replace(/\s+/g, ' ');
        const key = normLeaderName(clean);
        if (clean && !seen.has(key)) {
          seen.add(key);
          leaders.push(clean);
        }
      });

      const attributedPrimary = activeLeaders
        .map((r) => String(r.listed_by_leader || '').trim().replace(/\s+/g, ' '))
        .find((attr) => attr && normLeaderName(attr) !== 'unassigned leader');

      if (attributedPrimary) {
        const match = matchLeaderInFolder(attributedPrimary, leaders);
        return match || attributedPrimary;
      }

      return leaders[0] || '';
    }

    function getFolderLeadersOrdered(rows) {
      const leaders = [];
      const seen = new Set();

      rows.forEach((r) => {
        if ((r.designation || '').toLowerCase() === 'leader') {
          const clean = String(r.full_name || '').trim().replace(/\s+/g, ' ');
          const key = normLeaderName(clean);
          if (clean && !seen.has(key)) {
            seen.add(key);
            leaders.push(clean);
          }
        }
      });

      const primary = getPrimaryFolderLeader(rows);
      if (primary) {
        const primaryKey = normLeaderName(primary);
        return leaders.filter((l) => normLeaderName(l) === primaryKey).concat(
          leaders.filter((l) => normLeaderName(l) !== primaryKey)
        );
      }

      return leaders;
    }

    function getLeaderKey(profile, folderRows = []) {
      const activeLeaders = getFolderLeadersOrdered(folderRows);
      if (!activeLeaders.length) return 'Unassigned Leader';

      const isLeaderRow = (profile?.designation || '').toLowerCase() === 'leader';
      if (isLeaderRow) {
        const selfName = String(profile?.full_name || '').trim().replace(/\s+/g, ' ');
        const selfMatch = matchLeaderInFolder(selfName, activeLeaders);
        if (selfMatch) return selfMatch;
        if (selfName) return selfName;
      }

      const attributed = String(profile?.listed_by_leader || '').trim().replace(/\s+/g, ' ');
      if (attributed && normLeaderName(attributed) !== 'unassigned leader') {
        const match = matchLeaderInFolder(attributed, activeLeaders);
        if (match) return match;
        return attributed;
      }

      if (normLeaderName(attributed) === 'unassigned leader') {
        return 'Unassigned Leader';
      }

      return getPrimaryFolderLeader(folderRows) || 'Unassigned Leader';
    }

    function getFolderLeaderSummary(rows, fallback = 'Unassigned Leader') {
      const leaders = getFolderLeadersOrdered(rows);
      if (!leaders.length) return fallback;
      return leaders.length === 1 ? leaders[0] : `${leaders[0]} (+${leaders.length - 1})`;
    }

    function orderGroupRows(rows) {
      const leaders = rows.filter((r) => (r.designation || '').toLowerCase() === 'leader');
      const members = rows.filter((r) => (r.designation || '').toLowerCase() !== 'leader');
      return [...leaders, ...members];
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

    function getFolderBadge(memberCount, leaderCount) {
      if (leaderCount === 0 && memberCount === 0) {
        return { label: 'Empty Folder', cls: 'bg-slate-100 text-slate-700 border-slate-300' };
      }
      if (leaderCount === 0) {
        return { label: 'No Leader Assigned', cls: 'bg-amber-100 text-amber-900 border-amber-300' };
      }
      return { label: `${leaderCount} Leader Group(s)`, cls: 'bg-emerald-100 text-emerald-950 border-emerald-300' };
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
      const folderLeaders = getFolderLeadersOrdered(placeProfiles);
      const activeLeaderName = getFolderLeaderSummary(placeProfiles, 'Unassigned Leader');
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
      const folderGroupsEl = document.getElementById('kpiFolderGroups');

      if (folderMembersEl) folderMembersEl.textContent = String(activeMemberCount);
      if (folderPlaceSubEl) folderPlaceSubEl.textContent = activePlace ? `${activePlace.name} folder` : 'Active barangay';
      if (folderLeaderEl) folderLeaderEl.textContent = activeLeaderName;
      if (folderGroupsEl) folderGroupsEl.textContent = String(folderLeaders.length);

      const badgeEl = document.getElementById('folderQuotaBadge');
      if (badgeEl) {
        const badge = getFolderBadge(activeMemberCount, folderLeaders.length);
        badgeEl.textContent = badge.label;
        badgeEl.className = `inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${badge.cls}`;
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
      const editLeaderSelect = document.getElementById('edit_leader');

      const unassignedModal = document.getElementById('unassignedAssignModal');
      const unassignedForm = document.getElementById('unassignedAssignForm');
      const unassignedList = document.getElementById('unassignedAssignList');
      const unassignedMeta = document.getElementById('unassignedAssignMeta');
      let unassignedBarangayId = null;

      const bulkModal = document.getElementById('bulkImportModal');
      const bulkForm = document.getElementById('bulkImportForm');
      const bulkSelect = document.getElementById('bulkBarangaySelect');
      const bulkBatchLeaderInput = document.getElementById('bulkBatchLeaderInput');
      const bulkFile = document.getElementById('bulkImportFile');
      const bulkTextarea = document.getElementById('bulkRawRows');
      const bulkNearDup = document.getElementById('bulkAllowNearDup');
      const bulkDupBox = document.getElementById('bulkDuplicatesBox');

      const exportModal = document.getElementById('exportCsvModal');
      const exportForm = document.getElementById('exportCsvForm');
      const exportBarangaySelect = document.getElementById('exportBarangaySelect');
      const exportLeader1Wrap = document.getElementById('exportLeader1Wrap');
      const exportLeader2Wrap = document.getElementById('exportLeader2Wrap');
      const exportLeader1Select = document.getElementById('exportLeader1Select');
      const exportLeader2Select = document.getElementById('exportLeader2Select');
      const exportPreviewCount = document.getElementById('exportPreviewCount');
      const exportPreviewMeta = document.getElementById('exportPreviewMeta');
      const exportPreviewList = document.getElementById('exportPreviewList');
      const downloadExportCsvBtn = document.getElementById('downloadExportCsvBtn');

      editForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('saveEditBtn');
        const designationVal = document.getElementById('edit_designation').value;
        const fullNameVal = document.getElementById('edit_full_name').value.trim();
        const profileId = Number(document.getElementById('edit_id').value);
        const currentProfile = state.profiles.find((p) => Number(p.id) === profileId);
        const folderRows = currentProfile
          ? state.profiles.filter((r) => Number(r.barangay_id) === Number(currentProfile.barangay_id))
          : [];
        const rawLeader = (editLeaderSelect.value || '').trim();
        const folderLeadersAfterEdit = getFolderLeadersOrdered(
          folderRows.map((r) => (Number(r.id) === profileId ? { ...r, full_name: fullNameVal, designation: designationVal } : r))
        );
        const fallbackLeader = folderLeadersAfterEdit[0] || getPrimaryFolderLeader(folderRows);
        const chosenLeader = designationVal === 'Leader'
          ? (normLeaderName(rawLeader) === 'unassigned leader' ? (fallbackLeader || fullNameVal) : (rawLeader || fullNameVal))
          : (normLeaderName(rawLeader) === 'unassigned leader' ? 'Unassigned Leader' : (rawLeader || fallbackLeader || 'Unassigned Leader'));

        const payload = {
          id: profileId,
          full_name: fullNameVal,
          designation: designationVal,
          listed_by_leader: chosenLeader,
          sex: document.getElementById('edit_sex').value,
          birth_date: document.getElementById('edit_birth_date').value,
          purok: document.getElementById('edit_purok').value.trim(),
        };

        saveBtn.disabled = true;
        try {
          await apiPost('api/update_profile.php', payload, CSRF_TOKEN);
          const idx = state.profiles.findIndex((p) => Number(p.id) === Number(payload.id));
          if (idx !== -1) {
            state.profiles[idx] = {
              ...state.profiles[idx],
              full_name: payload.full_name,
              designation: payload.designation,
              listed_by_leader: payload.listed_by_leader,
              sex: payload.sex,
              birth_date: payload.birth_date,
              purok: payload.purok,
            };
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

      document.getElementById('edit_designation')?.addEventListener('change', (e) => {
        const profileId = Number(document.getElementById('edit_id').value || 0);
        const profile = state.profiles.find((p) => Number(p.id) === profileId);
        if (!profile || e.target.value !== 'Leader') return;

        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === Number(profile.barangay_id));
        const primary = getPrimaryFolderLeader(folderRows);
        if (primary && (!editLeaderSelect.value || normLeaderName(editLeaderSelect.value) === 'unassigned leader')) {
          editLeaderSelect.value = primary;
        }
      });

      function closeUnassignedModal() {
        unassignedModal?.classList.add('hidden');
        unassignedBarangayId = null;
      }

      function openUnassignedAssignModal(barangayId) {
        const brgyId = Number(barangayId);
        const place = state.places.find((p) => Number(p.id) === brgyId);
        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === brgyId);

        unassignedBarangayId = brgyId;
        if (unassignedMeta) {
          unassignedMeta.textContent = `${place?.name || 'Barangay'} · ${folderRows.length} resident(s)`;
        }

        unassignedList.innerHTML = folderRows.map((p) => {
          const checked = getLeaderKey(p, folderRows) === 'Unassigned Leader';
          return `
            <label class="flex items-center justify-between gap-3 px-3 py-2 bg-white hover:bg-[#f7faf8] cursor-pointer">
              <span class="flex items-center gap-2.5 min-w-0">
                <input type="checkbox" data-unassigned-id="${p.id}" ${checked ? 'checked' : ''} class="rounded border-emerald-300 text-[#0f5132]" />
                <span class="truncate font-medium text-slate-900">${escapeHtml(p.full_name)}</span>
              </span>
              <span class="shrink-0 text-[11px] text-slate-500">${escapeHtml(p.designation || 'Member')}</span>
            </label>
          `;
        }).join('') || '<p class="p-3 text-xs text-slate-500">No residents in this barangay.</p>';

        unassignedModal?.classList.remove('hidden');
      }

      document.getElementById('closeUnassignedModalBtn')?.addEventListener('click', closeUnassignedModal);
      document.getElementById('cancelUnassignedModalBtn')?.addEventListener('click', closeUnassignedModal);
      unassignedModal?.addEventListener('click', (e) => { if (e.target === unassignedModal) closeUnassignedModal(); });
      document.getElementById('unassignedSelectAllBtn')?.addEventListener('click', () => {
        unassignedList?.querySelectorAll('[data-unassigned-id]').forEach((cb) => { cb.checked = true; });
      });
      document.getElementById('unassignedClearAllBtn')?.addEventListener('click', () => {
        unassignedList?.querySelectorAll('[data-unassigned-id]').forEach((cb) => { cb.checked = false; });
      });

      unassignedForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!unassignedBarangayId) return;
        const btn = document.getElementById('saveUnassignedAssignBtn');
        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === unassignedBarangayId);
        const leaders = getFolderLeadersOrdered(folderRows);
        const checkedIds = new Set(
          Array.from(unassignedList.querySelectorAll('[data-unassigned-id]:checked')).map((cb) => Number(cb.dataset.unassignedId))
        );

        const updates = [];
        for (const p of folderRows) {
          const currentlyUnassigned = getLeaderKey(p, folderRows) === 'Unassigned Leader';
          const wantUnassigned = checkedIds.has(Number(p.id));
          if (currentlyUnassigned === wantUnassigned) continue;

          const nextLeader = wantUnassigned
            ? 'Unassigned Leader'
            : ((p.designation || '').toLowerCase() === 'leader' ? p.full_name : (leaders[0] || ''));

          updates.push({ profile: p, nextLeader });
        }

        if (!updates.length) {
          closeUnassignedModal();
          return;
        }

        btn.disabled = true;
        try {
          for (const { profile, nextLeader } of updates) {
            await apiPost('api/update_profile.php', {
              id: Number(profile.id),
              full_name: profile.full_name,
              designation: profile.designation || 'Member',
              listed_by_leader: nextLeader,
              sex: profile.sex || '',
              birth_date: profile.birth_date || '',
              purok: profile.purok || '',
            }, CSRF_TOKEN);
            profile.listed_by_leader = nextLeader;
          }
          closeUnassignedModal();
          renderAll();
          showToast(`Updated ${updates.length} resident assignment(s).`);
        } catch (err) {
          showToast(err.message, true);
        } finally {
          btn.disabled = false;
        }
      });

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

        const folderRowsById = new Map();
        for (const p of state.profiles) {
          const bId = Number(p.barangay_id);
          if (!folderRowsById.has(bId)) folderRowsById.set(bId, []);
          folderRowsById.get(bId).push(p);
        }

        const scored = [];
        for (let i = 0; i < state.profiles.length; i += 1) {
          const p = state.profiles[i];
          const bId = Number(p.barangay_id);
          const brgyName = placeMapById.get(bId) || '';
          const folderRows = folderRowsById.get(bId) || [];
          const leaderKey = getLeaderKey(p, folderRows);

          const normName = normalizeText(p.full_name);
          const normOther = normalizeText([
            brgyName,
            p.designation,
            p.listed_by_leader,
            leaderKey,
            p.purok,
            p.sex,
          ].join(' '));

          const inName = tokens.every((tok) => normName.includes(tok));
          const inAll = inName || tokens.every((tok) => `${normName} ${normOther}`.includes(tok));
          if (!inAll) continue;

          let score = 0;
          if (inName) score += 100;
          if (normName.startsWith(tokens[0])) score += 40;
          if (bId === Number(state.activePlaceId)) score += 10;

          scored.push({ profile: p, score, idx: i });
        }

        scored.sort((a, b) => (b.score - a.score) || (a.idx - b.idx));
        return scored.map((entry) => entry.profile);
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
            <div class="flex items-center justify-between px-3 py-2 border-b border-emerald-900/10 bg-[#f7faf8]">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Recent Searches</span>
              <button type="button" id="clearHistoryBtn" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                Clear
              </button>
            </div>
            <div class="divide-y divide-emerald-900/5">
              ${history.map((term) => `
                <button
                  type="button"
                  data-history-term="${escapeHtml(term)}"
                  class="w-full text-left px-3 py-2.5 text-xs font-medium text-slate-700 hover:bg-[#f4f9f6] flex items-center justify-between cursor-pointer"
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
              state.leaderFilter = 'all';
              renderSearchDropdown();
            });
          });
          return;
        }

        const matches = getMatchingProfiles(tokens).slice(0, 20);
        if (!matches.length) {
          searchDropdown.innerHTML = `<div class="px-3 py-3 text-xs text-slate-500">No matching resident names found.</div>`;
          positionMobileDropdown();
          searchDropdown.classList.remove('hidden');
          return;
        }

        searchDropdown.innerHTML = `
          <div class="px-3 py-1.5 border-b border-emerald-900/10 bg-[#f7faf8] text-[11px] font-semibold uppercase tracking-wider text-slate-500 tabular-nums">
            Matching Residents (${matches.length})
          </div>
          <div class="divide-y divide-emerald-900/5">
            ${matches.map((p) => {
              const brgyName = placeMapById.get(Number(p.barangay_id)) || 'Folder';
              const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === Number(p.barangay_id));
              const leaderKey = getLeaderKey(p, folderRows);
              return `
                <button
                  type="button"
                  data-select-profile-id="${p.id}"
                  data-select-barangay-id="${p.barangay_id}"
                  data-select-leader="${escapeHtml(leaderKey)}"
                  data-select-name="${escapeHtml(p.full_name)}"
                  class="w-full text-left px-3 py-2.5 hover:bg-[#f4f9f6] flex items-center justify-between gap-2 cursor-pointer"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 truncate">${escapeHtml(p.full_name)}</p>
                    <p class="text-[11px] text-slate-500 truncate">${escapeHtml(brgyName)} · Leader: <span class="font-medium text-[#0f3d26]">${escapeHtml(leaderKey)}</span> · ${escapeHtml(p.designation || 'Member')}</p>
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
            const leaderKey = btn.getAttribute('data-select-leader') || 'all';
            const fullName = btn.getAttribute('data-select-name') || '';

            saveSearchHistory(fullName);
            state.activePlaceId = barangayId;
            state.folderClosed = false;
            state.closedFolderIds.delete(barangayId);
            persistActiveFolder();
            state.highlightedProfileId = profileId;
            if (!state.expandAll) {
              state.leaderFilter = leaderKey;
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

      function openFolderPreview(placeId) {
        const targetId = Number(placeId);
        const place = state.places.find((p) => Number(p.id) === targetId);
        if (!place) return;

        previewPlaceId = targetId;
        const members = state.profiles.filter((r) => Number(r.barangay_id) === targetId);
        const membersOnly = members.filter((r) => (r.designation || '').toLowerCase() !== 'leader');
        const leaders = getFolderLeadersOrdered(members);

        previewTitle.textContent = `${place.name} Folder`;
        previewMeta.textContent = `${membersOnly.length} members • ${leaders.length} leader group(s)`;
        previewAddLink.href = `entry.php?barangay_id=${targetId}`;

        if (!members.length) {
          previewList.innerHTML = `<p class="text-xs text-slate-500 italic py-2">No residents recorded in this folder yet.</p>`;
        } else {
          const shown = orderGroupRows(members).slice(0, 5);
          const remaining = members.length - shown.length;
          previewList.innerHTML = shown
            .map((m) => `
              <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-900/10 bg-[#f7faf8] px-3 py-2">
                <div class="min-w-0">
                  <p class="text-xs font-medium text-slate-800 truncate">${escapeHtml(m.full_name)}</p>
                  <p class="text-[10px] text-slate-500 truncate">Leader: ${escapeHtml(getLeaderKey(m, members))}</p>
                </div>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                  (m.designation || '').toLowerCase() === 'leader'
                    ? 'bg-emerald-100 text-[#0f3d26]'
                    : 'bg-slate-100 text-slate-600'
                }">${escapeHtml(m.designation || 'Member')}</span>
              </div>
            `)
            .join('') + (remaining > 0 ? `<p class="text-[11px] text-slate-500 pt-1 tabular-nums">+ ${remaining} more resident(s) in full folder</p>` : '');
        }

        previewModal.classList.remove('hidden');
      }

      function closeFolderPreview() {
        previewModal.classList.add('hidden');
      }

      function openEditProfileModal(profileId) {
        const profile = state.profiles.find((p) => Number(p.id) === Number(profileId));
        if (!profile) return;

        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === Number(profile.barangay_id));
        const leaders = getFolderLeadersOrdered(folderRows);
        const currentLeader = String(profile.listed_by_leader || '').trim();

        editLeaderSelect.innerHTML = [
          '<option value="Unassigned Leader">Unassigned Leader</option>',
          ...leaders.map((name) => `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`),
        ].join('');

        const matchedLeader = matchLeaderInFolder(currentLeader, leaders);
        const selfMatch = (profile.designation || '').toLowerCase() === 'leader'
          ? matchLeaderInFolder(profile.full_name || '', leaders)
          : '';
        const primaryLeader = getPrimaryFolderLeader(folderRows);

        document.getElementById('edit_id').value = String(profile.id);
        document.getElementById('edit_full_name').value = profile.full_name || '';
        document.getElementById('edit_designation').value = profile.designation || 'Member';
        document.getElementById('edit_sex').value = profile.sex || '';
        editLeaderSelect.value = leaders.length
          ? (matchedLeader || selfMatch || primaryLeader || leaders[0])
          : 'Unassigned Leader';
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
        const leaders = getFolderLeadersOrdered(folderRows);
        bulkBatchLeaderInput.value = leaders[0] || '';

        bulkDupBox.classList.add('hidden');
        bulkDupBox.innerHTML = '';
        bulkModal.classList.remove('hidden');
      }

      document.getElementById('closePreviewModal')?.addEventListener('click', closeFolderPreview);
      document.getElementById('cancelPreviewBtn')?.addEventListener('click', closeFolderPreview);
      previewModal?.addEventListener('click', (e) => {
        if (e.target === previewModal) closeFolderPreview();
      });

      document.getElementById('closeEditModal')?.addEventListener('click', closeEditProfileModal);
      document.getElementById('cancelEditBtn')?.addEventListener('click', closeEditProfileModal);
      editModal?.addEventListener('click', (e) => {
        if (e.target === editModal) closeEditProfileModal();
      });

      document.getElementById('openBulkImportBtn')?.addEventListener('click', openBulkModal);
      document.getElementById('closeBulkImportBtn')?.addEventListener('click', () => bulkModal.classList.add('hidden'));
      document.getElementById('cancelBulkImportBtn')?.addEventListener('click', () => bulkModal.classList.add('hidden'));
      bulkModal?.addEventListener('click', (e) => { if (e.target === bulkModal) bulkModal.classList.add('hidden'); });

      bulkForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = document.getElementById('submitBulkImportBtn');
        const targetBarangayId = Number(bulkSelect.value || state.activePlaceId || 0);
        const brgyName = bulkSelect.options[bulkSelect.selectedIndex]?.text || '';
        const leaderName = bulkBatchLeaderInput.value.trim();
        const allowNear = bulkNearDup.checked;

        submitBtn.disabled = true;
        bulkDupBox.classList.add('hidden');
        bulkDupBox.innerHTML = '';

        try {
          let data;
          if (bulkFile.files && bulkFile.files.length > 0) {
            const fd = new FormData();
            fd.append('csrf_token', CSRF_TOKEN);
            fd.append('batch_leader', leaderName);
            fd.append('allow_near_duplicate', allowNear ? '1' : '0');
            fd.append('import_file', bulkFile.files[0]);
            const res = await fetch('api/bulk_import_profiles.php', {
              method: 'POST',
              headers: { 'X-CSRF-Token': CSRF_TOKEN },
              body: fd,
            });
            data = await res.json().catch(() => ({}));
            if (!res.ok || data.ok === false) throw new Error(data.error || 'Import failed.');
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
            data = await apiPost('api/bulk_import_profiles.php', {
              batch_leader: leaderName,
              allow_near_duplicate: allowNear,
              raw_rows: lines.join('\n'),
            }, CSRF_TOKEN);
          }

          const dups = Array.isArray(data.duplicates) ? data.duplicates : [];
          if (dups.length) {
            bulkDupBox.innerHTML = dups.map((d) => {
              const holders = (d.matches || [])
                .map((m) => `${escapeHtml(m.barangay_name)} · Leader: <strong>${escapeHtml(m.leader_name)}</strong>`)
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

          const imported = Array.isArray(data.imported) ? data.imported : [];
          imported.forEach((row) => {
            state.profiles.push({
              id: Number(row.id || Date.now() + Math.random()),
              barangay_id: Number(row.barangay_id || targetBarangayId),
              full_name: String(row.full_name || ''),
              designation: String(row.designation || 'Member'),
              listed_by_leader: String(row.listed_by_leader || leaderName),
              sex: String(row.sex || ''),
              birth_date: String(row.birth_date || ''),
              purok: String(row.purok || ''),
            });
          });

          if (imported.length > 0) {
            state.activePlaceId = targetBarangayId;
            state.folderClosed = false;
            state.closedFolderIds.delete(targetBarangayId);
            persistActiveFolder();
            bulkTextarea.value = '';
            bulkFile.value = '';
            renderAll();
          }

          showToast(`Imported ${data.imported_count || 0}, skipped ${data.skipped_count || 0}.`);
        } catch (err) {
          showToast(err.message, true);
        } finally {
          submitBtn.disabled = false;
        }
      });

      function getBarangayLeaderGroups(barangayId) {
        const rows = state.profiles.filter((r) => Number(r.barangay_id) === Number(barangayId));
        const groups = new Map();

        getFolderLeadersOrdered(rows).forEach((leaderName) => {
          groups.set(normLeaderName(leaderName), { key: leaderName, rows: [] });
        });

        rows.forEach((p) => {
          const label = getLeaderKey(p, rows);
          const norm = normLeaderName(label);
          if (!groups.has(norm)) {
            groups.set(norm, { key: label, rows: [] });
          }
          groups.get(norm).rows.push(p);
        });

        return Array.from(groups.values());
      }

      function getExportRows(groups, scope) {
        if (scope === 'one') {
          const l1 = exportLeader1Select?.value || '';
          const match = groups.find((g) => normLeaderName(g.key) === l1);
          return match ? orderGroupRows(match.rows) : [];
        }
        if (scope === 'two') {
          const l1 = exportLeader1Select?.value || '';
          const l2 = exportLeader2Select?.value || '';
          const chosenNorms = new Set([l1, l2].filter(Boolean));
          const rows = [];
          groups.forEach((g) => {
            if (chosenNorms.has(normLeaderName(g.key))) {
              rows.push(...orderGroupRows(g.rows));
            }
          });
          return rows;
        }
        return groups.flatMap((g) => orderGroupRows(g.rows));
      }

      function updateExportPreviewCount(groups, scope) {
        if (!exportPreviewCount || !exportPreviewList) return;
        const barangayId = Number(exportBarangaySelect?.value || 0);
        const brgyName = placeMapById.get(barangayId) || 'Barangay';
        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === barangayId);
        const sameTwoLeaders = scope === 'two'
          && Boolean(exportLeader1Select?.value)
          && exportLeader1Select.value === exportLeader2Select?.value;
        const rows = sameTwoLeaders ? [] : getExportRows(groups, scope);

        const leaderCount = rows.filter((r) => (r.designation || '').toLowerCase() === 'leader').length;
        const memberCount = rows.length - leaderCount;

        exportPreviewCount.textContent = `Ready to export: ${rows.length} record(s) from ${brgyName}`;
        if (exportPreviewMeta) {
          exportPreviewMeta.textContent = `${leaderCount} leader(s) · ${memberCount} member(s)`;
        }

        if (downloadExportCsvBtn) {
          downloadExportCsvBtn.disabled = rows.length === 0;
          downloadExportCsvBtn.classList.toggle('opacity-50', rows.length === 0);
          downloadExportCsvBtn.classList.toggle('cursor-not-allowed', rows.length === 0);
        }

        if (sameTwoLeaders) {
          exportPreviewList.innerHTML = '<p class="p-3 text-rose-700 font-medium">Pick two different leaders for the 2-leader export.</p>';
          return;
        }

        if (!rows.length) {
          exportPreviewList.innerHTML = '<p class="p-3 text-slate-500 italic">No records match the selected export option.</p>';
          return;
        }

        const previewLimit = 40;
        const shown = rows.slice(0, previewLimit);
        const remaining = rows.length - shown.length;

        exportPreviewList.innerHTML =
          shown.map((p, i) => {
            const isLeader = (p.designation || '').toLowerCase() === 'leader';
            const leaderLabel = getLeaderKey(p, folderRows);
            return `
              <div class="flex items-center justify-between gap-2 px-3 py-2 bg-white">
                <div class="min-w-0">
                  <p class="font-medium text-slate-900 truncate tabular-nums">${i + 1}. ${escapeHtml(p.full_name)}</p>
                  <p class="text-[11px] text-slate-500 truncate">Leader: ${escapeHtml(leaderLabel)} · Purok: ${escapeHtml(p.purok || '—')}</p>
                </div>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                  isLeader ? 'bg-emerald-100 text-[#0f3d26]' : 'bg-slate-100 text-slate-700'
                }">${escapeHtml(p.designation || 'Member')}</span>
              </div>
            `;
          }).join('') +
          (remaining > 0
            ? `<div class="px-3 py-2 bg-[#f7faf8] text-[11px] font-medium text-slate-600 tabular-nums">+ ${remaining} more record(s) included in CSV</div>`
            : '');
      }

      function syncExportLeaderOptions() {
        const barangayId = Number(exportBarangaySelect?.value || state.activePlaceId || 0);
        const groups = getBarangayLeaderGroups(barangayId);
        const scope = exportForm?.querySelector('input[name="exportScope"]:checked')?.value || 'all';

        exportLeader1Wrap?.classList.toggle('hidden', scope === 'all');
        exportLeader2Wrap?.classList.toggle('hidden', scope !== 'two');

        const optionsHtml = groups
          .map((g) => `<option value="${escapeHtml(normLeaderName(g.key))}">${escapeHtml(g.key)} (${g.rows.length})</option>`)
          .join('');

        if (exportLeader1Select) {
          const prev1 = exportLeader1Select.value;
          exportLeader1Select.innerHTML = optionsHtml || '<option value="">No leaders in barangay</option>';
          if (prev1 && groups.some((g) => normLeaderName(g.key) === prev1)) {
            exportLeader1Select.value = prev1;
          }
        }

        if (exportLeader2Select) {
          const prev2 = exportLeader2Select.value;
          exportLeader2Select.innerHTML = optionsHtml || '<option value="">No leaders in barangay</option>';
          if (prev2 && groups.some((g) => normLeaderName(g.key) === prev2)) {
            exportLeader2Select.value = prev2;
          } else if (groups.length > 1) {
            exportLeader2Select.selectedIndex = 1;
          }
        }

        updateExportPreviewCount(groups, scope);
      }

      function openExportModal() {
        if (!exportModal || !exportBarangaySelect) return;
        const targetId = Number(state.activePlaceId || (state.places[0]?.id ?? 0));
        exportBarangaySelect.innerHTML = state.places
          .map((p) => `<option value="${Number(p.id)}">${escapeHtml(p.name)}</option>`)
          .join('');
        exportBarangaySelect.value = String(targetId);
        const allRadio = exportForm?.querySelector('input[name="exportScope"][value="all"]');
        if (allRadio) allRadio.checked = true;
        syncExportLeaderOptions();
        exportModal.classList.remove('hidden');
      }

      document.getElementById('openExportModalBtn')?.addEventListener('click', openExportModal);
      document.getElementById('closeExportModalBtn')?.addEventListener('click', () => exportModal?.classList.add('hidden'));
      document.getElementById('cancelExportModalBtn')?.addEventListener('click', () => exportModal?.classList.add('hidden'));
      exportModal?.addEventListener('click', (e) => {
        if (e.target === exportModal) exportModal.classList.add('hidden');
      });

      document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        closeFolderPreview();
        closeEditProfileModal();
        closeUnassignedModal();
        bulkModal?.classList.add('hidden');
        exportModal?.classList.add('hidden');
        searchDropdown?.classList.add('hidden');
      });

      exportBarangaySelect?.addEventListener('change', syncExportLeaderOptions);
      exportLeader1Select?.addEventListener('change', () => {
        const barangayId = Number(exportBarangaySelect?.value || 0);
        const scope = exportForm?.querySelector('input[name="exportScope"]:checked')?.value || 'all';
        updateExportPreviewCount(getBarangayLeaderGroups(barangayId), scope);
      });
      exportLeader2Select?.addEventListener('change', () => {
        const barangayId = Number(exportBarangaySelect?.value || 0);
        const scope = exportForm?.querySelector('input[name="exportScope"]:checked')?.value || 'all';
        updateExportPreviewCount(getBarangayLeaderGroups(barangayId), scope);
      });
      exportForm?.querySelectorAll('input[name="exportScope"]').forEach((radio) => {
        radio.addEventListener('change', syncExportLeaderOptions);
      });

      exportForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const barangayId = Number(exportBarangaySelect?.value || 0);
        const brgyName = placeMapById.get(barangayId) || 'barangay';
        const scope = exportForm.querySelector('input[name="exportScope"]:checked')?.value || 'all';
        const groups = getBarangayLeaderGroups(barangayId);

        if (scope === 'two' && exportLeader1Select?.value && exportLeader1Select.value === exportLeader2Select?.value) {
          showToast('Pick two different leaders for the 2-leader export.', true);
          return;
        }

        const folderRows = state.profiles.filter((r) => Number(r.barangay_id) === barangayId);
        const rows = getExportRows(groups, scope);
        if (!rows.length) {
          showToast('No records match the selected export option.', true);
          return;
        }

        const headers = ['Barangay', 'Leader', 'Full Name', 'Designation', 'Sex', 'Birth Date', 'Purok'];
        const lines = [headers.join(',')];
        rows.forEach((p) => {
          const row = [
            brgyName,
            getLeaderKey(p, folderRows),
            p.full_name,
            p.designation,
            p.sex,
            p.birth_date,
            p.purok,
          ].map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`);
          lines.push(row.join(','));
        });

        const suffix = scope === 'one'
          ? '1-leader'
          : (scope === 'two' ? '2-leaders' : 'all-leaders');
        const slug = brgyName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'barangay';

        const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `brgysync-${slug}-${suffix}.csv`;
        a.click();
        URL.revokeObjectURL(url);

        exportModal.classList.add('hidden');
        showToast(`Exported ${rows.length} record(s) from ${brgyName}.`);
      });

      openFullFolderBtn?.addEventListener('click', () => {
        if (previewPlaceId === null) return;
        const targetId = Number(previewPlaceId);
        state.activePlaceId = targetId;
        state.leaderFilter = 'all';
        state.folderClosed = false;
        state.closedFolderIds.delete(targetId);
        persistActiveFolder();
        state.expandAll = false;
        const toggleBtn = document.getElementById('toggleAllFoldersBtn');
        if (toggleBtn) toggleBtn.textContent = 'Expand All';
        closeFolderPreview();
        renderAll();

        const fullSection = document.getElementById('folderDetailsContainer');
        if (fullSection) {
          fullSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });

      function renderProfileRows(rows, isMobile, folderRows = []) {
        if (!rows.length) {
          return isMobile
            ? '<p class="p-4 text-center text-xs text-slate-500">No resident records under this leader.</p>'
            : '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No resident records under this leader.</td></tr>';
        }

        return rows
          .map((p, idx) => {
            const isHighlighted = Number(p.id) === Number(state.highlightedProfileId);
            const isLeader = (p.designation || '').toLowerCase() === 'leader';
            const badgeCls = isLeader
              ? 'bg-emerald-100 text-[#0f3d26] border border-emerald-300/70'
              : 'bg-slate-100 text-slate-700 border border-slate-200/80';
            const leaderLabel = getLeaderKey(p, folderRows);

            if (isMobile) {
              return `
                <div data-profile-row-id="${p.id}" class="p-3.5 space-y-2 ${isHighlighted ? 'bg-emerald-50 ring-1 ring-inset ring-emerald-500/40' : 'bg-white'}">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-sm text-slate-900 break-words tabular-nums">${idx + 1}. ${escapeHtml(p.full_name)}</p>
                      <p class="text-xs text-slate-500 tabular-nums">${escapeHtml(p.sex || '—')} · ${escapeHtml(p.birth_date || '—')}</p>
                      <p class="text-[11px] text-[#0f3d26] font-medium">Leader: ${escapeHtml(leaderLabel)}</p>
                    </div>
                    <span class="shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${badgeCls}">${escapeHtml(p.designation || 'Member')}</span>
                  </div>
                  <div class="flex items-center justify-between text-xs text-slate-600 pt-1">
                    <span>Purok: <strong class="text-slate-800">${escapeHtml(p.purok || '—')}</strong></span>
                    <div class="no-print inline-flex items-center gap-3">
                      <button type="button" data-edit-id="${escapeHtml(p.id)}" class="font-semibold text-[#0f5132] hover:text-[#0b3d26] cursor-pointer">Edit</button>
                      <button type="button" data-delete-id="${escapeHtml(p.id)}" class="font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Delete</button>
                    </div>
                  </div>
                </div>
              `;
            }

            return `
              <tr data-profile-row-id="${p.id}" class="${isHighlighted ? 'bg-emerald-50 ring-1 ring-inset ring-emerald-500/40' : 'hover:bg-[#f7faf8]'}">
                <td class="px-4 py-3 text-xs font-semibold text-slate-500 tabular-nums w-12">${idx + 1}</td>
                <td class="px-4 py-3">
                  <p class="font-medium text-slate-900">${escapeHtml(p.full_name)}</p>
                  <p class="text-[11px] text-slate-500">Leader: ${escapeHtml(leaderLabel)}</p>
                </td>
                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeCls}">${escapeHtml(p.designation || 'Member')}</span></td>
                <td class="px-4 py-3 text-slate-600 tabular-nums">${escapeHtml(p.sex || '—')} · ${escapeHtml(p.birth_date || '—')}</td>
                <td class="px-4 py-3 text-slate-700">${escapeHtml(p.purok || '—')}</td>
                <td class="no-print px-4 py-3 text-right">
                  <div class="inline-flex items-center gap-3">
                    <button type="button" data-edit-id="${escapeHtml(p.id)}" class="text-xs font-semibold text-[#0f5132] hover:text-[#0b3d26] cursor-pointer">Edit</button>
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
        const leaderNames = getFolderLeadersOrdered(allInPlace);
        const grouped = new Map();

        leaderNames.forEach((name) => grouped.set(name, []));

        allInPlace.forEach((p) => {
          const leaderName = getLeaderKey(p, allInPlace);
          if (!grouped.has(leaderName)) grouped.set(leaderName, []);
          grouped.get(leaderName).push(p);
        });

        const groupKeys = Array.from(grouped.keys());
        const unassignedRows = grouped.get('Unassigned Leader') || [];
        const hasUnassignedRows = unassignedRows.length > 0;
        const hasNamedLeaders = leaderNames.length > 0;
        const filterGroupKeys = hasNamedLeaders
          ? groupKeys.filter((k) => normLeaderName(k) !== 'unassigned leader')
          : groupKeys;

        const activeFilter = state.leaderFilter && (
          state.leaderFilter === 'all' ||
          filterGroupKeys.includes(state.leaderFilter) ||
          (state.leaderFilter === 'Unassigned Leader' && hasUnassignedRows)
        )
          ? state.leaderFilter
          : 'all';

        const visibleLeaders = activeFilter === 'all'
          ? [...filterGroupKeys, ...(hasUnassignedRows ? ['Unassigned Leader'] : [])]
          : [activeFilter];
        const folderLeaderSummary = getFolderLeaderSummary(allInPlace, 'Unassigned Leader');

        const filterButtonsHtml = filterGroupKeys.length > 1
          ? `
            <div class="no-print flex flex-wrap items-center gap-1.5 px-3.5 sm:px-4 py-2.5 bg-[#f7faf8] border-b border-emerald-900/10">
              <button type="button" data-leader-filter="all" class="px-2.5 py-1 rounded-md text-xs font-semibold tabular-nums cursor-pointer ${activeFilter === 'all' ? 'bg-[#0f5132] text-white' : 'bg-white border border-emerald-900/15 text-[#0f3d26]'}">All Leaders (${membersOnly.length})</button>
              ${filterGroupKeys.map((leaderName) => {
                const rows = grouped.get(leaderName) || [];
                const count = rows.length;
                const active = activeFilter === leaderName;
                return `<button type="button" data-leader-filter="${escapeHtml(leaderName)}" class="px-2.5 py-1 rounded-md text-xs font-semibold tabular-nums cursor-pointer ${active ? 'bg-[#0f5132] text-white' : 'bg-white border border-emerald-900/15 text-[#0f3d26]'}">Leader: ${escapeHtml(leaderName)} (${count})</button>`;
              }).join('')}
            </div>
          `
          : '';

        const leaderSectionsHtml = visibleLeaders.length
          ? visibleLeaders.map((leaderName) => {
              const rows = orderGroupRows(grouped.get(leaderName) || []);
              const isUnassignedGroup = normLeaderName(leaderName) === 'unassigned leader';
              const groupEditBtn = isUnassignedGroup
                ? `<button type="button" data-edit-unassigned="${place.id}" class="no-print text-xs font-semibold text-[#0f5132] underline hover:text-[#0b3d26] cursor-pointer">Edit</button>`
                : '';

              return `
                <div class="border-t border-emerald-900/10 first:border-t-0">
                  <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-[#f4f9f6]">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span class="rounded-md bg-[#0f5132] px-2.5 py-0.5 text-xs font-semibold text-white">Leader: ${escapeHtml(leaderName)}</span>
                      <span class="text-xs font-semibold text-slate-600 tabular-nums">${rows.length} record(s)</span>
                      ${groupEditBtn}
                    </div>
                  </div>
                  <div class="md:hidden divide-y divide-emerald-900/10">${renderProfileRows(rows, true, allInPlace)}</div>
                  <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                      <thead class="bg-white text-[11px] uppercase tracking-wider text-slate-500 border-b border-emerald-900/10">
                        <tr>
                          <th class="px-4 py-2.5 w-12">#</th>
                          <th class="px-4 py-2.5">Full Name</th>
                          <th class="px-4 py-2.5">Designation</th>
                          <th class="px-4 py-2.5">Sex / Birth Date</th>
                          <th class="px-4 py-2.5">Purok</th>
                          <th class="no-print px-4 py-2.5 text-right">Actions</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-emerald-900/5">${renderProfileRows(rows, false, allInPlace)}</tbody>
                    </table>
                  </div>
                </div>
              `;
            }).join('')
          : '<p class="p-4 text-center text-xs text-slate-500">No resident records in this folder yet.</p>';

        return `
          <div class="rounded-xl border border-emerald-900/15 overflow-hidden bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 sm:px-4 py-3.5 bg-[#dcebe2]/75 border-b border-emerald-900/10">
              <div class="flex items-center gap-2.5 flex-wrap">
                <span class="h-3 w-3 rounded-xs bg-[#0f5132]"></span>
                <h3 class="font-bold text-sm sm:text-base text-[#0f3d26]">${escapeHtml(place.name)} Folder</h3>
                <span class="text-xs text-slate-600 tabular-nums">(${membersOnly.length} members · ${leaderNames.length} leader group(s))</span>
              </div>
              <div class="flex items-center gap-3 flex-wrap">
                <span class="text-xs font-medium text-[#0f3d26]">Leaders: ${escapeHtml(folderLeaderSummary)}</span>
                <a href="entry.php?barangay_id=${place.id}" class="no-print text-xs font-semibold text-[#0f5132] underline hover:text-[#0b3d26]">+ Add Resident</a>
                <button type="button" data-close-folder-id="${place.id}" class="no-print rounded-md border border-emerald-900/20 bg-white/90 px-2.5 py-1 text-xs font-semibold text-[#0f3d26] hover:bg-white cursor-pointer">Close</button>
              </div>
            </div>
            ${filterButtonsHtml}
            <div>${leaderSectionsHtml}</div>
          </div>
        `;
      }

      function renderAll() {
        const activePlace = state.places.find((p) => Number(p.id) === Number(state.activePlaceId)) || state.places[0] || null;

        const grid = document.getElementById('foldersGrid');
        grid.innerHTML = state.places
          .map((place) => {
            const placeProfiles = state.profiles.filter((p) => Number(p.barangay_id) === Number(place.id));
            const leaders = getFolderLeadersOrdered(placeProfiles);
            const cardLeader = getFolderLeaderSummary(placeProfiles, 'Unassigned Leader');
            const membersOnly = placeProfiles.filter((p) => (p.designation || '').toLowerCase() !== 'leader');
            const memberCount = membersOnly.length;
            const isActive = activePlace && Number(place.id) === Number(activePlace.id);
            const badge = getFolderBadge(memberCount, leaders.length);

            return `
              <button
                type="button"
                data-folder-id="${place.id}"
                class="folder-card text-left rounded-2xl border p-4 cursor-pointer ${
                  isActive && !state.expandAll
                    ? 'folder-card-active bg-gradient-to-br from-[#e7f4ec] to-[#f4faf6] border-[#0f5132]/45 shadow-sm'
                    : 'bg-white border-emerald-900/12 hover:bg-[#f7fbf8] hover:border-emerald-900/25'
                }"
              >
                <div class="flex items-start justify-between gap-2.5">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 ${
                      isActive && !state.expandAll
                        ? 'bg-[#0f5132] text-white'
                        : 'bg-[#e8f3ec] text-[#0f5132]'
                    }">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"></path>
                      </svg>
                    </span>
                    <span class="font-bold text-sm sm:text-[15px] text-[#0f3d26] truncate">${escapeHtml(place.name)}</span>
                  </div>
                  <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums shrink-0 ${badge.cls}">
                    ${memberCount} mem · ${leaders.length}L
                  </span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-emerald-900/8 flex items-center justify-between gap-2">
                  <p class="text-xs text-slate-500 truncate">
                    Leader: <span class="font-semibold text-slate-700">${escapeHtml(cardLeader)}</span>
                  </p>
                  <span class="text-[11px] font-semibold text-[#0f5132] shrink-0">View →</span>
                </div>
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
          const visiblePlaces = state.places.filter((p) => !state.closedFolderIds.has(Number(p.id)));
          details.innerHTML = visiblePlaces.length
            ? visiblePlaces.map((p) => renderFolderTableHtml(p)).join('')
            : '<p class="text-xs text-slate-500">All folders closed. Click any folder card to view or click <strong>Expand All</strong>.</p>';
        } else if (state.folderClosed) {
          details.innerHTML = '';
        } else {
          details.innerHTML = activePlace ? renderFolderTableHtml(activePlace) : '';
        }

        details.querySelectorAll('[data-close-folder-id]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const folderId = Number(btn.getAttribute('data-close-folder-id'));
            state.highlightedProfileId = null;
            if (state.expandAll) {
              state.closedFolderIds.add(folderId);
            } else {
              state.folderClosed = true;
            }
            renderAll();
          });
        });

        details.querySelectorAll('[data-edit-id]').forEach((btn) => {
          btn.addEventListener('click', () => openEditProfileModal(Number(btn.getAttribute('data-edit-id'))));
        });

        details.querySelectorAll('[data-edit-unassigned]').forEach((btn) => {
          btn.addEventListener('click', () => openUnassignedAssignModal(Number(btn.getAttribute('data-edit-unassigned'))));
        });

        details.querySelectorAll('[data-delete-id]').forEach((btn) => {
          btn.addEventListener('click', () => deleteProfile(Number(btn.getAttribute('data-delete-id'))));
        });

        details.querySelectorAll('[data-leader-filter]').forEach((btn) => {
          btn.addEventListener('click', () => {
            state.leaderFilter = btn.getAttribute('data-leader-filter') || 'all';
            renderAll();
          });
        });
      }

      async function deleteProfile(id) {
        if (!confirm('Remove this resident record from the folder?')) return;
        try {
          await apiPost('api/delete_profile.php', { id }, CSRF_TOKEN);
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

      searchInput?.addEventListener('focus', renderSearchDropdown);
      searchInput?.addEventListener('input', debounce(() => {
        state.leaderFilter = 'all';
        renderSearchDropdown();
      }, 160));
      searchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          searchDropdown?.classList.add('hidden');
          closeEditProfileModal();
          closeUnassignedModal();
        }
      });

      window.addEventListener('resize', () => {
        if (searchDropdown && !searchDropdown.classList.contains('hidden')) {
          positionMobileDropdown();
        }
      });

      document.addEventListener('click', (e) => {
        if (searchBoxWrap && searchDropdown && !searchBoxWrap.contains(e.target) && !searchDropdown.contains(e.target)) {
          searchDropdown.classList.add('hidden');
        }
      });

      document.getElementById('toggleAllFoldersBtn')?.addEventListener('click', (e) => {
        state.expandAll = !state.expandAll;
        if (state.expandAll) {
          state.folderClosed = false;
          state.closedFolderIds.clear();
        }
        e.currentTarget.textContent = state.expandAll ? 'Single Folder' : 'Expand All';
        renderAll();
      });

      renderAll();
    }
  </script>
</body>
</html>