<?php
require_once __DIR__ . '/config/db.php';
$currentUser = get_current_user_profile();
$isAdmin = ($currentUser['role'] === 'ADMIN');

$search = trim($_GET['search'] ?? '');
$categoryFilter = $_GET['category'] ?? 'ALL';
$priorityFilter = $_GET['priority'] ?? 'ALL';

$sql = "SELECT p.*, u.name as editor_name, 
        (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count 
        FROM projects p 
        LEFT JOIN users u ON p.assigned_editor_id = u.id 
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.client_name LIKE ? OR p.project_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categoryFilter !== 'ALL') {
    $sql .= " AND p.category = ?";
    $params[] = $categoryFilter;
}

if ($priorityFilter !== 'ALL') {
    $sql .= " AND p.priority = ?";
    $params[] = $priorityFilter;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">
  <!-- Header -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">
    <div>
      <h1 class="text-2xl font-black text-white">All Video Projects</h1>
      <p class="text-xs text-slate-400 mt-0.5">
        10 Specialized Video Categories • Progress Rates • Client Delivery Deadlines
      </p>
    </div>

    <?php if ($isAdmin): ?>
      <button onclick="openModal('createProjectModal')" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs shadow-md shadow-blue-600/25">
        <i class="fa-solid fa-plus"></i>
        <span>New Video Project</span>
      </button>
    <?php endif; ?>
  </div>

  <!-- Filters -->
  <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800/80 flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex items-center gap-3 flex-wrap flex-1">
      <div class="relative min-w-[220px]">
        <i class="fa-solid fa-magnifying-glass text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search projects or clients..." class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-8 pr-3 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
      </div>

      <div class="flex items-center gap-1.5 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">
        <span class="text-[11px] text-slate-400">Category:</span>
        <select name="category" onchange="this.form.submit()" class="bg-transparent text-slate-200 text-xs focus:outline-none font-medium cursor-pointer">
          <option value="ALL">All Categories</option>
          <option value="YouTube Video Editing" <?= $categoryFilter === 'YouTube Video Editing' ? 'selected' : '' ?>>YouTube Video Editing</option>
          <option value="Instagram Reels" <?= $categoryFilter === 'Instagram Reels' ? 'selected' : '' ?>>Instagram Reels</option>
          <option value="Wedding Video Editing" <?= $categoryFilter === 'Wedding Video Editing' ? 'selected' : '' ?>>Wedding Video Editing</option>
          <option value="Cinematic Video Editing" <?= $categoryFilter === 'Cinematic Video Editing' ? 'selected' : '' ?>>Cinematic Video Editing</option>
          <option value="Promotional Videos" <?= $categoryFilter === 'Promotional Videos' ? 'selected' : '' ?>>Promotional Videos</option>
          <option value="Music Videos" <?= $categoryFilter === 'Music Videos' ? 'selected' : '' ?>>Music Videos</option>
          <option value="Documentary Editing" <?= $categoryFilter === 'Documentary Editing' ? 'selected' : '' ?>>Documentary Editing</option>
          <option value="Short Film Editing" <?= $categoryFilter === 'Short Film Editing' ? 'selected' : '' ?>>Short Film Editing</option>
          <option value="Motion Graphics" <?= $categoryFilter === 'Motion Graphics' ? 'selected' : '' ?>>Motion Graphics</option>
          <option value="Corporate Videos" <?= $categoryFilter === 'Corporate Videos' ? 'selected' : '' ?>>Corporate Videos</option>
        </select>
      </div>

      <div class="flex items-center gap-1.5 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">
        <span class="text-[11px] text-slate-400">Priority:</span>
        <select name="priority" onchange="this.form.submit()" class="bg-transparent text-slate-200 text-xs focus:outline-none font-medium cursor-pointer">
          <option value="ALL">All Priorities</option>
          <option value="LOW" <?= $priorityFilter === 'LOW' ? 'selected' : '' ?>>Low</option>
          <option value="MEDIUM" <?= $priorityFilter === 'MEDIUM' ? 'selected' : '' ?>>Medium</option>
          <option value="HIGH" <?= $priorityFilter === 'HIGH' ? 'selected' : '' ?>>High</option>
          <option value="URGENT" <?= $priorityFilter === 'URGENT' ? 'selected' : '' ?>>Urgent</option>
        </select>
      </div>

      <?php if ($search || $categoryFilter !== 'ALL' || $priorityFilter !== 'ALL'): ?>
        <a href="projects.php" class="text-xs text-sky-400 hover:underline">Reset</a>
      <?php endif; ?>
    </form>

    <div class="text-xs text-slate-400 font-mono">
      Total: <strong class="text-white"><?= count($projects) ?></strong> Projects
    </div>
  </div>

  <!-- Projects Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($projects as $p): 
      $pClass = 'priority-' . strtolower($p['priority']);
      $isOverdue = (strtotime($p['deadline']) < strtotime(date('Y-m-d')) && !in_array($p['current_status'], ['COMPLETED', 'APPROVED']));
    ?>
      <div class="p-5 rounded-2xl bg-[#0b1222] border border-slate-800 hover:border-blue-500/40 transition-all shadow-xl space-y-4 flex flex-col justify-between group">
        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-blue-500/20 text-sky-300 border border-blue-500/30">
              <?= $p['project_id'] ?>
            </span>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider <?= $pClass ?>">
              <?= $p['priority'] ?>
            </span>
          </div>

          <h3 class="font-bold text-sm text-white group-hover:text-sky-300 transition-colors line-clamp-1">
            <?= htmlspecialchars($p['name']) ?>
          </h3>

          <div class="text-xs text-slate-400 flex items-center justify-between">
            <span>Client: <strong class="text-slate-200"><?= htmlspecialchars($p['client_name']) ?></strong></span>
            <span class="font-mono text-sky-400 flex items-center gap-1">
              <i class="fa-regular fa-clock"></i> <?= htmlspecialchars($p['video_duration']) ?>
            </span>
          </div>

          <div class="text-[10px] text-slate-500 line-clamp-2 leading-relaxed">
            <?= htmlspecialchars($p['description'] ?: 'Video editing project in progress.') ?>
          </div>
        </div>

        <div class="space-y-3 pt-3 border-t border-slate-800/80">
          <div>
            <div class="flex items-center justify-between text-[10px] mb-1">
              <span class="text-slate-400 font-medium">Progress</span>
              <span class="font-mono font-bold text-sky-400"><?= $p['progress_percentage'] ?>%</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
              <div class="h-full bg-gradient-to-r from-blue-500 to-sky-400 rounded-full" style="width: <?= $p['progress_percentage'] ?>%;"></div>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2 text-[10px] text-slate-400">
            <div class="flex items-center gap-1.5 truncate <?= $isOverdue ? 'text-red-400 font-bold' : '' ?>">
              <i class="fa-regular fa-calendar text-slate-500"></i>
              <span>Due <?= date('M j, Y', strtotime($p['deadline'])) ?></span>
            </div>
            <div class="flex items-center gap-1.5 truncate justify-end">
              <i class="fa-solid fa-user-check text-sky-400"></i>
              <span class="truncate text-slate-300"><?= htmlspecialchars($p['editor_name'] ?: 'Unassigned') ?></span>
            </div>
          </div>

          <div class="flex items-center justify-between pt-2 border-t border-slate-800/80">
            <a href="kanban.php?project_id=<?= $p['id'] ?>" class="text-xs text-sky-400 hover:text-sky-300 font-medium flex items-center gap-1">
              <span>View Tasks (<?= $p['task_count'] ?>)</span>
              <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>

            <div class="flex items-center gap-2">
              <?php if (!empty($p['reference_video'])): ?>
                <a href="<?= htmlspecialchars($p['reference_video']) ?>" target="_blank" class="p-1 rounded text-slate-400 hover:text-sky-400" title="Reference Video">
                  <i class="fa-solid fa-play"></i>
                </a>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <button onclick="deleteProject(<?= $p['id'] ?>)" class="p-1 rounded text-slate-400 hover:text-red-400" title="Delete Project">
                  <i class="fa-solid fa-trash-can"></i>
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
  function deleteProject(id) {
    if (!confirm('Permanently delete this video project and its tasks?')) return;
    const fd = new FormData();
    fd.append('project_id', id);

    fetch('api.php?action=delete_project', {
      method: 'POST',
      body: fd
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        window.location.reload();
      } else {
        alert('Failed: ' + data.error);
      }
    });
  }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
