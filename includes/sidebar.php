<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$navItems = [
    ['slug' => 'index.php', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
    ['slug' => 'kanban.php', 'label' => 'Kanban Board', 'icon' => 'kanban', 'badge' => '8 Steps'],
    ['slug' => 'projects.php', 'label' => 'All Projects', 'icon' => 'film', 'badge' => '10 Cats'],
    ['slug' => 'tasks.php', 'label' => 'Video Editing Tasks', 'icon' => 'check-square'],
    ['slug' => 'reviews.php', 'label' => 'Video Review & Revisions', 'icon' => 'message-square-quote', 'highlight' => true],
    ['slug' => 'assets.php', 'label' => 'Video Assets', 'icon' => 'folder-git-2'],
    ['slug' => 'calendar.php', 'label' => 'Calendar & Deadlines', 'icon' => 'calendar'],
    ['slug' => 'reports.php', 'label' => 'Reports & Analytics', 'icon' => 'bar-chart-3'],
    ['slug' => 'settings.php', 'label' => 'Settings', 'icon' => 'settings'],
];
?>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 md:static md:translate-x-0 -translate-x-full transition-transform duration-300 ease-in-out flex flex-col bg-[#0c1428] border-r border-[#1e2e54]">
  <!-- Logo Header -->
  <div class="h-20 flex items-center px-5 border-b border-[#1e2e54] bg-[#091020]">
    <a href="index.php" class="flex items-center gap-3 group">
      <!-- Shield Logo Icon -->
      <div class="w-10 h-10 flex-shrink-0 transition-transform duration-200 group-hover:scale-105">
        <img src="assets/logo-icon.svg" alt="Sankalp Logo" class="w-full h-full">
      </div>
      <div class="flex flex-col">
        <span class="text-sm font-black tracking-wider text-white group-hover:text-sky-400 transition-colors">
          SANKALP
        </span>
        <span class="text-[10px] font-bold tracking-widest text-sky-400 font-mono">
          VISUAL STUDIO
        </span>
      </div>
    </a>
  </div>

  <!-- Navigation Menu -->
  <div class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
    <div class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">
      Studio Workstation
    </div>

    <?php foreach ($navItems as $item): 
      $isActive = ($currentPage === $item['slug']);
    ?>
      <a href="<?= $item['slug'] ?>" 
         class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold transition-all group <?= $isActive 
           ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30 font-bold' 
           : 'text-slate-400 hover:text-white hover:bg-[#152449]' ?>">
        <div class="flex items-center gap-3">
          <i data-lucide="<?= $item['icon'] ?>" class="w-4 h-4 <?= $isActive ? 'text-white' : 'text-slate-400 group-hover:text-sky-400' ?>"></i>
          <span><?= $item['label'] ?></span>
        </div>
        
        <?php if (!empty($item['badge'])): ?>
          <span class="text-[9px] px-2 py-0.5 rounded-full font-mono font-bold <?= $isActive ? 'bg-blue-800 text-sky-200' : 'bg-slate-800 text-slate-400 border border-slate-700' ?>">
            <?= $item['badge'] ?>
          </span>
        <?php endif; ?>

        <?php if (!empty($item['highlight']) && !$isActive): ?>
          <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse" title="Pending Reviews"></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>

    <!-- Studio Editing Suites Supported -->
    <div class="pt-6 px-3">
      <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono mb-2.5">
        Active Suites
      </div>
      <div class="grid grid-cols-2 gap-1.5 text-[10px] font-mono">
        <span class="px-2 py-1 rounded bg-purple-950/40 text-purple-300 border border-purple-500/20 text-center">
          Premiere
        </span>
        <span class="px-2 py-1 rounded bg-amber-950/40 text-amber-300 border border-amber-500/20 text-center">
          DaVinci 19
        </span>
        <span class="px-2 py-1 rounded bg-indigo-950/40 text-indigo-300 border border-indigo-500/20 text-center">
          AfterEffects
        </span>
        <span class="px-2 py-1 rounded bg-sky-950/40 text-sky-300 border border-sky-500/20 text-center">
          Final Cut
        </span>
      </div>
    </div>
  </div>

  <!-- Studio Footnote -->
  <div class="p-3 border-t border-[#1e2e54] bg-[#070d1a]">
    <div class="flex items-center justify-between text-[11px] text-slate-500">
      <span class="font-mono">v2.4 Production</span>
      <span class="flex items-center gap-1 text-emerald-400">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Online
      </span>
    </div>
  </div>
</aside>
