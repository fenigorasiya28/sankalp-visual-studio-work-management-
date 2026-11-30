<?php
/**
 * Sankalp Visual Studio - Universal Modals Component
 * Included globally via includes/footer.php
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/db.php';
}

// Fetch active projects and team members for dropdowns
try {
    $modalProjects = $pdo->query("SELECT id, project_id, name, client_name FROM projects ORDER BY id DESC")->fetchAll();
    $modalUsers = $pdo->query("SELECT id, name, role, specialization FROM users ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    $modalProjects = [];
    $modalUsers = [];
}
?>

<!-- 1. CREATE VIDEO PROJECT MODAL -->
<div id="createProjectModal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm items-center justify-center p-4">
  <div class="bg-[#0b1222] border border-slate-700/80 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl flex flex-col">
    <div class="flex items-center justify-between p-5 border-b border-slate-800">
      <div>
        <h3 class="text-base font-black text-white flex items-center gap-2">
          <i class="fa-solid fa-film text-blue-500"></i> New Video Project
        </h3>
        <p class="text-xs text-slate-400 mt-0.5">Initialize a client video production pipeline</p>
      </div>
      <button type="button" onclick="closeModal('createProjectModal')" class="text-slate-400 hover:text-white text-xl p-1">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form id="globalCreateProjectForm" class="p-5 space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Project Title *</label>
          <input type="text" name="name" required placeholder="e.g. Nike Summer Ad Campaign Cut" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Client Name *</label>
          <input type="text" name="client_name" required placeholder="e.g. RedBull India" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Video Category *</label>
          <select name="category" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="YouTube Video Editing">YouTube Video Editing</option>
            <option value="Instagram Reels">Instagram Reels</option>
            <option value="Wedding Video Editing">Wedding Video Editing</option>
            <option value="Cinematic Video Editing">Cinematic Video Editing</option>
            <option value="Promotional Videos" selected>Promotional Videos</option>
            <option value="Music Videos">Music Videos</option>
            <option value="Documentary Editing">Documentary Editing</option>
            <option value="Short Film Editing">Short Film Editing</option>
            <option value="Motion Graphics">Motion Graphics</option>
            <option value="Corporate Videos">Corporate Videos</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Video Duration</label>
          <input type="text" name="video_duration" value="01:30" placeholder="e.g. 01:30" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white font-mono placeholder-slate-500 focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Delivery Deadline *</label>
          <input type="date" name="deadline" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Production Priority</label>
          <select name="priority" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="LOW">Low</option>
            <option value="MEDIUM" selected>Medium</option>
            <option value="HIGH">High</option>
            <option value="URGENT">Urgent</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Lead Video Editor</label>
          <select name="assigned_editor_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="">Unassigned</option>
            <?php foreach ($modalUsers as $u): ?>
              <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['specialization'] ?: $u['role']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Reference Video / Brief URL</label>
          <input type="text" name="reference_video" placeholder="https://youtube.com/... or Vimeo link" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Production Notes & Client Brief</label>
          <textarea name="description" rows="2" placeholder="Brief outline of cuts, grade profile, audio mixing, pacing..." class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500"></textarea>
        </div>
      </div>

      <div id="projectFormMessage" class="hidden rounded-xl p-3 text-xs"></div>

      <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
        <button type="button" onclick="closeModal('createProjectModal')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
        <button type="submit" id="createProjectSubmitBtn" class="flex items-center gap-1.5 px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30">
          <i class="fa-solid fa-plus"></i>
          <span>Create Project</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- 2. CREATE TASK MODAL -->
<?php if (basename($_SERVER['PHP_SELF'] ?? '') !== 'tasks.php'): ?>
<div id="createTaskModal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm items-center justify-center p-4">
  <div class="bg-[#0b1222] border border-slate-700/80 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl flex flex-col">
    <div class="flex items-center justify-between p-5 border-b border-slate-800">
      <div>
        <h3 class="text-base font-black text-white flex items-center gap-2">
          <i class="fa-solid fa-layer-group text-sky-400"></i> Create Video Task
        </h3>
        <p class="text-xs text-slate-400 mt-0.5">Assign editing milestone or sub-task to pipeline</p>
      </div>
      <button type="button" onclick="closeModal('createTaskModal')" class="text-slate-400 hover:text-white text-xl p-1">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form id="globalCreateTaskForm" class="p-5 space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Task Title *</label>
          <input type="text" name="title" required placeholder="e.g. Color Grading & Audio Normalization" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Parent Project *</label>
          <select name="project_id" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="">Select Video Project</option>
            <?php foreach ($modalProjects as $p): ?>
              <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['project_id']) ?> - <?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Editing Software *</label>
          <select name="software" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="Premiere Pro">Adobe Premiere Pro</option>
            <option value="DaVinci Resolve">DaVinci Resolve Studio</option>
            <option value="After Effects">Adobe After Effects</option>
            <option value="Final Cut Pro">Final Cut Pro</option>
            <option value="Cinema 4D / Blender">Cinema 4D / Blender</option>
            <option value="Audition">Adobe Audition</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Pipeline Stage (Status)</label>
          <select name="status" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="PROJECT_REQUESTS">Project Requests</option>
            <option value="TO_DO" selected>To Do</option>
            <option value="IN_PROGRESS">In Progress</option>
            <option value="INTERNAL_REVIEW">Internal Review</option>
            <option value="CLIENT_REVIEW">Client Review</option>
            <option value="REVISION_REQUIRED">Revision Required</option>
            <option value="APPROVED">Approved</option>
            <option value="COMPLETED">Completed</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Assigned Editor</label>
          <select name="assigned_editor_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <?php foreach ($modalUsers as $u): ?>
              <option value="<?= $u['id'] ?>" <?= ($u['name'] === 'Feni Gorasiya') ? 'selected' : '' ?>>
                <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['specialization'] ?: $u['role']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Priority</label>
          <select name="priority" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="LOW">Low</option>
            <option value="MEDIUM" selected>Medium</option>
            <option value="HIGH">High</option>
            <option value="URGENT">Urgent</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Task Deadline *</label>
          <input type="date" name="deadline" required value="<?= date('Y-m-d', strtotime('+3 days')) ?>" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Aspect Ratio</label>
          <select name="aspect_ratio" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="16:9 (1080p)">16:9 (Standard 1080p / 4K)</option>
            <option value="9:16 (Vertical)">9:16 (Vertical Reels / TikTok / Shorts)</option>
            <option value="1:1 (Square)">1:1 (Square Feed Post)</option>
            <option value="4:5 (Portrait)">4:5 (Instagram Portrait)</option>
            <option value="2.39:1 (Cinematic)">2.39:1 (Anamorphic Cinema)</option>
          </select>
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Instructions & Technical Requirements</label>
          <textarea name="description" rows="2" placeholder="Specific LUTs, sound design cues, frame rate, cut notes..." class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500"></textarea>
        </div>
      </div>

      <div id="taskFormMessage" class="hidden rounded-xl p-3 text-xs"></div>

      <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
        <button type="button" onclick="closeModal('createTaskModal')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
        <button type="submit" id="createTaskSubmitBtn" class="flex items-center gap-1.5 px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30">
          <i class="fa-solid fa-plus"></i>
          <span>Create Task</span>
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- 3. TASK DETAILS MODAL -->
<div id="taskDetailsModal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm items-center justify-center p-4">
  <div class="bg-[#0b1222] border border-slate-700/80 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
    <div class="flex items-center justify-between p-5 border-b border-slate-800">
      <div class="flex items-center gap-2">
        <span class="task-code font-mono text-xs font-bold px-2 py-0.5 rounded bg-blue-500/20 text-sky-300 border border-blue-500/30">TSK-000</span>
        <span class="task-status text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700">IN PROGRESS</span>
      </div>
      <button type="button" onclick="closeModal('taskDetailsModal')" class="text-slate-400 hover:text-white text-xl p-1">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <div class="p-6 space-y-4">
      <div>
        <h4 class="task-title text-base font-bold text-white mb-1">Task Title</h4>
        <p class="task-desc text-xs text-slate-400 leading-relaxed">Task description goes here.</p>
      </div>

      <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-900/60 border border-slate-800 text-xs">
        <div>
          <span class="text-[10px] text-slate-500 block uppercase tracking-wider font-semibold">Assigned Editor</span>
          <span class="task-editor font-medium text-slate-200">Unassigned</span>
        </div>
        <div>
          <span class="text-[10px] text-slate-500 block uppercase tracking-wider font-semibold">Target Deadline</span>
          <span class="task-deadline font-mono font-medium text-amber-300">--</span>
        </div>
      </div>
    </div>

    <div class="p-4 bg-slate-900/40 border-t border-slate-800 flex items-center justify-between">
      <a href="kanban.php" class="text-xs text-sky-400 hover:underline flex items-center gap-1.5 font-medium">
        <i class="fa-solid fa-layer-group"></i> Open in Kanban Board
      </a>
      <button type="button" onclick="closeModal('taskDetailsModal')" class="px-4 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold">
        Close
      </button>
    </div>
  </div>
</div>

<script>
// Project Creation Form Handler
document.getElementById('globalCreateProjectForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const btn = document.getElementById('createProjectSubmitBtn');
  const msg = document.getElementById('projectFormMessage');
  const fd = new FormData(form);

  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Creating...';
  if (msg) msg.className = 'hidden';

  fetch('api.php?action=create_project', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (typeof showStudioToast === 'function') {
        showStudioToast('Project created successfully: ' + (data.project_id || ''));
      }
      closeModal('createProjectModal');
      setTimeout(() => window.location.reload(), 400);
    } else {
      if (msg) {
        msg.className = 'rounded-xl p-3 text-xs bg-red-950/80 text-red-200 border border-red-500/40';
        msg.textContent = data.error || 'Failed to create project';
      }
    }
  })
  .catch(err => {
    if (msg) {
      msg.className = 'rounded-xl p-3 text-xs bg-red-950/80 text-red-200 border border-red-500/40';
      msg.textContent = 'Server communication error';
    }
  })
  .finally(() => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-plus"></i> <span>Create Project</span>';
  });
});

// Task Creation Form Handler
document.getElementById('globalCreateTaskForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const btn = document.getElementById('createTaskSubmitBtn');
  const msg = document.getElementById('taskFormMessage');
  const fd = new FormData(form);
  fd.append('task_name', fd.get('title') || '');
  fd.append('editing_software', fd.get('software') || '');

  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Creating...';
  if (msg) msg.className = 'hidden';

  fetch('api.php?action=create_task', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (typeof showStudioToast === 'function') {
        showStudioToast('Task created: ' + (data.task_code || ''));
      }
      closeModal('createTaskModal');
      setTimeout(() => window.location.reload(), 400);
    } else {
      if (msg) {
        msg.className = 'rounded-xl p-3 text-xs bg-red-950/80 text-red-200 border border-red-500/40';
        msg.textContent = data.error || 'Failed to create task';
      }
    }
  })
  .catch(err => {
    if (msg) {
      msg.className = 'rounded-xl p-3 text-xs bg-red-950/80 text-red-200 border border-red-500/40';
      msg.textContent = 'Server communication error';
    }
  })
  .finally(() => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-plus"></i> <span>Create Task</span>';
  });
});
</script>
