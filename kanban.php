<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();

// Fetch 8 Columns
$columns = $pdo->query("SELECT * FROM kanban_columns ORDER BY order_index ASC")->fetchAll();

// Fetch Filters from GET
$search = trim($_GET['search'] ?? '');
$priorityFilter = $_GET['priority'] ?? 'ALL';
$editorFilter = $_GET['editor_id'] ?? 'ALL';
$projectFilter = $_GET['project_id'] ?? 'ALL';

// Build SQL query for tasks
$sql = "SELECT t.*, p.name as project_name, p.client_name, p.category as project_category, u.name as editor_name, u.avatar as editor_avatar,
        (SELECT COUNT(*) FROM comments WHERE task_id = t.id) as comment_count,
        (SELECT COUNT(*) FROM revisions WHERE task_id = t.id) as revision_count
        FROM tasks t 
        JOIN projects p ON t.project_id = p.id 
        LEFT JOIN users u ON t.assigned_editor_id = u.id 
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (t.title LIKE ? OR t.task_code LIKE ? OR p.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($priorityFilter !== 'ALL') {
    $sql .= " AND t.priority = ?";
    $params[] = $priorityFilter;
}

if ($editorFilter !== 'ALL') {
    if ($editorFilter === 'UNASSIGNED') {
        $sql .= " AND t.assigned_editor_id IS NULL";
    } else {
        $sql .= " AND t.assigned_editor_id = ?";
        $params[] = intval($editorFilter);
    }
}

if ($projectFilter !== 'ALL') {
    $sql .= " AND t.project_id = ?";
    $params[] = intval($projectFilter);
}

$sql .= " ORDER BY t.order_index ASC, t.id ASC";

$tStmt = $pdo->prepare($sql);
$tStmt->execute($params);
$allTasks = $tStmt->fetchAll();

// Group tasks by column status
$tasksByCol = [];
foreach ($columns as $c) {
    $tasksByCol[$c['slug']] = [];
}
foreach ($allTasks as $t) {
    if (isset($tasksByCol[$t['status']])) {
        $tasksByCol[$t['status']][] = $t;
    }
}

// Fetch editors and projects for filter dropdowns
$editors = $pdo->query("SELECT id, name FROM users ORDER BY name ASC")->fetchAll();
$projects = $pdo->query("SELECT id, project_id, name FROM projects ORDER BY id DESC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col h-[calc(100vh-4rem)] bg-[#070c18] overflow-hidden">
  <!-- Top Filter & Command Bar -->
  <div class="px-6 py-3.5 bg-[#0a0f1d] border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-3 shrink-0">
    <form method="GET" class="flex items-center gap-2 flex-wrap flex-1">
      <!-- Search Input -->
      <div class="relative min-w-[200px] max-w-xs">
        <i class="fa-solid fa-magnifying-glass text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Filter tasks or code..." class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-8 pr-3 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
      </div>

      <!-- Priority Filter -->
      <div class="flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">
        <span class="text-[11px] text-slate-400">Priority:</span>
        <select name="priority" onchange="this.form.submit()" class="bg-transparent text-slate-200 text-xs focus:outline-none font-medium cursor-pointer">
          <option value="ALL" <?= $priorityFilter === 'ALL' ? 'selected' : '' ?>>All Priorities</option>
          <option value="LOW" <?= $priorityFilter === 'LOW' ? 'selected' : '' ?>>Low</option>
          <option value="MEDIUM" <?= $priorityFilter === 'MEDIUM' ? 'selected' : '' ?>>Medium</option>
          <option value="HIGH" <?= $priorityFilter === 'HIGH' ? 'selected' : '' ?>>High</option>
          <option value="URGENT" <?= $priorityFilter === 'URGENT' ? 'selected' : '' ?>>Urgent</option>
        </select>
      </div>

      <!-- Editor Filter -->
      <div class="flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">
        <i class="fa-solid fa-user-check text-sky-400 text-xs"></i>
        <select name="editor_id" onchange="this.form.submit()" class="bg-transparent text-slate-200 text-xs focus:outline-none font-medium cursor-pointer">
          <option value="ALL" <?= $editorFilter === 'ALL' ? 'selected' : '' ?>>All Video Editors</option>
          <option value="UNASSIGNED" <?= $editorFilter === 'UNASSIGNED' ? 'selected' : '' ?>>Unassigned</option>
          <?php foreach ($editors as $ed): ?>
            <option value="<?= $ed['id'] ?>" <?= $editorFilter == $ed['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ed['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Project Filter -->
      <div class="hidden lg:flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">
        <i class="fa-solid fa-film text-sky-400 text-xs"></i>
        <select name="project_id" onchange="this.form.submit()" class="bg-transparent text-slate-200 text-xs focus:outline-none font-medium cursor-pointer max-w-[160px] truncate">
          <option value="ALL" <?= $projectFilter === 'ALL' ? 'selected' : '' ?>>All Projects</option>
          <?php foreach ($projects as $pr): ?>
            <option value="<?= $pr['id'] ?>" <?= $projectFilter == $pr['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pr['project_id']) ?> - <?= htmlspecialchars($pr['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($search || $priorityFilter !== 'ALL' || $editorFilter !== 'ALL' || $projectFilter !== 'ALL'): ?>
        <a href="kanban.php" class="text-xs text-sky-400 hover:underline px-2">Reset Filters</a>
      <?php endif; ?>
    </form>

    <!-- Right Quick Actions -->
    <div class="flex items-center gap-3">
      <span class="text-xs text-slate-400 font-mono hidden sm:inline"><i class="fa-solid fa-layer-group text-sky-400"></i> <?= count($allTasks) ?> Total Tasks</span>
      <button onclick="openModal('createTaskModal')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs shadow-md shadow-blue-600/20">
        <i class="fa-solid fa-plus"></i>
        <span>Add Task</span>
      </button>
    </div>
  </div>

  <!-- Horizontal Scrollable Kanban Board Columns -->
  <div class="flex-1 overflow-x-auto p-6 flex gap-5">
    <?php foreach ($columns as $col): 
      $colTasks = $tasksByCol[$col['slug']] ?? [];
    ?>
      <div class="kanban-column-box shrink-0 flex flex-col" data-column-slug="<?= $col['slug'] ?>">
        <!-- Column Header -->
        <div class="p-3.5 border-b border-slate-800/80 flex items-center justify-between bg-gradient-to-b from-slate-900/60 to-transparent rounded-t-2xl">
          <div class="flex items-center gap-2 overflow-hidden">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 shadow-sm" style="background-color: <?= $col['color'] ?>;"></span>
            <h3 class="font-bold text-xs text-slate-100 truncate tracking-wide"><?= htmlspecialchars($col['title']) ?></h3>
            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700/80 shrink-0">
              <?= count($colTasks) ?>
            </span>
          </div>
          <button onclick="openCreateTaskForColumn('<?= $col['slug'] ?>')" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-slate-800">
            <i class="fa-solid fa-plus text-sky-400 text-xs"></i>
          </button>
        </div>

        <!-- Draggable Cards Area -->
        <div class="kanban-cards-container flex-1 overflow-y-auto p-2.5 space-y-2.5 min-h-[160px]" data-column="<?= $col['slug'] ?>">
          <?php foreach ($colTasks as $task): 
            $isOverdue = (strtotime($task['deadline']) < strtotime(date('Y-m-d')) && !in_array($task['status'], ['APPROVED', 'COMPLETED']));
            $pClass = 'priority-' . strtolower($task['priority']);
            
            // Software badge
            $softwareName = $task['software'] ?? $task['editing_software'] ?? 'Premiere Pro';
            $taskTitle = $task['title'] ?? $task['task_name'] ?? 'Task';
            $swAbbr = 'Pr';
            $swClass = 'badge-software-pr';
            if (stripos($softwareName, 'After') !== false) { $swAbbr = 'Ae'; $swClass = 'badge-software-ae'; }
            else if (stripos($softwareName, 'DaVinci') !== false) { $swAbbr = 'Dv'; $swClass = 'badge-software-dv'; }
            else if (stripos($softwareName, 'Final') !== false) { $swAbbr = 'Fc'; $swClass = 'badge-software-fc'; }
            else if (stripos($softwareName, 'Blender') !== false) { $swAbbr = 'Bl'; $swClass = 'badge-software-bl'; }
          ?>
            <div class="kanban-card group" data-task-id="<?= $task['id'] ?>" onclick="openTaskDetails(<?= htmlspecialchars(json_encode($task)) ?>)">
              <!-- Header -->
              <div class="flex items-center justify-between gap-2 mb-2">
                <div class="flex items-center gap-1.5 overflow-hidden">
                  <span class="font-mono text-[10px] font-bold text-sky-400 bg-sky-950/60 border border-sky-500/30 px-1.5 py-0.2 rounded shrink-0">
                    <?= $task['task_code'] ?>
                  </span>
                  <span class="text-[10px] text-slate-400 truncate max-w-[110px]" title="<?= htmlspecialchars($task['project_name']) ?>">
                    <?= htmlspecialchars($task['project_name']) ?>
                  </span>
                </div>
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider <?= $pClass ?>">
                  <?= $task['priority'] ?>
                </span>
              </div>

              <!-- Title -->
              <h4 class="text-xs font-semibold text-slate-100 group-hover:text-blue-200 line-clamp-2 leading-snug mb-2">
                <?= htmlspecialchars($taskTitle) ?>
              </h4>

              <!-- Software & Tags -->
              <div class="flex flex-wrap items-center gap-1.5 mb-3">
                <span class="text-[9px] px-1.5 py-0.5 rounded font-mono font-semibold <?= $swClass ?>">
                  <?= $swAbbr ?> - <?= htmlspecialchars($softwareName) ?>
                </span>
                <?php if (!empty($task['project_category'])): ?>
                  <span class="text-[9px] px-1.5 py-0.5 rounded bg-slate-800/80 text-slate-300 border border-slate-700/60 truncate max-w-[110px]">
                    <?= htmlspecialchars($task['project_category']) ?>
                  </span>
                <?php endif; ?>
                <?php if (!empty($task['preview_video_url'])): ?>
                  <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-300 border border-emerald-500/30 font-mono">
                    <i class="fa-solid fa-play text-[8px]"></i> Video
                  </span>
                <?php endif; ?>
              </div>

              <!-- Footer -->
              <div class="flex items-center justify-between text-[11px] pt-2 border-t border-slate-800/80">
                <div class="flex items-center gap-1 text-[10px] <?= $isOverdue ? 'text-red-400 font-bold bg-red-950/40 px-1.5 py-0.5 rounded border border-red-500/30 animate-pulse' : 'text-slate-400' ?>">
                  <i class="fa-regular <?= $isOverdue ? 'fa-triangle-exclamation' : 'fa-calendar' ?> text-xs"></i>
                  <span><?= date('M j', strtotime($task['deadline'])) ?></span>
                </div>

                <div class="flex items-center gap-2">
                  <?php if ($task['comment_count'] > 0): ?>
                    <span class="text-[10px] text-slate-400 flex items-center gap-1"><i class="fa-regular fa-comment text-sky-400 text-xs"></i> <?= $task['comment_count'] ?></span>
                  <?php endif; ?>
                  <?php if ($task['revision_count'] > 0): ?>
                    <span class="text-[10px] text-red-400 font-mono flex items-center gap-1"><i class="fa-solid fa-rotate-left text-xs"></i> v<?= $task['revision_count'] ?></span>
                  <?php endif; ?>

                  <?php if (!empty($task['editor_name'])): ?>
                    <div class="w-5 h-5 rounded-full bg-gradient-to-tr from-blue-600 to-sky-400 text-white font-bold text-[9px] flex items-center justify-center overflow-hidden border border-slate-700" title="<?= htmlspecialchars($task['editor_name']) ?>">
                      <?= strtoupper(substr($task['editor_name'], 0, 1)) ?>
                    </div>
                  <?php else: ?>
                    <span class="text-[9px] text-slate-500 italic">Open</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
  // Quick Add into specific column
  function openCreateTaskForColumn(columnSlug) {
    const colSelect = document.querySelector('#createTaskModal select[name="status"]');
    if (colSelect) colSelect.value = columnSlug;
    openModal('createTaskModal');
  }

  // Initialize SortableJS on all 8 columns for true Drag & Drop
  document.querySelectorAll('.kanban-cards-container').forEach(container => {
    new Sortable(container, {
      group: 'kanban-workflow',
      animation: 180,
      ghostClass: 'sortable-ghost',
      chosenClass: 'sortable-chosen',
      dragClass: 'sortable-drag',
      onEnd: function(evt) {
        const taskId = evt.item.getAttribute('data-task-id');
        const targetColumn = evt.to.getAttribute('data-column');
        const orderIndex = evt.newIndex;

        // Persist to database via api.php
        const fd = new FormData();
        fd.append('task_id', taskId);
        fd.append('target_column', targetColumn);
        fd.append('order_index', orderIndex);

        fetch('api.php?action=move_card', {
          method: 'POST',
          body: fd
        })
        .then(res => res.json())
        .then(data => {
          if (data.success && targetColumn === 'APPROVED') {
            confetti({
              particleCount: 80,
              spread: 60,
              origin: { y: 0.7 }
            });
          }
        })
        .catch(err => console.error(err));
      }
    });
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
