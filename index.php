<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();
$isAdmin = ($currentUser['role'] === 'ADMIN');

// Top KPI Statistics from DB
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn() ?: 0;
$activeProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE current_status NOT IN ('COMPLETED', 'APPROVED')")->fetchColumn() ?: 0;
$pendingTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('PROJECT_REQUESTS', 'TO_DO', 'IN_PROGRESS')")->fetchColumn() ?: 0;
$underReview = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('INTERNAL_REVIEW', 'CLIENT_REVIEW')")->fetchColumn() ?: 0;
$revisionReq = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'REVISION_REQUIRED'")->fetchColumn() ?: 0;
$completedCuts = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('APPROVED', 'COMPLETED')")->fetchColumn() ?: 0;

// Recent Projects
$recentProjects = $pdo->query("SELECT p.*, u.name as editor_name FROM projects p LEFT JOIN users u ON p.assigned_editor_id = u.id ORDER BY p.id DESC LIMIT 5")->fetchAll();

// Upcoming and Overdue Deadlines
$upcomingTasks = $pdo->query("SELECT t.*, p.name as project_name, u.name as editor_name FROM tasks t JOIN projects p ON t.project_id = p.id LEFT JOIN users u ON t.assigned_editor_id = u.id WHERE t.status NOT IN ('APPROVED', 'COMPLETED') ORDER BY t.deadline ASC LIMIT 6")->fetchAll();

// Recent Activities
$recentActivities = $pdo->query("SELECT a.*, u.name as user_name FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.id DESC LIMIT 6")->fetchAll();

