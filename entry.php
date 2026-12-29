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
$selectedBarangayId = isset($_GET['barangay_id']) ? (int)$_GET['barangay_id'] : 0;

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

if ($selectedBarangayId <= 0 && !empty($barangays)) {
  $selectedBarangayId = $barangays[0]['id'];
}

$cols = [];
$colRes = $conn->query('SHOW COLUMNS FROM brgysync_profiles');
if ($colRes) {
  while ($c = $colRes->fetch_assoc()) {
    $cols[] = $c['Field'];
  }
}
$hasDesignation = in_array('designation', $cols, true);
$hasRole = in_array('role', $cols, true);
$desigSelect = $hasDesignation ? 'designation' : "'Member' AS designation";
$roleSelect = $hasRole ? 'role' : "'' AS role";

$leadersByBarangay = [];
$resLeaders = $conn->query(
  "SELECT id, barangay_id, full_name, {$desigSelect}, {$roleSelect}
   FROM brgysync_profiles
   ORDER BY id ASC"
);
if ($resLeaders) {
  while ($row = $resLeaders->fetch_assoc()) {
    $isLeader = strtolower(trim((string)($row['designation'] ?? ''))) === 'leader'
      || strtolower(trim((string)($row['role'] ?? ''))) === 'leader';
    if (!$isLeader) {
      continue;
    }
    $bId = (int)$row['barangay_id'];
    $candidate = trim((string)($row['full_name'] ?? ''));
    if ($candidate === '') {
      continue;
    }
    if (!isset($leadersByBarangay[$bId])) {
      $leadersByBarangay[$bId] = [];
    }
    $exists = false;
    foreach ($leadersByBarangay[$bId] as $existing) {
      if (strcasecmp($existing, $candidate) === 0) {
        $exists = true;
        break;
      }
    }
    if (!$exists) {
      $leadersByBarangay[$bId][] = $candidate;
    }
  }
}

$existingNames = [];
$resNames = $conn->query('SELECT full_name FROM brgysync_profiles ORDER BY full_name ASC');
if ($resNames) {
  while ($row = $resNames->fetch_assoc()) {
    $existingNames[] = (string)$row['full_name'];
  }
}

