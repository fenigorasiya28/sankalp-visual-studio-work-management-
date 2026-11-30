
<?php
require_once __DIR__ . '/config/db.php';

$currentUser = get_current_user_profile();

// FETCH PROJECTS FOR DROPDOWN
$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name ASC")->fetchAll();

// FETCH EDITORS FOR DROPDOWN
$editors = $pdo->query("SELECT id, name FROM users ORDER BY name ASC")->fetchAll();

// SEARCH AND FILTER
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'ALL';
$priorityFilter = $_GET['priority'] ?? 'ALL';

// FETCH TASKS
$sql = "SELECT t.*, p.name as project_name, p.client_name,
        u.name as editor_name,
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

if ($statusFilter !== 'ALL') {
    $sql .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter !== 'ALL') {
    $sql .= " AND t.priority = ?";
    $params[] = $priorityFilter;
}

$sql .= " ORDER BY t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$tasks = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">

    <!-- HEADER -->

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">

        <div>
            <h1 class="text-2xl font-black text-white">
                Video Editing Tasks
            </h1>

            <p class="text-xs text-slate-400 mt-0.5">
                Master table of timeline clips, color grades, and cuts across the studio.
            </p>
        </div>

        <!-- ADD TASK BUTTON -->

        <button
            type="button"
            onclick="openModal('createTaskModal')"
            class="flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs shadow-md">

            <i class="fa-solid fa-plus"></i>

            <span>Add Task</span>

        </button>

    </div>


    <!-- FILTERS -->

    <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800/80 flex flex-wrap items-center justify-between gap-3">

        <form method="GET" class="flex items-center gap-3 flex-wrap flex-1">

            <!-- SEARCH -->

            <div class="relative min-w-[220px]">

                <i class="fa-solid fa-magnifying-glass text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>

                <input
                    type="text"
                    name="search"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Search tasks..."
                    class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-8 pr-3 py-1.5 text-xs text-white">

            </div>


            <!-- STATUS FILTER -->

            <div class="flex items-center gap-1.5 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">

                <span class="text-slate-400">Status:</span>

                <select
                    name="status"
                    onchange="this.form.submit()"
                    class="bg-transparent text-slate-200 text-xs focus:outline-none">

                    <option value="ALL">All Statuses</option>

                    <?php
                    $statuses = [
                        'PROJECT_REQUESTS',
                        'TO_DO',
                        'IN_PROGRESS',
                        'INTERNAL_REVIEW',
                        'CLIENT_REVIEW',
                        'REVISION_REQUIRED',
                        'APPROVED',
                        'COMPLETED'
                    ];

                    foreach ($statuses as $status):
                    ?>

                    <option
                        value="<?= $status ?>"
                        <?= $statusFilter === $status ? 'selected' : '' ?>>

                        <?= htmlspecialchars(str_replace('_', ' ', $status)) ?>

                    </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- PRIORITY FILTER -->

            <div class="flex items-center gap-1.5 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs">

                <span class="text-slate-400">Priority:</span>

                <select
                    name="priority"
                    onchange="this.form.submit()"
                    class="bg-transparent text-slate-200 text-xs focus:outline-none">

                    <option value="ALL">All Priorities</option>

                    <?php foreach (['LOW','MEDIUM','HIGH','URGENT'] as $priority): ?>

                    <option
                        value="<?= $priority ?>"
                        <?= $priorityFilter === $priority ? 'selected' : '' ?>>

                        <?= $priority ?>

                    </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <?php if ($search || $statusFilter !== 'ALL' || $priorityFilter !== 'ALL'): ?>

                <a href="tasks.php" class="text-xs text-sky-400 hover:underline">
                    Reset
                </a>

            <?php endif; ?>

        </form>


        <div class="text-xs text-slate-400 font-mono">

            Total:
            <strong class="text-white"><?= count($tasks) ?></strong>
            Tasks

        </div>

    </div>


    <!-- TASK TABLE -->

    <div class="rounded-2xl bg-[#0b1222] border border-slate-800 shadow-xl overflow-hidden">

        <div class="overflow-x-auto">

            <table class="w-full text-left text-xs border-collapse">

                <thead>

                    <tr class="border-b border-slate-800 bg-slate-900/60 text-slate-400 font-mono text-[11px]">

                        <th class="py-3 px-4">CODE</th>

                        <th class="py-3 px-4">TASK TITLE & PROJECT</th>

                        <th class="py-3 px-4">SOFTWARE</th>

                        <th class="py-3 px-4">STATUS</th>

                        <th class="py-3 px-4">PRIORITY</th>

                        <th class="py-3 px-4">EDITOR</th>

                        <th class="py-3 px-4">DEADLINE</th>

                        <th class="py-3 px-4 text-right">ACTIVITY</th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-800/60">

                    <?php if (count($tasks) > 0): ?>

                    <?php foreach ($tasks as $task):

                        $isOverdue = (
                            !empty($task['deadline']) &&
                            strtotime($task['deadline']) < strtotime(date('Y-m-d')) &&
                            !in_array($task['status'], ['APPROVED', 'COMPLETED'])
                        );

                        $pClass = 'priority-' . strtolower($task['priority']);

                        $softwareName = $task['software'] ?? $task['editing_software'] ?? 'Premiere Pro';

                        $taskTitle = $task['title'] ?? $task['task_name'] ?? 'Task';

                        $swAbbr = 'Pr';
                        $swClass = 'badge-software-pr';

                        if (stripos($softwareName, 'After') !== false) {
                            $swAbbr = 'Ae';
                            $swClass = 'badge-software-ae';
                        }
                        else if (stripos($softwareName, 'DaVinci') !== false) {
                            $swAbbr = 'Dv';
                            $swClass = 'badge-software-dv';
                        }
                        else if (stripos($softwareName, 'Final') !== false) {
                            $swAbbr = 'Fc';
                            $swClass = 'badge-software-fc';
                        }
                        else if (stripos($softwareName, 'Blender') !== false) {
                            $swAbbr = 'Bl';
                            $swClass = 'badge-software-bl';
                        }

                    ?>

                    <tr
                        onclick='openTaskDetails(<?= json_encode($task, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'
                        class="hover:bg-slate-800/40 transition-colors cursor-pointer group">

                        <td class="py-3.5 px-4 font-mono font-bold text-sky-400 text-[11px]">

                            <?= htmlspecialchars($task['task_code'] ?? '') ?>

                        </td>


                        <td class="py-3.5 px-4 max-w-sm">

                            <div class="font-semibold text-slate-100 group-hover:text-sky-300 line-clamp-1">

                                <?= htmlspecialchars($taskTitle) ?>

                            </div>

                            <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1.5">

                                <i class="fa-solid fa-film text-sky-400"></i>

                                <span class="truncate">
                                    <?= htmlspecialchars($task['project_name']) ?>
                                </span>

                                <?php if (!empty($task['preview_video_url'])): ?>

                                    <span class="text-[9px] px-1 rounded bg-emerald-500/15 text-emerald-400">
                                        ▶ Video
                                    </span>

                                <?php endif; ?>

                            </div>

                        </td>


                        <td class="py-3.5 px-4">

                            <span class="text-[9px] px-2 py-0.5 rounded font-mono font-semibold <?= $swClass ?>">

                                <?= htmlspecialchars($softwareName) ?>

                            </span>

                        </td>


                        <td class="py-3.5 px-4">

                            <span class="text-[9px] px-2 py-0.5 rounded-full border border-slate-700 bg-slate-800 text-slate-300">

                                <?= htmlspecialchars(str_replace('_', ' ', $task['status'])) ?>

                            </span>

                        </td>


                        <td class="py-3.5 px-4">

                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase <?= $pClass ?>">

                                <?= htmlspecialchars($task['priority']) ?>

                            </span>

                        </td>


                        <td class="py-3.5 px-4 text-slate-300">

                            <?= htmlspecialchars($task['editor_name'] ?: 'Unassigned') ?>

                        </td>


                        <td class="py-3.5 px-4 font-mono <?= $isOverdue ? 'text-red-400 font-bold' : 'text-slate-300' ?>">

                            <?= !empty($task['deadline']) ? date('M j, Y', strtotime($task['deadline'])) : 'N/A' ?>

                        </td>


                        <td class="py-3.5 px-4 text-right">

                            <div class="flex items-center justify-end gap-2 text-[10px] text-slate-400">

                                <?php if ($task['comment_count'] > 0): ?>

                                    <span>
                                        <i class="fa-regular fa-comment text-sky-400"></i>
                                        <?= $task['comment_count'] ?>
                                    </span>

                                <?php endif; ?>


                                <?php if ($task['revision_count'] > 0): ?>

                                    <span class="text-red-400">
                                        <i class="fa-solid fa-rotate-left"></i>
                                        v<?= $task['revision_count'] ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                    <?php else: ?>

                    <tr>

                        <td colspan="8" class="text-center py-10 text-slate-400">

                            No tasks found.

                        </td>

                    </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ===================================== -->