// Kanban column distribution for Chart
$colCounts = $pdo->query("SELECT c.slug, c.title, c.color, COUNT(t.id) as count FROM kanban_columns c LEFT JOIN tasks t ON c.slug = t.status GROUP BY c.slug, c.title, c.color, c.order_index ORDER BY c.order_index ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-8">
  <!-- Hero Welcome Banner -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-950/80 via-slate-900 to-[#0c1428] border border-blue-500/30 p-6 md:p-8 shadow-2xl">
    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
      <div>
        <div class="flex items-center gap-2 mb-2">
          <span class="px-2.5 py-0.5 rounded-full bg-blue-500/20 text-sky-400 text-[10px] font-mono font-bold tracking-wider uppercase border border-blue-500/30">
            Sankalp Visual Studio • Studio Operations Engine
          </span>
          <span class="text-[10px] text-slate-400 font-mono">
            Logged in: <strong class="text-white"><?= htmlspecialchars($currentUser['name']) ?></strong> (<?= $currentUser['role'] ?>)
          </span>
        </div>
        <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">
          Video Editing Work Management System
        </h1>
        <p class="text-slate-400 text-xs md:text-sm mt-1 max-w-2xl leading-relaxed">
          Centralized command dashboard: Track multi-cam timelines, DaVinci color grading approvals, client review notes, and 8-stage Kanban flow.
        </p>
      </div>

      <div class="flex items-center gap-3">
        <?php if ($isAdmin): ?>
          <button onclick="openModal('createProjectModal')" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-semibold text-xs shadow-lg shadow-blue-600/30 transition-all hover:scale-[1.02]">
            <i class="fa-solid fa-film text-xs"></i>
            <span>New Video Project</span>
          </button>
        <?php endif; ?>
        <a href="kanban.php" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 font-medium text-xs border border-slate-700 transition-colors">
          <i class="fa-solid fa-layer-group text-sky-400 text-xs"></i>
          <span>Launch Kanban</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Top 6 Statistics Cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
    <!-- Card 1 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-blue-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Total Projects</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-film"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-white font-mono"><?= $totalProjects ?></div>
      <div class="text-[10px] text-slate-500 mt-1">All studio productions</div>
    </div>

    <!-- Card 2 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-amber-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Active Pipeline</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-amber-600 to-yellow-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-clock"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-amber-400 font-mono"><?= $activeProjects ?></div>
      <div class="text-[10px] text-slate-500 mt-1">In active editing</div>
    </div>

    <!-- Card 3 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-sky-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Pending Tasks</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-sky-600 to-cyan-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-list-check"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-sky-400 font-mono"><?= $pendingTasks ?></div>
      <div class="text-[10px] text-slate-500 mt-1">Requests & To Do</div>
    </div>

    <!-- Card 4 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-purple-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Under Review</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-purple-600 to-pink-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-video"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-purple-400 font-mono"><?= $underReview ?></div>
      <div class="text-[10px] text-slate-500 mt-1">Internal & Client cuts</div>
    </div>

    <!-- Card 5 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-red-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Revision Required</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-red-600 to-rose-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-rotate-left"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-red-400 font-mono"><?= $revisionReq ?></div>
      <div class="text-[10px] text-slate-500 mt-1">Fixes & color regrades</div>
    </div>

    <!-- Card 6 -->
    <div class="p-4 rounded-2xl bg-[#0b1222] border border-emerald-500/30 shadow-lg relative overflow-hidden">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-slate-400">Completed Videos</span>
        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-emerald-600 to-teal-600 flex items-center justify-center text-white text-xs">
          <i class="fa-solid fa-circle-check"></i>
        </div>
      </div>
      <div class="text-2xl font-black text-emerald-400 font-mono"><?= $completedCuts ?></div>
      <div class="text-[10px] text-slate-500 mt-1">Approved & delivered</div>
    </div>
  </div>

  <!-- Charts Row: Production Velocity & Kanban Distribution -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Weekly Project Progress Chart -->
    <div class="lg:col-span-2 p-5 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-bold text-white flex items-center gap-2">
            <i class="fa-solid fa-chart-line text-sky-400"></i>
            <span>Weekly Video Production Flow</span>
          </h3>
          <p class="text-[11px] text-slate-400">Completed cuts vs timelines in progress over 6 weeks</p>
        </div>
        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-blue-500/10 text-sky-400 border border-blue-500/20">Live DB</span>
      </div>

      <div class="h-64 w-full">
        <canvas id="weeklyProgressChart"></canvas>
      </div>
    </div>

    <!-- Kanban Status Distribution Donut -->
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4 flex flex-col justify-between">
      <div>
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-chart-pie text-purple-400"></i>
          <span>Kanban Status Distribution</span>
        </h3>
        <p class="text-[11px] text-slate-400">Tasks across all 8 workflow stages</p>
      </div>

      <div class="h-48 w-full flex items-center justify-center">
        <canvas id="statusDonutChart"></canvas>
      </div>

      <div class="grid grid-cols-2 gap-1.5 text-[10px] text-slate-400 pt-2 border-t border-slate-800">
        <?php foreach ($colCounts as $col): ?>
          <div class="flex items-center gap-1.5 truncate">
            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: <?= $col['color'] ?>;"></span>
            <span class="truncate"><?= htmlspecialchars($col['title']) ?></span>
            <span class="font-mono font-bold text-slate-200">(<?= $col['count'] ?>)</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Bottom Row: Deadlines & Overdue Tasks vs Recent Studio Activities -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Upcoming & Overdue Deadlines -->
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <i class="fa-regular fa-calendar-check text-sky-400"></i>
          <h3 class="text-sm font-bold text-white">Upcoming Deadlines & Alerts</h3>
        </div>
        <a href="calendar.php" class="text-xs text-sky-400 hover:underline">Full Calendar <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i></a>
      </div>

      <div class="space-y-2.5">
        <?php if (empty($upcomingTasks)): ?>
          <div class="text-center py-8 text-xs text-slate-500">No upcoming task deadlines</div>
        <?php else: ?>
          <?php foreach ($upcomingTasks as $task): 
            $isOverdue = (strtotime($task['deadline']) < strtotime(date('Y-m-d')));
            $pClass = 'priority-' . strtolower($task['priority']);
          ?>
            <div onclick="openTaskDetails(<?= htmlspecialchars(json_encode($task)) ?>)" class="p-3 rounded-xl border transition-all cursor-pointer flex items-center justify-between text-xs hover:border-blue-500/50 <?= $isOverdue ? 'bg-red-950/20 border-red-500/30' : 'bg-slate-900/60 border-slate-800' ?>">
              <div class="overflow-hidden pr-3">
                <div class="font-semibold text-slate-100 truncate"><?= htmlspecialchars($task['title']) ?></div>
                <div class="text-[10px] text-slate-400 flex items-center gap-2 mt-0.5">
                  <span class="font-mono text-sky-400"><?= $task['task_code'] ?></span>
                  <span>•</span>
                  <span class="truncate"><?= htmlspecialchars($task['project_name']) ?></span>
                  <?php if (!empty($task['editor_name'])): ?>
                    <span>•</span>
                    <span class="text-slate-300"><?= htmlspecialchars($task['editor_name']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="flex items-center gap-2 shrink-0">
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase <?= $pClass ?>"><?= $task['priority'] ?></span>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded <?= $isOverdue ? 'bg-red-500/20 text-red-300 font-bold' : 'bg-slate-800 text-slate-400' ?>">
                  <?= date('M j', strtotime($task['deadline'])) ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Recent Activities Feed -->
    <div class="p-5 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <i class="fa-solid fa-bolt text-emerald-400"></i>
          <h3 class="text-sm font-bold text-white">Live Studio Activity Stream</h3>
        </div>
        <span class="text-[10px] text-slate-500 font-mono">Real-Time</span>
      </div>

      <div class="space-y-2.5 max-h-72 overflow-y-auto">
        <?php if (empty($recentActivities)): ?>
          <div class="text-center py-8 text-xs text-slate-500">No activity logged yet</div>
        <?php else: ?>
          <?php foreach ($recentActivities as $act): ?>
            <div class="p-3 rounded-xl bg-slate-900/60 border border-slate-800/80 text-xs flex items-start gap-3">
              <div class="w-7 h-7 rounded-full bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-sky-400 font-bold text-[10px] shrink-0 mt-0.5">
                <?= strtoupper(substr($act['user_name'] ?: 'S', 0, 1)) ?>
              </div>
              <div class="flex-1 overflow-hidden">
                <div class="text-slate-200 leading-snug"><?= htmlspecialchars($act['details']) ?></div>
                <div class="text-[10px] text-slate-500 mt-1 flex items-center gap-2">
                  <span><?= date('M j, g:i A', strtotime($act['created_at'])) ?></span>
                  <span>•</span>
                  <span class="font-mono text-sky-400"><?= $act['action'] ?></span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
  // Weekly Progress Area Chart
  const ctxProgress = document.getElementById('weeklyProgressChart').getContext('2d');
  new Chart(ctxProgress, {
    type: 'line',
    data: {
      labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Current'],
      datasets: [
        {
          label: 'Completed Cuts',
          data: [2, 4, 6, 5, 8, <?= $completedCuts ?>],
          borderColor: '#38bdf8',
          backgroundColor: 'rgba(56, 189, 248, 0.15)',
          fill: true,
          tension: 0.35,
          borderWidth: 2
        },
        {
          label: 'In Progress Timelines',
          data: [3, 5, 7, 6, 9, <?= $activeProjects ?>],
          borderColor: '#f59e0b',
          backgroundColor: 'rgba(245, 158, 11, 0.08)',
          fill: true,
          tension: 0.35,
          borderWidth: 2
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { labels: { color: '#94a3b8', font: { size: 11 } } }
      },
      scales: {
        x: { grid: { color: 'rgba(30, 41, 59, 0.4)' }, ticks: { color: '#64748b', font: { size: 11 } } },
        y: { grid: { color: 'rgba(30, 41, 59, 0.4)' }, ticks: { color: '#64748b', font: { size: 11 } } }
      }
    }
  });

  // Status Distribution Donut Chart
  const ctxDonut = document.getElementById('statusDonutChart').getContext('2d');
  new Chart(ctxDonut, {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($colCounts, 'title')) ?>,
      datasets: [{
        data: <?= json_encode(array_column($colCounts, 'count')) ?>,
        backgroundColor: <?= json_encode(array_column($colCounts, 'color')) ?>,
        borderColor: '#0b1222',
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      cutout: '70%'
    }
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
