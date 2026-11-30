<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();

// Month & Year selection
$month = intval($_GET['month'] ?? date('n'));
$year = intval($_GET['year'] ?? date('Y'));

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$numDays = date('t', $firstDayOfMonth);
$startDayOfWeek = date('w', $firstDayOfMonth);
$monthName = date('F Y', $firstDayOfMonth);

// Fetch tasks for this month
$startDateStr = date('Y-m-01', $firstDayOfMonth);
$endDateStr = date('Y-m-t', $firstDayOfMonth);

$stmt = $pdo->prepare("SELECT t.*, p.name as project_name FROM tasks t JOIN projects p ON t.project_id = p.id WHERE t.deadline BETWEEN ? AND ?");
$stmt->execute([$startDateStr, $endDateStr]);
$monthTasks = $stmt->fetchAll();

// Group by date
$tasksByDay = [];
foreach ($monthTasks as $t) {
    $d = date('j', strtotime($t['deadline']));
    $tasksByDay[$d][] = $t;
}

// Upcoming tasks sidebar
$upcoming = $pdo->query("SELECT t.*, p.name as project_name FROM tasks t JOIN projects p ON t.project_id = p.id WHERE t.status NOT IN ('APPROVED', 'COMPLETED') ORDER BY t.deadline ASC LIMIT 6")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">
    <div>
      <h1 class="text-2xl font-black text-white">Calendar & Production Schedules</h1>
      <p class="text-xs text-slate-400 mt-0.5">Timeline deadlines, client delivery milestones, and urgent cut schedules.</p>
    </div>

    <!-- Month Navigation -->
    <div class="flex items-center gap-3 bg-[#0b1222] border border-slate-800 rounded-2xl px-4 py-2">
      <a href="calendar.php?month=<?= $month - 1 ?>&year=<?= $year ?>" class="p-1 rounded-lg text-slate-400 hover:text-white">
        <i class="fa-solid fa-chevron-left"></i>
      </a>
      <span class="font-mono font-bold text-sm text-white min-w-[140px] text-center"><?= $monthName ?></span>
      <a href="calendar.php?month=<?= $month + 1 ?>&year=<?= $year ?>" class="p-1 rounded-lg text-slate-400 hover:text-white">
        <i class="fa-solid fa-chevron-right"></i>
      </a>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Calendar Grid -->
    <div class="lg:col-span-9 bg-[#0b1222] border border-slate-800 rounded-2xl p-6 space-y-4">
      <div class="grid grid-cols-7 gap-2 text-center text-xs font-mono font-bold text-slate-400 border-b border-slate-800 pb-3">
        <span>SUN</span><span>MON</span><span>TUE</span><span>WED</span><span>THU</span><span>FRI</span><span>SAT</span>
      </div>

      <div class="grid grid-cols-7 gap-2">
        <!-- Empty days before 1st of month -->
        <?php for ($i = 0; $i < $startDayOfWeek; $i++): ?>
          <div class="min-h-[100px] p-2 rounded-xl bg-slate-950/40 border border-slate-900/60 opacity-30"></div>
        <?php endfor; ?>

        <!-- Month Days -->
        <?php for ($day = 1; $day <= $numDays; $day++): 
          $isToday = ($day == date('j') && $month == date('n') && $year == date('Y'));
          $dayTasks = $tasksByDay[$day] ?? [];
        ?>
          <div class="min-h-[100px] p-2 rounded-xl border flex flex-col justify-between <?= $isToday ? 'bg-blue-950/30 border-blue-500/60 ring-1 ring-blue-500/30' : 'bg-[#070c18] border-slate-800/80 hover:border-slate-700' ?>">
            <div class="flex items-center justify-between">
              <span class="text-xs font-mono font-bold <?= $isToday ? 'w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center text-[11px]' : 'text-slate-300' ?>">
                <?= $day ?>
              </span>
              <?php if (count($dayTasks) > 0): ?>
                <span class="text-[9px] font-mono px-1.5 py-0.2 rounded-full bg-slate-800 text-sky-400"><?= count($dayTasks) ?></span>
              <?php endif; ?>
            </div>

            <div class="space-y-1 mt-1 overflow-y-auto max-h-[75px]">
              <?php foreach (array_slice($dayTasks, 0, 3) as $dt): 
                $pClass = 'priority-' . strtolower($dt['priority'] ?? 'medium');
                $taskDisplayTitle = $dt['title'] ?? $dt['task_name'] ?? 'Task';
              ?>
                <div onclick="openTaskDetails(<?= htmlspecialchars(json_encode($dt)) ?>)" class="px-1.5 py-1 rounded text-[10px] truncate cursor-pointer bg-blue-950/50 border border-blue-500/30 text-sky-200 hover:border-blue-400" title="<?= htmlspecialchars($taskDisplayTitle) ?>">
                  <span class="font-mono font-bold mr-1"><?= substr($dt['task_code'], -3) ?>:</span>
                  <span><?= htmlspecialchars($taskDisplayTitle) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Upcoming Sidebar -->
    <div class="lg:col-span-3 space-y-4">
      <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl space-y-3">
        <h3 class="text-xs font-bold text-white flex items-center gap-1.5">
          <i class="fa-regular fa-clock text-sky-400"></i>
          <span>Upcoming Deadlines</span>
        </h3>

        <div class="space-y-2">
          <?php foreach ($upcoming as $u): 
            $isOverdue = (strtotime($u['deadline']) < strtotime(date('Y-m-d')));
          ?>
            <div onclick="openTaskDetails(<?= htmlspecialchars(json_encode($u)) ?>)" class="p-3 rounded-xl border text-xs space-y-1 cursor-pointer <?= $isOverdue ? 'bg-red-950/30 border-red-500/40 text-slate-200' : 'bg-slate-900 border-slate-800 hover:border-blue-500/50 text-slate-300' ?>">
              <div class="flex items-center justify-between text-[10px]">
                <span class="font-mono font-bold text-sky-400"><?= $u['task_code'] ?></span>
                <span class="font-mono <?= $isOverdue ? 'text-red-400 font-bold' : 'text-slate-400' ?>"><?= date('M j', strtotime($u['deadline'])) ?></span>
              </div>
              <h4 class="font-semibold text-slate-100 line-clamp-1"><?= htmlspecialchars($u['title'] ?? $u['task_name'] ?? 'Task') ?></h4>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