$navIdle = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-white/90 hover:bg-white border border-emerald-900/15 text-[#0f3d26] shadow-2xs';
$navActive = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-[#0f5132] text-white shadow-xs ring-1 ring-[#0f5132]/20';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BrgySync Registry — Register & Entry</title>
  <link rel="icon" type="image/png" href="logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root {
      --bg-canvas: #f1f5f3;
      --surface: #ffffff;
      --surface-subtle: #f7faf8;
      --border-hairline: #d7e4dc;
      --ink-primary: #0f2419;
      --ink-muted: #52665b;
      --accent: #0f5132;
      --accent-hover: #0b3d26;
    }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: radial-gradient(circle at top right, #e3efe8 0%, var(--bg-canvas) 52%);
      color: var(--ink-primary);
    }
    h1, h2, h3, .font-display {
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
    }
    .tabular-nums { font-variant-numeric: tabular-nums; }
    .civic-card {
      background: var(--surface);
      border: 1px solid var(--border-hairline);
      box-shadow: 0 1px 2px rgba(15, 36, 25, 0.04), 0 14px 30px -24px rgba(15, 36, 25, 0.25);
    }
    .civic-input {
      background: var(--surface-subtle);
      border: 1px solid var(--border-hairline);
      color: var(--ink-primary);
      transition: background-color 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
    }
    .civic-input:focus {
      background: #ffffff;
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(15, 81, 50, 0.12);
    }
    .section-band {
      background: #f8fbf9;
      border: 1px solid #e3ece6;
    }
  </style>
</head>
<body class="relative overflow-x-hidden min-h-screen antialiased">
  <header class="relative overflow-hidden border-b border-emerald-900/10 bg-[#dcebe2]">
    <img
      src="Hugpong%20Surigao%20Green%20Banner.png"
      alt=""
      aria-hidden="true"
      class="pointer-events-none select-none z-0 absolute inset-0 h-full w-full object-cover object-center opacity-55 brightness-105 contrast-105 scale-105"
      onerror="this.remove();"
    />
    <div
      aria-hidden="true"
      class="pointer-events-none z-0 absolute inset-0 bg-gradient-to-r from-[#d7e8de]/90 via-[#d7e8de]/55 to-[#d7e8de]/90"
    ></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <div class="relative h-11 w-11 rounded-full bg-white border border-emerald-900/15 shadow-xs overflow-hidden flex items-center justify-center shrink-0">
          <img
            src="logo.png"
            alt="BrgySync Logo"
            class="h-full w-full object-contain p-0.5"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
          />
          <span class="hidden font-bold tracking-tight text-[#0f3d26] text-sm">BS</span>
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="font-bold text-base sm:text-lg tracking-tight text-[#0f3d26]">Registry & Resident Entry</h1>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-white/90 border border-emerald-900/15 text-[#0f5132]">
              Civic Intake
            </span>
          </div>
          <p class="text-xs text-slate-700">Create barangay folders and assign residents under barangay leaders</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="px-3 py-1.5 rounded-lg bg-white/90 border border-emerald-900/15 text-xs font-medium text-[#0f3d26]">
          <?= htmlspecialchars($adminName) ?>
        </span>
        <a
          href="logout.php"
          class="px-3.5 py-2 rounded-lg bg-white/90 hover:bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 transition"
        >
          Sign Out
        </a>
      </div>
    </div>

    <nav class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 pb-3 flex items-center gap-1.5 overflow-x-auto">
      <a href="index.php?page=home" class="<?= $navIdle ?>">Home</a>
      <a href="index.php?page=barangays" class="<?= $navIdle ?>">Barangays</a>
      <a href="entry.php" class="<?= $navActive ?>">Register</a>
      <a href="index.php?page=about" class="<?= $navIdle ?>">About</a>
    </nav>
  </header>

  <main class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
    <div
      id="toastBanner"
      role="alert"
      aria-live="assertive"
      class="hidden fixed inset-0 z-50 pointer-events-none flex items-center justify-center p-4"
    >
      <div
        id="toastCard"
        class="pointer-events-auto w-full max-w-xl rounded-2xl border px-5 py-4 shadow-2xl backdrop-blur-md transition-all duration-200 flex items-start justify-between gap-4"
      >
        <div class="min-w-0 flex-1 space-y-1">
          <p id="toastHeading" class="text-[11px] font-bold uppercase tracking-widest opacity-80">Notification</p>
          <p id="toastMessage" class="text-sm sm:text-[15px] font-semibold leading-snug break-words"></p>
        </div>
        <button
          type="button"
          id="toastCloseBtn"
          aria-label="Close notification"
          class="shrink-0 rounded-lg px-2.5 py-1 text-base font-bold opacity-70 hover:opacity-100 hover:bg-black/5 cursor-pointer"
        >
          ×
        </button>
      </div>
    </div>

    <section class="civic-card rounded-2xl p-5 sm:p-6 space-y-5">
      <div class="flex flex-wrap items-start justify-between gap-2 border-b border-emerald-900/10 pb-3.5">
        <div>
          <h2 class="text-base font-bold tracking-tight text-[#0f3d26]">Register Barangay / Place</h2>
          <p class="text-xs text-slate-500 mt-0.5">Add a single locality folder or paste a numbered list to auto-import immediately.</p>
        </div>
        <span class="text-[11px] font-semibold text-slate-500 tabular-nums"><?= count($barangays) ?> folders</span>
      </div>

      <form id="addPlaceForm" class="flex flex-col sm:flex-row gap-2.5 max-w-xl">
        <input
          type="text"
          id="newPlaceName"
          required
          placeholder="e.g. San Vicente, Poblacion"
          class="civic-input flex-1 min-w-0 rounded-lg px-3.5 py-2.5 text-sm"
        />
        <button
          type="submit"
          class="shrink-0 rounded-lg bg-[#0f5132] hover:bg-[#0b3d26] text-white text-sm font-semibold px-4 py-2.5 transition cursor-pointer shadow-xs"
        >
          + Add Folder
        </button>
      </form>

      <form id="bulkPlaceForm" class="section-band rounded-xl p-4 space-y-2.5 max-w-2xl">
        <div class="flex items-center justify-between gap-2">
          <label for="bulkPlaceInput" class="block text-xs font-semibold text-[#0f3d26]">
            Bulk Paste Barangays (auto-imports on paste)
          </label>
          <span id="bulkImportStatus" class="text-[11px] font-semibold text-[#0f5132] tabular-nums"></span>
        </div>
        <textarea
          id="bulkPlaceInput"
          rows="4"
          placeholder="Paste 1. Amaga, 2. Bahi... to import automatically"
          class="civic-input w-full rounded-lg px-3.5 py-2.5 text-sm"
        ></textarea>
        <button
          type="submit"
          class="rounded-lg bg-[#0f5132] hover:bg-[#0b3d26] text-white text-xs font-semibold px-4 py-2 transition cursor-pointer"
        >
          Import All Barangays
        </button>
      </form>
    </section>

    <section class="civic-card rounded-2xl p-5 sm:p-6 space-y-5">
      <div class="flex flex-wrap items-start justify-between gap-2 border-b border-emerald-900/10 pb-3.5">
        <div>
          <h2 class="text-base font-bold tracking-tight text-[#0f3d26]">Resident Profiling Entry</h2>
          <p class="text-xs text-slate-500 mt-0.5">Select a barangay leader for members, or register a new leader. Duplicate names are checked globally.</p>
        </div>
        <span class="text-[11px] font-semibold text-slate-500 tabular-nums"><?= count($existingNames) ?> indexed</span>
      </div>

      <form id="profileForm" class="space-y-4">
        <div class="section-band rounded-xl p-4 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div>
            <label for="barangaySelect" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Barangay / Folder</label>
            <select
              id="barangaySelect"
              name="barangay_id"
              required
              class="civic-input w-full rounded-lg px-3 py-2 text-sm"
            ></select>
          </div>

          <div>
            <label for="designationSelect" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Designation</label>
            <select
              id="designationSelect"
              name="designation"
              class="civic-input w-full rounded-lg px-3 py-2 text-sm"
            >
              <option value="Member">Member</option>
              <option value="Leader">Leader</option>
            </select>
          </div>

          <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="leaderSelect" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">Assigned Leader</label>
              <button
                type="button"
                id="toggleCustomLeaderBtn"
                class="text-[11px] font-semibold text-[#0f5132] hover:underline cursor-pointer"
              >
                + Custom Leader
              </button>
            </div>
            <select
              id="leaderSelect"
              class="civic-input w-full rounded-lg px-3 py-2 text-sm"
            ></select>
            <input
              type="text"
              id="listedByLeaderInput"
              name="listed_by_leader"
              placeholder="Type leader name for this barangay"
              class="hidden mt-1.5 civic-input w-full rounded-lg px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div class="sm:col-span-2 lg:col-span-2">
            <label for="fullNameInput" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Full Name</label>
            <input
              type="text"
              id="fullNameInput"
              name="full_name"
              required
              autocomplete="off"
              placeholder="Last Name, First Name Middle Name"
              class="civic-input w-full rounded-lg px-3.5 py-2 text-sm"
            />
            <div id="nameHistoryBox" class="hidden mt-2 rounded-xl border border-amber-300 bg-amber-50/90 px-3.5 py-2.5 text-sm font-medium text-amber-950"></div>
          </div>

          <div>
            <label for="sexSelect" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Sex</label>
            <select
              id="sexSelect"
              name="sex"
              class="civic-input w-full rounded-lg px-3 py-2 text-sm"
            >
              <option value="">Select</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
          </div>

          <div>
            <label for="birthDateInput" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Birth Date</label>
            <input
              type="date"
              id="birthDateInput"
              name="birth_date"
              class="civic-input w-full rounded-lg px-3 py-2 text-sm tabular-nums"
            />
          </div>

          <div>
            <label for="purokInput" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Purok</label>
            <input
              type="text"
              id="purokInput"
              name="purok"
              placeholder="Purok 3"
              class="civic-input w-full rounded-lg px-3 py-2 text-sm"
            />
          </div>

          <div class="flex items-end gap-2">
            <button
              type="button"
              id="clearFormBtn"
              class="rounded-lg border border-emerald-900/15 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold px-4 py-2 transition cursor-pointer"
            >
              Clear
            </button>
            <button
              type="submit"
              class="flex-1 sm:flex-initial rounded-lg bg-[#0f5132] hover:bg-[#0b3d26] text-white text-sm font-semibold px-5 py-2 transition cursor-pointer shadow-xs"
            >
              Save Profile
            </button>
          </div>
        </div>

        <div id="nearDuplicateWrap" class="hidden">
          <label class="inline-flex items-center gap-2 text-xs font-medium text-amber-950 bg-amber-50 border border-amber-300 rounded-lg px-3.5 py-2.5 cursor-pointer">
            <input type="checkbox" id="allowNearDuplicateCheckbox" class="rounded border-amber-400 text-[#0f5132] focus:ring-[#0f5132]" />
            <span>Confirm this is a different person with the same first and last name (allows saving near-duplicate).</span>
          </label>
        </div>
      </form>
    </section>

    <section class="civic-card rounded-2xl p-5 sm:p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-900/10 pb-3.5">
        <div>
          <h2 class="text-base font-bold tracking-tight text-[#0f3d26]">Bulk Paste or Upload Resident Rows</h2>
          <p class="text-xs text-slate-500 mt-0.5">Upload a .xlsx, .csv, or .tsv file or paste rows under the selected barangay leader.</p>
        </div>
        <span id="bulkRowsStatus" class="text-xs font-semibold text-[#0f5132] tabular-nums"></span>
      </div>

      <form id="bulkProfilesForm" class="space-y-3.5" enctype="multipart/form-data">
        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label for="bulkLeaderSelect" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Barangay Leader Choices</label>
            <select
              id="bulkLeaderSelect"
              class="civic-input w-full rounded-lg px-3 py-2 text-xs"
            ></select>
          </div>
          <div>
            <label for="bulkBatchLeader" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Or Type Leader Name</label>
            <input
              type="text"
              id="bulkBatchLeader"
              placeholder="Leader name for duplicate attribution"
              class="civic-input w-full rounded-lg px-3 py-2 text-xs"
            />
          </div>
        </div>

        <div class="section-band flex flex-col sm:flex-row sm:items-center gap-3 rounded-xl p-3.5">
          <div class="flex-1">
            <label for="bulkProfilesFile" class="block text-xs font-semibold text-[#0f3d26] mb-1">
              Upload Spreadsheet (.xlsx, .csv, .tsv)
            </label>
            <input
              type="file"
              id="bulkProfilesFile"
              name="import_file"
              accept=".xlsx,.csv,.tsv,text/csv,text/tab-separated-values,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
              class="block w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border file:border-emerald-900/15 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#0f3d26] hover:file:bg-emerald-50 cursor-pointer"
            />
          </div>
          <button
            type="button"
            id="uploadFileBtn"
            class="shrink-0 rounded-lg border border-emerald-900/15 bg-white hover:bg-emerald-50 text-xs font-semibold text-[#0f3d26] px-4 py-2 transition cursor-pointer"
          >
            Upload File
          </button>
        </div>

        <textarea
          id="bulkProfilesInput"
          rows="6"
          placeholder="Full Name	Barangay	Gender
Dela Cruz, Marco Antonio	Amaga	Male"
          class="civic-input w-full rounded-lg px-3.5 py-2.5 text-xs font-mono"
        ></textarea>
        <div id="entryBulkDuplicatesBox" class="hidden max-h-52 overflow-y-auto rounded-lg border border-rose-200 bg-rose-50/80 divide-y divide-rose-100 text-xs"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
          <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input type="checkbox" id="bulkAllowNearDup" class="rounded border-emerald-300 text-[#0f5132]" />
            <span>Allow near-duplicates (same first & last name)</span>
          </label>
          <button
            type="submit"
            class="rounded-lg bg-[#0f5132] hover:bg-[#0b3d26] text-white text-sm font-semibold px-4 py-2 transition cursor-pointer shadow-xs"
          >
            Import Pasted Rows
          </button>
        </div>
      </form>
    </section>
  </main>

  <script>
    const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
    let places = <?= json_encode($barangays, JSON_UNESCAPED_SLASHES) ?>;
    let selectedPlaceId = <?= json_encode($selectedBarangayId) ?>;
    const leadersByBarangay = <?= json_encode($leadersByBarangay, JSON_UNESCAPED_SLASHES) ?>;
    const EXISTING_NAMES = <?= json_encode($existingNames, JSON_UNESCAPED_SLASHES) ?>;

    function escapeHtml(value) {
        return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

    function normalizeName(v) {
      return String(v || '').toLowerCase().replace(/[^a-z0-9]/g, '');
    }

    function normalizeLeaderKey(v) {
      return String(v ?? '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim()
        .replace(/\s+/g, ' ');
    }

    function tokenizeName(v) {
      return String(v || '')
        .toLowerCase()
        .replace(/[^a-z0-9\s]/g, ' ')
        .split(/\s+/)
        .filter(Boolean);
    }

    function nameSignature(v) {
      const tokens = tokenizeName(v);
      if (!tokens.length) return '';
      if (tokens.length === 1) return tokens[0];
      return `${tokens[0]}|${tokens[tokens.length - 1]}`;
    }

    function showToast(message, isError = false, durationMs = 5500) {
      const banner = document.getElementById('toastBanner');
      const card = document.getElementById('toastCard');
      const heading = document.getElementById('toastHeading');
      const msgEl = document.getElementById('toastMessage');
      if (!banner || !card || !msgEl) return;

      const text = String(message || '');
      const isDuplicate = isError && /duplicate/i.test(text);

      if (heading) {
        heading.textContent = isDuplicate ? 'Duplicate Blocked' : isError ? 'Notice' : 'Saved';
      }
      msgEl.textContent = text;

      card.className = `pointer-events-auto w-full max-w-xl rounded-2xl border px-5 py-4 shadow-2xl backdrop-blur-md transition-all duration-200 flex items-start justify-between gap-4 border-l-4 ${
        isDuplicate
          ? 'bg-rose-50/95 border-rose-200 border-l-rose-600 text-rose-950'
          : isError
            ? 'bg-amber-50/95 border-amber-200 border-l-amber-600 text-amber-950'
            : 'bg-emerald-50/95 border-emerald-200 border-l-[#0f5132] text-[#0f3d26]'
      }`;
      banner.classList.remove('hidden');

      clearTimeout(showToast._t);
      if (durationMs > 0) {
        showToast._t = setTimeout(() => {
          banner.classList.add('hidden');
        }, durationMs);
      }
    }

    document.getElementById('toastCloseBtn')?.addEventListener('click', () => {
      document.getElementById('toastBanner')?.classList.add('hidden');
    });

    const barangaySelect = document.getElementById('barangaySelect');
    const designationSelect = document.getElementById('designationSelect');
    const leaderSelect = document.getElementById('leaderSelect');
    const listedByLeaderInput = document.getElementById('listedByLeaderInput');
    const toggleCustomLeaderBtn = document.getElementById('toggleCustomLeaderBtn');
    const bulkLeaderSelect = document.getElementById('bulkLeaderSelect');
    const bulkBatchLeaderInput = document.getElementById('bulkBatchLeader');
    const fullNameInput = document.getElementById('fullNameInput');

    function resolveCanonicalLeader(barangayId, rawName) {
      const key = String(Number(barangayId));
      const clean = String(rawName || '').trim().replace(/\s+/g, ' ');
      if (!clean) return '';
      const list = Array.isArray(leadersByBarangay[key]) ? leadersByBarangay[key] : [];
      const norm = normalizeLeaderKey(clean);
      const exact = list.find((n) => normalizeLeaderKey(n) === norm);
      if (exact) return exact;
      const prefixMatches = list.filter((n) => normalizeLeaderKey(n).startsWith(`${norm} `));
      return prefixMatches.length === 1 ? prefixMatches[0] : clean;
    }

    function registerBarangayLeader(barangayId, leaderName) {
      const key = String(Number(barangayId));
      const clean = String(leaderName || '').trim().replace(/\s+/g, ' ');
      if (!clean) return;
      if (!Array.isArray(leadersByBarangay[key])) {
        leadersByBarangay[key] = [];
      }
      if (!leadersByBarangay[key].some((n) => normalizeLeaderKey(n) === normalizeLeaderKey(clean))) {
        leadersByBarangay[key].push(clean);
      }
    }

    function renderLeaderChoices(preferredLeader = '') {
      const bId = Number(selectedPlaceId || barangaySelect.value || 0);
      const key = String(bId);
      const list = Array.isArray(leadersByBarangay[key]) ? leadersByBarangay[key] : [];
      const currentValue = preferredLeader || listedByLeaderInput.value.trim() || leaderSelect.value;
      const canonical = resolveCanonicalLeader(bId, currentValue);
      const currentKey = normalizeLeaderKey(canonical);

      leaderSelect.innerHTML = [
        '<option value="">Select leader for this barangay</option>',
        ...list.map((name) => `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`),
      ].join('');

      const matched = list.find((n) => normalizeLeaderKey(n) === currentKey);
      leaderSelect.value = matched || '';
      if (matched) {
        listedByLeaderInput.value = matched;
      }

      bulkLeaderSelect.innerHTML = [
        '<option value="">Select leader for this barangay</option>',
        ...list.map((name) => `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`),
      ].join('');
      bulkLeaderSelect.value = matched || '';
    }

    function syncDesignationLeaderState() {
      const isLeader = designationSelect.value === 'Leader';
      if (isLeader) {
        listedByLeaderInput.classList.remove('hidden');
        if (!listedByLeaderInput.value.trim() && fullNameInput.value.trim()) {
          listedByLeaderInput.placeholder = `Leader: ${fullNameInput.value.trim()}`;
        }
      }
    }

    function renderSelect() {
      barangaySelect.innerHTML = places
        .map((p) => `<option value="${p.id}" ${Number(p.id) === Number(selectedPlaceId) ? 'selected' : ''}>${escapeHtml(p.name)}</option>`)
        .join('');
      renderLeaderChoices();
    }

    barangaySelect.addEventListener('change', () => {
      selectedPlaceId = Number(barangaySelect.value);
      listedByLeaderInput.value = '';
      leaderSelect.value = '';
      renderLeaderChoices();
    });

    designationSelect.addEventListener('change', syncDesignationLeaderState);

    toggleCustomLeaderBtn.addEventListener('click', () => {
      const nowHidden = listedByLeaderInput.classList.toggle('hidden');
      if (!nowHidden) {
        listedByLeaderInput.focus();
      }
    });

    leaderSelect.addEventListener('change', () => {
      listedByLeaderInput.value = leaderSelect.value || '';
    });

    bulkLeaderSelect.addEventListener('change', () => {
      bulkBatchLeaderInput.value = bulkLeaderSelect.value || '';
    });

    const nameHistoryBox = document.getElementById('nameHistoryBox');
    const nearDuplicateWrap = document.getElementById('nearDuplicateWrap');
    const allowNearDuplicateCheckbox = document.getElementById('allowNearDuplicateCheckbox');

    function updateNameHistory() {
      const raw = fullNameInput.value.trim();
      const q = raw.toLowerCase();
      if (q.length < 2) {
        nameHistoryBox.classList.add('hidden');
        nameHistoryBox.innerHTML = '';
        nearDuplicateWrap.classList.add('hidden');
        allowNearDuplicateCheckbox.checked = false;
        return;
      }

      const queryTokens = tokenizeName(q);
      const sig = nameSignature(q);
      const matches = EXISTING_NAMES.filter((n) => {
        const lower = n.toLowerCase();
        if (lower.includes(q)) return true;
        if (sig && nameSignature(n) === sig) return true;
        const nameTokens = tokenizeName(lower);
        return queryTokens.length > 0 && queryTokens.every((t) => nameTokens.some((nt) => nt.startsWith(t)));
      }).slice(0, 5);

      const exactMatch = EXISTING_NAMES.some((n) => normalizeName(n) === normalizeName(q));
      const nearMatch = !exactMatch && Boolean(sig) && EXISTING_NAMES.some((n) => nameSignature(n) === sig);

      if (nearMatch) {
        nearDuplicateWrap.classList.remove('hidden');
      } else {
        nearDuplicateWrap.classList.add('hidden');
        allowNearDuplicateCheckbox.checked = false;
      }

      if (!matches.length) {
        nameHistoryBox.className = 'mt-1.5 rounded-lg border border-emerald-900/15 bg-[#f7faf8] px-3 py-1.5 text-[11px] text-slate-600';
        nameHistoryBox.textContent = `No history match yet (${EXISTING_NAMES.length} saved names in registry).`;
        nameHistoryBox.classList.remove('hidden');
        return;
      }

      const heading = exactMatch
        ? 'Exact duplicate already exists:'
        : nearMatch
          ? 'Possible duplicate (same first & last name):'
          : 'Name history matches:';

      nameHistoryBox.className = 'mt-1.5 rounded-xl border border-amber-300 bg-amber-50/90 px-3.5 py-2.5 text-sm font-medium text-amber-950';
      nameHistoryBox.innerHTML = `
        <p class="font-semibold">${heading}</p>
        <ul class="mt-1 list-disc pl-4 space-y-0.5 text-xs">
          ${matches.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}
        </ul>
      `;
      nameHistoryBox.classList.remove('hidden');
    }

    fullNameInput.addEventListener('input', () => {
      updateNameHistory();
      syncDesignationLeaderState();
    });

    async function apiRequest(url, payload) {
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...payload, csrf_token: CSRF_TOKEN }),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.ok === false) {
        const err = new Error(data.alert || data.error || 'Request failed.');
        err.code = data.code || '';
        throw err;
      }
      return data;
    }

    document.getElementById('addPlaceForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = document.getElementById('newPlaceName');
      const name = input.value.trim();
      if (!name) return;
      try {
        const data = await apiRequest('api/add_barangay.php', { name });
        const created = data.barangay || { id: data.id, name };
        places.push(created);
        places.sort((a, b) => a.name.localeCompare(b.name));
        selectedPlaceId = Number(created.id);
        input.value = '';
        renderSelect();
        showToast(`Folder "${created.name}" registered.`);
      } catch (err) {
        showToast(err.message, true);
      }
    });

    const bulkPlaceForm = document.getElementById('bulkPlaceForm');
    const bulkPlaceInput = document.getElementById('bulkPlaceInput');
    const bulkImportStatus = document.getElementById('bulkImportStatus');
    let isBulkImporting = false;
    let bulkTimer = null;

    async function runBulkBarangayImport(rawList) {
      const cleaned = String(rawList || '').trim();
      if (!cleaned || isBulkImporting) return;

      isBulkImporting = true;
      bulkImportStatus.textContent = 'Importing...';

      try {
        const data = await apiRequest('api/bulk_add_barangays.php', { raw_list: cleaned });
        const added = Array.isArray(data.added) ? data.added : [];
        const skipped = Array.isArray(data.skipped) ? data.skipped : [];

        added.forEach((item) => {
          if (!places.some((p) => Number(p.id) === Number(item.id))) {
            places.push(item);
          }
        });
        places.sort((a, b) => a.name.localeCompare(b.name));
        if (added.length > 0) {
          selectedPlaceId = Number(added[0].id);
        }

        bulkPlaceInput.value = '';
        renderSelect();
        bulkImportStatus.textContent = `Added ${added.length}, skipped ${skipped.length}`;
        showToast(`Imported ${added.length} barangay(s)${skipped.length ? `, skipped ${skipped.length} existing` : ''}.`);
      } catch (err) {
        bulkImportStatus.textContent = 'Import failed';
        showToast(err.message, true);
      } finally {
        isBulkImporting = false;
      }
    }

    bulkPlaceInput.addEventListener('paste', (e) => {
      const pastedText = (e.clipboardData || window.clipboardData)?.getData('text') || '';
      clearTimeout(bulkTimer);
      bulkTimer = setTimeout(() => {
        runBulkBarangayImport(pastedText || bulkPlaceInput.value);
      }, 120);
    });

    bulkPlaceForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearTimeout(bulkTimer);
      await runBulkBarangayImport(bulkPlaceInput.value);
    });

    document.getElementById('profileForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const bId = Number(barangaySelect.value);
      const desigVal = designationSelect.value;
      const fullNameVal = fullNameInput.value.trim().replace(/\s+/g, ' ');
      const typedLeader = listedByLeaderInput.value.trim().replace(/\s+/g, ' ');
      const selectedLeader = leaderSelect.value.trim().replace(/\s+/g, ' ');
      const rawLeader = desigVal === 'Leader'
        ? fullNameVal
        : (typedLeader || selectedLeader);
      const chosenLeader = resolveCanonicalLeader(bId, rawLeader);

      if (desigVal !== 'Leader' && !chosenLeader) {
        showToast('Please select or type an assigned leader for this member.', true);
        return;
      }

      const payload = {
        barangay_id: bId,
        role: desigVal.toLowerCase(),
        designation: desigVal,
        listed_by_leader: chosenLeader,
        full_name: fullNameVal,
        sex: document.getElementById('sexSelect').value,
        birth_date: document.getElementById('birthDateInput').value,
        purok: document.getElementById('purokInput').value.trim(),
        allow_near_duplicate: allowNearDuplicateCheckbox.checked,
      };
      try {
        await apiRequest('api/add_profile.php', payload);
        if (!EXISTING_NAMES.some((n) => normalizeName(n) === normalizeName(payload.full_name))) {
          EXISTING_NAMES.push(payload.full_name);
          EXISTING_NAMES.sort((a, b) => a.localeCompare(b));
        }
        if (desigVal === 'Leader') {
          registerBarangayLeader(payload.barangay_id, payload.full_name);
        }

        selectedPlaceId = Number(payload.barangay_id);
        const keepLeader = desigVal === 'Leader' ? payload.full_name : payload.listed_by_leader;
        document.getElementById('profileForm').reset();
        listedByLeaderInput.value = keepLeader;
        listedByLeaderInput.classList.add('hidden');
        nameHistoryBox.classList.add('hidden');
        nameHistoryBox.innerHTML = '';
        nearDuplicateWrap.classList.add('hidden');
        allowNearDuplicateCheckbox.checked = false;
        renderSelect();
        renderLeaderChoices(keepLeader);
        showToast(`${desigVal} saved under ${keepLeader}. Click "Barangays" to view it.`);
      } catch (err) {
        if (err.code === 'NEAR_DUPLICATE') {
          nearDuplicateWrap.classList.remove('hidden');
        }
        showToast(err.message, true);
      }
    });

    document.getElementById('clearFormBtn').addEventListener('click', () => {
      document.getElementById('profileForm').reset();
      listedByLeaderInput.value = '';
      listedByLeaderInput.classList.add('hidden');
      nameHistoryBox.classList.add('hidden');
      nameHistoryBox.innerHTML = '';
      nearDuplicateWrap.classList.add('hidden');
      allowNearDuplicateCheckbox.checked = false;
      renderSelect();
    });

    const bulkProfilesForm = document.getElementById('bulkProfilesForm');
    const bulkProfilesInput = document.getElementById('bulkProfilesInput');
    const bulkProfilesFile = document.getElementById('bulkProfilesFile');
    const uploadFileBtn = document.getElementById('uploadFileBtn');
    const bulkRowsStatus = document.getElementById('bulkRowsStatus');
    const bulkAllowNearDup = document.getElementById('bulkAllowNearDup');
    const entryBulkDuplicatesBox = document.getElementById('entryBulkDuplicatesBox');
    let isImportingRows = false;
    let rowsPasteTimer = null;

    function getBulkLeaderValue() {
      const bId = Number(selectedPlaceId || barangaySelect.value || 0);
      const raw = (bulkBatchLeaderInput.value.trim() || bulkLeaderSelect.value.trim()).replace(/\s+/g, ' ');
      return resolveCanonicalLeader(bId, raw);
    }

    function applyImportResult(data) {
      const imported = Array.isArray(data.imported) ? data.imported : [];
      imported.forEach((row) => {
        if (!EXISTING_NAMES.some((n) => normalizeName(n) === normalizeName(row.full_name))) {
          EXISTING_NAMES.push(row.full_name);
        }
      });
      EXISTING_NAMES.sort((a, b) => a.localeCompare(b));

      const dups = Array.isArray(data.duplicates) ? data.duplicates : [];
      if (dups.length) {
        entryBulkDuplicatesBox.innerHTML = dups.map((d) => {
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
        entryBulkDuplicatesBox.classList.remove('hidden');
      } else {
        entryBulkDuplicatesBox.classList.add('hidden');
        entryBulkDuplicatesBox.innerHTML = '';
      }

      const errors = Array.isArray(data.errors) ? data.errors : [];
      bulkRowsStatus.textContent = `Imported ${data.imported_count ?? 0}, skipped ${data.skipped_count ?? 0}${errors.length ? `, errors ${errors.length}` : ''}`;
      showToast(
        `Imported ${data.imported_count ?? 0} resident(s), skipped ${data.skipped_count ?? 0}${errors.length ? `, ${errors.length} duplicate/error notice(s)` : ''}.`,
        errors.length > 0 && (data.imported_count ?? 0) === 0
      );
    }

    async function runBulkProfilesImport(rawRows) {
      const text = String(rawRows || '').trim();
      if (!text || isImportingRows) return;

      isImportingRows = true;
      bulkRowsStatus.textContent = 'Importing rows...';

      try {
        const leaderName = getBulkLeaderValue();
        const data = await apiRequest('api/bulk_import_profiles.php', {
          raw_rows: text,
          batch_leader: leaderName,
          allow_near_duplicate: bulkAllowNearDup.checked,
        });
        bulkProfilesInput.value = '';
        applyImportResult(data);
      } catch (err) {
        bulkRowsStatus.textContent = 'Import failed';
        showToast(err.message, true);
      } finally {
        isImportingRows = false;
      }
    }

    async function runBulkProfilesFileUpload() {
      const file = bulkProfilesFile.files && bulkProfilesFile.files[0];
      if (!file || isImportingRows) return;

      isImportingRows = true;
      bulkRowsStatus.textContent = 'Uploading file...';

      try {
        const leaderName = getBulkLeaderValue();
        const formData = new FormData();
        formData.append('import_file', file);
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('batch_leader', leaderName);
        formData.append('allow_near_duplicate', bulkAllowNearDup.checked ? '1' : '0');

        const res = await fetch('api/bulk_import_profiles.php', {
          method: 'POST',
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
          throw new Error(data.error || 'File import failed.');
        }

        bulkProfilesFile.value = '';
        applyImportResult(data);
      } catch (err) {
        bulkRowsStatus.textContent = 'Upload failed';
        showToast(err.message, true);
      } finally {
        isImportingRows = false;
      }
    }

    uploadFileBtn.addEventListener('click', runBulkProfilesFileUpload);
    bulkProfilesFile.addEventListener('change', runBulkProfilesFileUpload);

    bulkProfilesInput.addEventListener('paste', (e) => {
      const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
      clearTimeout(rowsPasteTimer);
      rowsPasteTimer = setTimeout(() => {
        runBulkProfilesImport(pasted || bulkProfilesInput.value);
      }, 150);
    });

    bulkProfilesForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearTimeout(rowsPasteTimer);
      if (bulkProfilesFile.files && bulkProfilesFile.files.length > 0 && !bulkProfilesInput.value.trim()) {
        await runBulkProfilesFileUpload();
      } else {
        await runBulkProfilesImport(bulkProfilesInput.value);
      }
    });

    renderSelect();
  </script>
</body>
</html>