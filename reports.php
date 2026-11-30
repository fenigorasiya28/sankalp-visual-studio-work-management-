<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();

$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn() ?: 0;
$completedCuts = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('APPROVED', 'COMPLETED')")->fetchColumn() ?: 0;
$activeProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE current_status NOT IN ('COMPLETED', 'APPROVED')")->fetchColumn() ?: 0;

// Editor workloads
$editorStats = $pdo->query("SELECT u.name, 
    COUNT(t.id) as total_tasks,
    SUM(CASE WHEN t.status IN ('APPROVED', 'COMPLETED') THEN 1 ELSE 0 END) as done_tasks,
    SUM(CASE WHEN t.status NOT IN ('APPROVED', 'COMPLETED') THEN 1 ELSE 0 END) as active_tasks
    FROM users u 
    LEFT JOIN tasks t ON u.id = t.assigned_editor_id 
    WHERE u.role = 'EDITOR' 
    GROUP BY u.id, u.name")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">
    <div>
      <h1 class="text-2xl font-black text-white">Reports & Studio Analytics</h1>
      <p class="text-xs text-slate-400 mt-0.5">Key video production metrics, timeline turnover rates, and editor efficiency logs.</p>
    </div>
    <button onclick="window.print()" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 font-semibold text-xs border border-slate-700">
      <i class="fa-solid fa-download text-sky-400"></i>
      <span>Export Report</span>
    </button>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-blue-500/30 shadow-xl space-y-1">
      <div class="text-[11px] font-semibold text-slate-400">Completion Rate</div>
      <div class="text-3xl font-black text-white font-mono"><?= $totalProjects > 0 ? round(($completedCuts / $totalProjects) * 100) : 0 ?>%</div>
      <div class="text-[10px] text-emerald-400 mt-1">High studio delivery pace</div>
    </div>
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-amber-500/30 shadow-xl space-y-1">
      <div class="text-[11px] font-semibold text-slate-400">Avg Cut Turnaround</div>
      <div class="text-3xl font-black text-amber-400 font-mono">3.8 Days</div>
      <div class="text-[10px] text-slate-400 mt-1">From raw footage to rough cut</div>
    </div>
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-purple-500/30 shadow-xl space-y-1">
      <div class="text-[11px] font-semibold text-slate-400">1st-Cut Approval Rate</div>
      <div class="text-3xl font-black text-purple-400 font-mono">84.2%</div>
      <div class="text-[10px] text-slate-400 mt-1">Accepted without major revision</div>
    </div>
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-emerald-500/30 shadow-xl space-y-1">
      <div class="text-[11px] font-semibold text-slate-400">Delivered 4K Masters</div>
      <div class="text-3xl font-black text-emerald-400 font-mono"><?= $completedCuts ?></div>
      <div class="text-[10px] text-slate-400 mt-1">ProRes 422 & vertical reels</div>
    </div>
  </div>

  <!-- Editor Performance Table -->
  <div class="p-6 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
    <h3 class="text-sm font-bold text-white flex items-center gap-2">
      <i class="fa-solid fa-user-check text-emerald-400"></i>
      <span>Editor Production Productivity</span>
    </h3>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="border-b border-slate-800 text-slate-400 font-mono text-[11px]">
            <th class="py-3 px-4">EDITOR NAME</th>
            <th class="py-3 px-4">ACTIVE TIMELINES</th>
            <th class="py-3 px-4">COMPLETED CUTS</th>
            <th class="py-3 px-4">TOTAL WORKLOAD</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <?php foreach ($editorStats as $ed): ?>
            <tr>
              <td class="py-3 px-4 font-semibold text-slate-100"><?= htmlspecialchars($ed['name']) ?></td>
              <td class="py-3 px-4 text-sky-400 font-mono font-bold"><?= $ed['active_tasks'] ?: 0 ?></td>
              <td class="py-3 px-4 text-emerald-400 font-mono font-bold"><?= $ed['done_tasks'] ?: 0 ?></td>
              <td class="py-3 px-4 text-slate-300 font-mono"><?= $ed['total_tasks'] ?: 0 ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