<!-- CREATE TASK MODAL -->
<!-- ===================================== -->

<div
    id="createTaskModal"
    class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/80 p-4">

    <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-[#0b1222] border border-slate-700 rounded-2xl shadow-2xl">

        <!-- MODAL HEADER -->

        <div class="flex items-center justify-between p-5 border-b border-slate-800">

            <div>

                <h2 class="text-lg font-black text-white">
                    Create New Task
                </h2>

                <p class="text-xs text-slate-400 mt-1">
                    Add a new video editing task to your studio.
                </p>

            </div>

            <button
                type="button"
                onclick="closeModal('createTaskModal')"
                class="text-slate-400 hover:text-white text-xl">

                &times;

            </button>

        </div>


        <!-- CREATE TASK FORM -->

        <form id="createTaskForm" class="p-5 space-y-4">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- TASK TITLE -->

                <div class="md:col-span-2">

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Task Title *
                    </label>

                    <input
                        type="text"
                        name="title"
                        required
                        placeholder="Enter task title"
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-blue-500">

                </div>


                <!-- PROJECT -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Select Project *
                    </label>

                    <select
                        name="project_id"
                        required
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                        <option value="">Select Project</option>

                        <?php foreach ($projects as $project): ?>

                            <option value="<?= (int)$project['id'] ?>">

                                <?= htmlspecialchars($project['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- SOFTWARE -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Editing Software *
                    </label>

                    <select
                        name="software"
                        required
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                        <option value="Premiere Pro">Premiere Pro</option>

                        <option value="DaVinci Resolve">DaVinci Resolve</option>

                        <option value="After Effects">After Effects</option>

                        <option value="Final Cut Pro">Final Cut Pro</option>

                        <option value="Blender">Blender</option>

                    </select>

                </div>


                <!-- PRIORITY -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Priority *
                    </label>

                    <select
                        name="priority"
                        required
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                        <option value="LOW">Low</option>

                        <option value="MEDIUM" selected>Medium</option>

                        <option value="HIGH">High</option>

                        <option value="URGENT">Urgent</option>

                    </select>

                </div>


                <!-- STATUS -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Status *
                    </label>

                    <select
                        name="status"
                        required
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                        <option value="TO_DO">To Do</option>

                        <option value="IN_PROGRESS">In Progress</option>

                        <option value="INTERNAL_REVIEW">Internal Review</option>

                        <option value="CLIENT_REVIEW">Client Review</option>

                    </select>

                </div>


                <!-- EDITOR -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Assign Editor
                    </label>

                    <select
                        name="assigned_editor_id"
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                        <option value="">Unassigned</option>

                        <?php foreach ($editors as $editor): ?>

                            <option value="<?= (int)$editor['id'] ?>">

                                <?= htmlspecialchars($editor['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- DEADLINE -->

                <div>

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Deadline *
                    </label>

                    <input
                        type="date"
                        name="deadline"
                        required
                        min="<?= date('Y-m-d') ?>"
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white">

                </div>


                <!-- DESCRIPTION -->

                <div class="md:col-span-2">

                    <label class="block text-xs font-semibold text-slate-300 mb-2">
                        Task Description
                    </label>

                    <textarea
                        name="description"
                        rows="4"
                        placeholder="Enter task details..."
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-white focus:outline-none focus:border-blue-500 resize-none"></textarea>

                </div>

            </div>


            <!-- ERROR MESSAGE -->

            <div
                id="taskFormMessage"
                class="hidden rounded-xl p-3 text-xs">
            </div>


            <!-- BUTTONS -->

            <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">

                <button
                    type="button"
                    onclick="closeModal('createTaskModal')"
                    class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold">

                    Cancel

                </button>


                <button
                    type="submit"
                    id="createTaskBtn"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">

                    <i class="fa-solid fa-plus mr-1"></i>

                    Create Task

                </button>

            </div>

        </form>

    </div>

</div>


<!-- JAVASCRIPT -->

<script>

// OPEN MODAL
function openModal(modalId) {

    const modal = document.getElementById(modalId);

    if (modal) {

        modal.classList.remove('hidden');

        modal.classList.add('flex');

    }

}


// CLOSE MODAL
function closeModal(modalId) {

    const modal = document.getElementById(modalId);

    if (modal) {

        modal.classList.add('hidden');

        modal.classList.remove('flex');

    }

}


// CLOSE ON BACKGROUND CLICK
document.getElementById('createTaskModal').addEventListener('click', function(e) {

    if (e.target === this) {

        closeModal('createTaskModal');

    }

});


// CREATE TASK FORM SUBMIT
document.getElementById('createTaskForm').addEventListener('submit', function(e) {

    e.preventDefault();

    const form = this;

    const submitBtn = document.getElementById('createTaskBtn');

    const message = document.getElementById('taskFormMessage');

    const formData = new FormData(form);

    // Send both common field names for compatibility
    formData.append('task_name', formData.get('title'));

    formData.append('editing_software', formData.get('software'));

    submitBtn.disabled = true;

    submitBtn.innerHTML = 'Creating...';

    message.classList.add('hidden');

    // SEND DATA TO API
    fetch('api.php?action=create_task', {

        method: 'POST',

        body: formData

    })

    .then(async response => {

        const text = await response.text();

        try {

            return JSON.parse(text);

        } catch (error) {

            throw new Error('Server returned an invalid response. Check api.php.');

        }

    })

    .then(data => {

        if (data.success) {

            message.innerText = 'Task created successfully!';

            message.className =
                'rounded-xl p-3 text-xs bg-emerald-500/10 text-emerald-400';

            message.classList.remove('hidden');

            alert('Task created successfully!');

            window.location.href = 'tasks.php';

        } else {

            throw new Error(data.error || 'Unable to create task.');

        }

    })

    .catch(error => {

        message.innerText = error.message;

        message.className =
            'rounded-xl p-3 text-xs bg-red-500/10 text-red-400';

        message.classList.remove('hidden');

    })

    .finally(() => {

        submitBtn.disabled = false;

        submitBtn.innerHTML = '<i class="fa-solid fa-plus mr-1"></i> Create Task';

    });

});

</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
