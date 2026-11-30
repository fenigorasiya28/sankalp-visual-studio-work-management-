<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();
$team = $pdo->query("SELECT * FROM users ORDER BY name ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">
    <div>
      <h1 class="text-2xl font-black text-white">Studio Settings & Team Access</h1>
      <p class="text-xs text-slate-400 mt-0.5">Branding configurations, production roles, database health, and workflow presets.</p>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 space-y-6">
      <div class="p-6 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-film text-sky-400"></i>
          <span>Studio Profile & Branding</span>
        </h3>

        <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <img src="assets/logo-icon.svg" class="w-10 h-10" />
            <div>
              <div class="font-black text-white text-base">SANKALP VISUAL STUDIO</div>
              <div class="text-[10px] text-sky-400 font-mono">Video Editing Management System</div>
            </div>
          </div>
          <span class="text-[10px] font-mono text-sky-400 bg-blue-500/10 px-2 py-0.5 rounded border border-blue-500/20">Official Crest Verified</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div>
            <label class="block font-semibold text-slate-300 mb-1">Studio Name</label>
            <input type="text" value="Sankalp Visual Studio" readonly class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white">
          </div>
          <div>
            <label class="block font-semibold text-slate-300 mb-1">Official Studio Email</label>
            <input type="email" value="contact@sankalpstudio.com" readonly class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-white">
          </div>
        </div>
      </div>

      <!-- Infrastructure / Database Status -->
      <div class="p-6 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-database text-emerald-400"></i>
          <span>XAMPP Full-Stack Architecture & Database</span>
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-[10px] text-slate-500 uppercase font-mono">Environment</div>
            <div class="font-bold text-slate-200 mt-1">XAMPP / Apache</div>
            <div class="text-[10px] text-emerald-400 mt-0.5">● PHP <?= phpversion() ?></div>
          </div>
          <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-[10px] text-slate-500 uppercase font-mono">Active Database</div>
            <div class="font-bold text-slate-200 mt-1"><?= strtoupper($db_driver) ?></div>
            <div class="text-[10px] text-emerald-400 mt-0.5">● Connected</div>
          </div>
          <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-[10px] text-slate-500 uppercase font-mono">Kanban System</div>
            <div class="font-bold text-slate-200 mt-1">8 Stage Pipeline</div>
            <div class="text-[10px] text-sky-400 mt-0.5">● SortableJS Active</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Roles Breakdown -->
    <div class="lg:col-span-5 space-y-6">
      <div class="p-6 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-shield-halved text-amber-400"></i>
          <span>Studio Access Levels (2 Roles Only)</span>
        </h3>

        <div class="space-y-2 text-xs">
          <div class="p-3 rounded-xl bg-amber-950/20 border border-amber-500/30">
            <div class="font-bold text-amber-300">1. Admin (Creative Director)</div>
            <p class="text-[11px] text-slate-300 mt-1">Full control: Create & delete projects, manage all Kanban cards, assign editing tasks, review & approve videos, view analytics.</p>
          </div>
          <div class="p-3 rounded-xl bg-blue-950/20 border border-blue-500/30">
            <div class="font-bold text-sky-300">2. Video Editor</div>
            <p class="text-[11px] text-slate-300 mt-1">Specialist access: View assigned projects, update task statuses, upload edited videos, add timecode comments, and complete revisions.</p>
          </div>
        </div>

        <!-- Team List -->
        <div class="pt-2 space-y-2">
          <div class="text-xs font-bold text-slate-200">Studio Team Members</div>
          <div class="space-y-2">
            <?php foreach ($team as $member): ?>
              <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-full bg-blue-600/30 text-sky-300 font-bold text-xs flex items-center justify-center shrink-0">
                    <?= strtoupper(substr($member['name'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="font-semibold text-slate-100"><?= htmlspecialchars($member['name']) ?></div>
                    <div class="text-[10px] text-slate-400"><?= htmlspecialchars($member['specialization']) ?></div>
                  </div>
                </div>
                <span class="text-[9px] font-mono px-2 py-0.5 rounded font-bold <?= $member['role'] === 'ADMIN' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-blue-500/20 text-sky-300 border border-blue-500/30' ?>">
                  <?= $member['role'] ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
