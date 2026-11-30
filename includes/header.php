<?php
if (!isset($currentUser)) {
    require_once __DIR__ . '/../config/db.php';
    $currentUser = get_current_user_profile();
}
$currentScript = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sankalp Visual Studio – Video Editing Work Management System</title>
  
  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            studio: {
              950: '#070d1a',
              900: '#0c1428',
              850: '#0f1c38',
              800: '#152449',
              700: '#1e3a8a',
              blue: '#2563eb',
              sky: '#38bdf8'
            }
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
            mono: ['JetBrains Mono', 'monospace']
          }
        }
      }
    }
  </script>

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <!-- FontAwesome 6 Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  
  <!-- Chart.js for studio analytics -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  
  <!-- SortableJS for drag-and-drop Kanban board -->
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

  <!-- Studio Custom CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-[#070d1a] text-slate-100 antialiased selection:bg-blue-600 selection:text-white">

<div class="flex h-screen overflow-hidden">
  <!-- Sidebar Navigation -->
  <?php include __DIR__ . '/sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <div class="flex flex-col flex-1 w-0 overflow-hidden bg-[#070d1a]">
    <!-- Top Studio Navbar -->
    <header class="h-16 flex items-center justify-between px-6 bg-[#0c1428]/90 backdrop-blur-md border-b border-[#1e2e54] z-20">
      <div class="flex items-center gap-4">
        <!-- Mobile Sidebar Button -->
        <button id="sidebarToggle" class="md:hidden p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>

        <div class="flex items-center gap-2">
          <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Production Engine</span>
          <span class="hidden sm:inline-block px-2 py-0.5 rounded text-[11px] font-mono bg-blue-500/10 text-sky-400 border border-blue-500/20">
            DaVinci Resolve / Premiere Pro
          </span>
        </div>
      </div>

      <!-- Top Right Persona & Quick Controls -->
      <div class="flex items-center gap-3">
        <!-- 1-Click Role Persona Switcher for Internship Evaluator -->
        <div class="hidden sm:flex items-center gap-1.5 p-1 rounded-xl bg-[#070d1a] border border-[#1e2e54]">
          <span class="text-[10px] uppercase font-bold text-slate-400 px-2 font-mono">Role Switch:</span>
          <button onclick="switchPersona(1)" 
                  class="px-2.5 py-1 text-xs rounded-lg font-medium transition-all <?= ($currentUser['id'] == 1) ? 'bg-blue-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            👑 Admin
          </button>
          <button onclick="switchPersona(2)" 
                  class="px-2.5 py-1 text-xs rounded-lg font-medium transition-all <?= ($currentUser['id'] == 2) ? 'bg-sky-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            🎬 Editor (Feni)
          </button>
        </div>

        <!-- User Profile Pill -->
        <div class="flex items-center gap-3 pl-3 border-l border-[#1e2e54]">
          <!-- Circular Letter Avatar -->
          <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 via-blue-500 to-sky-400 border border-blue-400/40 flex items-center justify-center text-white font-bold text-sm shadow-md shadow-blue-500/20 select-none shrink-0 tracking-wider">
            <?= (!empty($currentUser['name']) && stripos($currentUser['name'], 'Feni') !== false) ? 'F' : (!empty($currentUser['name']) ? strtoupper(substr(trim($currentUser['name']), 0, 1)) : 'F') ?>
          </div>
          <div class="hidden lg:block text-left">
            <div class="text-xs font-bold text-white"><?= htmlspecialchars($currentUser['name']) ?></div>
            <div class="text-[10px] text-sky-400 font-mono"><?= $currentUser['role'] ?> · <?= htmlspecialchars($currentUser['specialization']) ?></div>
          </div>
          <a href="logout.php" title="Sign Out" class="p-2 text-slate-400 hover:text-red-400 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
          </a>
        </div>
      </div>
    </header>

    <!-- Main Scrollable Workspace -->
    <main class="flex-1 overflow-y-auto overflow-x-hidden">
