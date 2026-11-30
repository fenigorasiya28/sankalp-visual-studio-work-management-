
<?php
require_once __DIR__ . '/config/db.php';

$currentUser = get_current_user_profile();

// Fetch review tasks
$sql = "SELECT t.*, p.name as project_name, p.client_name,
u.name as editor_name
FROM tasks t
JOIN projects p ON t.project_id = p.id
LEFT JOIN users u ON t.assigned_editor_id = u.id
WHERE t.status IN (
'INTERNAL_REVIEW',
'CLIENT_REVIEW',
'REVISION_REQUIRED',
'APPROVED',
'IN_PROGRESS'
)
ORDER BY t.updated_at DESC";

$reviewTasks = $pdo->query($sql)->fetchAll();

// Selected task
$selectedId = intval($_GET['taskId'] ?? ($reviewTasks[0]['id'] ?? 0));

$currentTask = null;

foreach ($reviewTasks as $t) {
    if ($t['id'] == $selectedId) {
        $currentTask = $t;
        break;
    }
}

if (!$currentTask && !empty($reviewTasks)) {
    $currentTask = $reviewTasks[0];
}

// Fetch revisions
$revisions = [];

if ($currentTask) {
    $rStmt = $pdo->prepare("
        SELECT r.*, u.name as requester_name
        FROM revisions r
        LEFT JOIN users u ON r.requested_by_id = u.id
        WHERE r.task_id = ?
        ORDER BY r.version_number DESC
    ");

    $rStmt->execute([$currentTask['id']]);
    $revisions = $rStmt->fetchAll();
}

// FORCE LOCAL VIDEO PATH
$videoSource = '/work%20management/13139569_3840_2160_25fps.mp4';

include __DIR__ . '/includes/header.php';
?>

<div class="p-6 md:p-8 space-y-6">

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">

        <div>
            <span class="text-purple-300 text-xs font-bold">
                DEDICATED REVIEW SUITE
            </span>

            <h1 class="text-2xl font-black text-white">
                Video Review & Revision Module
            </h1>

            <p class="text-xs text-slate-400">
                Stream preview cuts • Mark timecode critique • Approved / Revision Required
            </p>
        </div>

        <div class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs text-white">
            <?= count($reviewTasks) ?> Videos in Review Queue
        </div>

    </div>


    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- LEFT SIDEBAR -->
        <div class="lg:col-span-3 space-y-3">

            <h3 class="text-xs font-bold text-white">
                Review Queue
            </h3>

            <div class="space-y-2 max-h-[75vh] overflow-y-auto">

                <?php foreach ($reviewTasks as $t):

                    $isActive = ($currentTask && $currentTask['id'] == $t['id']);

                    $itemTitle = $t['title'] ?? $t['task_name'] ?? 'Task';

                    $software = $t['software'] ?? $t['editing_software'] ?? 'Premiere Pro';

                ?>

                <a href="reviews.php?taskId=<?= (int)$t['id'] ?>"
                   class="block p-3 rounded-xl border <?= $isActive ? 'bg-blue-950/40 border-blue-500 text-white' : 'bg-[#0b1222] border-slate-800 text-slate-300' ?>">

                    <div class="flex justify-between text-[10px] mb-2">

                        <span class="text-sky-400">
                            <?= htmlspecialchars($t['task_code'] ?? '') ?>
                        </span>

                        <span>
                            <?= htmlspecialchars($t['status']) ?>
                        </span>

                    </div>

                    <h4 class="text-xs font-bold">
                        <?= htmlspecialchars($itemTitle) ?>
                    </h4>

                    <div class="flex justify-between text-[10px] text-slate-400 mt-2">

                        <span>
                            <?= htmlspecialchars($t['project_name']) ?>
                        </span>

                        <span>
                            <?= htmlspecialchars($software) ?>
                        </span>

                    </div>

                </a>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- CENTER VIDEO SECTION -->
        <div class="lg:col-span-6 space-y-4">

            <?php if ($currentTask): ?>

            <!-- VIDEO PLAYER -->
            <div class="rounded-2xl overflow-hidden bg-black border border-slate-800 shadow-2xl">

                <video
                    id="reviewPlayer"
                    controls
                    playsinline
                    preload="metadata"
                    class="w-full aspect-video object-contain bg-black">

                    <source
                        src="<?= htmlspecialchars($videoSource) ?>"
                        type="video/mp4">

                    Your browser does not support HTML5 video.

                </video>

                <div id="videoError"
                     class="hidden p-3 text-center text-red-400 text-xs">
                    Video load failed. Please check your MP4 file path.
                </div>

            </div>


            <!-- VIDEO MARKER -->
            <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800 space-y-3">

                <div class="flex justify-between items-center text-xs">

                    <span class="text-white font-bold">
                        Current Playhead:
                    </span>

                    <span id="playheadTime"
                          class="text-sky-400 font-mono">
                        00:00
                    </span>

                </div>

                <div class="flex gap-2">

                    <input
                        type="text"
                        id="newMarkerNote"
                        placeholder="Enter video feedback..."
                        class="flex-1 bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">

                    <button
                        type="button"
                        onclick="addTimestampMarker()"
                        class="px-4 py-2 rounded-xl bg-purple-600 text-white text-xs font-bold">

                        + Add Marker

                    </button>

                </div>

            </div>


            <!-- TASK INFORMATION -->
            <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800 space-y-2">

                <h3 class="text-white font-bold">
                    <?= htmlspecialchars($currentTask['title'] ?? $currentTask['task_name'] ?? 'Task') ?>
                </h3>

                <p class="text-xs text-slate-400">
                    <?= htmlspecialchars($currentTask['description'] ?? 'Video timeline cut in progress.') ?>
                </p>

                <div class="flex flex-wrap gap-4 text-xs text-slate-400">

                    <span>
                        Project:
                        <?= htmlspecialchars($currentTask['project_name']) ?>
                    </span>

                    <span>
                        Editor:
                        <?= htmlspecialchars($currentTask['editor_name'] ?: 'Unassigned') ?>
                    </span>

                </div>

            </div>

            <?php else: ?>

            <div class="p-8 text-center text-white bg-slate-900 rounded-xl">
                No Review Tasks Found
            </div>

            <?php endif; ?>

        </div>


        <!-- RIGHT SIDEBAR -->
        <div class="lg:col-span-3 space-y-4">

            <!-- TIMESTAMP NOTES -->
            <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800">

                <h4 class="text-white text-xs font-bold mb-3">
                    Timestamp Notes (<span id="markerCount">0</span>)
                </h4>

                <div id="markersList" class="space-y-2">

                    <p class="text-xs text-slate-500 text-center">
                        No timestamp notes added yet.
                    </p>

                </div>

            </div>


            <!-- REVIEW ACTIONS -->
            <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800 space-y-3">

                <h4 class="text-white text-xs font-bold">
                    Review Verdict & Actions
                </h4>

                <label class="text-xs text-slate-300">
                    Overall Critique / Summary
                </label>

                <textarea
                    id="overallFeedback"
                    rows="4"
                    placeholder="Enter feedback..."
                    class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-xs text-white"></textarea>


                <label class="text-xs text-slate-300">
                    Final Deliverable Video Link
                </label>

                <input
                    type="url"
                    id="finalVideoUrl"
                    value="<?= htmlspecialchars($currentTask['final_video_url'] ?? $currentTask['final_video_link'] ?? '') ?>"
                    placeholder="Enter video link"
                    class="w-full bg-slate-900 border border-slate-700 rounded-xl p-2 text-xs text-white">


                <button
                    onclick="submitReview('APPROVED')"
                    class="w-full py-3 rounded-xl bg-emerald-600 text-white font-bold text-xs">

                    ✓ Mark Video as Approved

                </button>


                <button
                    onclick="submitReview('REVISION_REQUESTED')"
                    class="w-full py-3 rounded-xl bg-red-600 text-white font-bold text-xs">

                    ↻ Send Back for Revision

                </button>

            </div>


            <!-- REVISION HISTORY -->
            <?php if (!empty($revisions)): ?>

            <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800">

                <h4 class="text-white font-bold text-xs mb-3">
                    Revision Logs
                </h4>

                <?php foreach ($revisions as $rev): ?>

                <div class="p-3 bg-slate-900 rounded-xl mb-2">

                    <div class="flex justify-between text-xs">

                        <span class="text-red-400">
                            v<?= (int)$rev['version_number'] ?>
                        </span>

                        <span class="text-slate-500">
                            <?= date('M j', strtotime($rev['created_at'])) ?>
                        </span>

                    </div>

                    <p class="text-xs text-slate-300 mt-2">
                        <?= htmlspecialchars($rev['instructions'] ?? $rev['feedback'] ?? $rev['notes'] ?? '') ?>
                    </p>

                </div>

                <?php endforeach; ?>

            </div>

            <?php endif; ?>

        </div>

    </div>

</div>


<script>

const player = document.getElementById('reviewPlayer');

let currentMarkers = [];


// VIDEO TIME UPDATE
if (player) {

    player.addEventListener('timeupdate', function() {

        let mins = Math.floor(player.currentTime / 60);

        let secs = Math.floor(player.currentTime % 60);

        document.getElementById('playheadTime').innerText =
            String(mins).padStart(2, '0') + ':' +
            String(secs).padStart(2, '0');

    });


    // VIDEO ERROR
    player.addEventListener('error', function() {

        document.getElementById('videoError').classList.remove('hidden');

        console.error('Video loading error:', player.error);

    });

}


// ADD MARKER
function addTimestampMarker() {

    const noteInput = document.getElementById('newMarkerNote');

    const note = noteInput.value.trim();

    if (!note) {

        alert('Please enter a note.');

        return;

    }

    const seconds = player.currentTime;

    const mins = Math.floor(seconds / 60);

    const secs = Math.floor(seconds % 60);

    const time =
        String(mins).padStart(2, '0') + ':' +
        String(secs).padStart(2, '0');

    currentMarkers.push({
        time: time,
        seconds: seconds,
        note: note
    });

    noteInput.value = '';

    renderMarkers();

}


// RENDER MARKERS
function renderMarkers() {

    const container = document.getElementById('markersList');

    document.getElementById('markerCount').innerText =
        currentMarkers.length;

    container.innerHTML = '';

    currentMarkers.forEach((m, index) => {

        const item = document.createElement('div');

        item.className =
            'p-3 bg-slate-900 border border-slate-700 rounded-xl flex justify-between gap-2';

        const content = document.createElement('div');

        content.className = 'flex-1 cursor-pointer';

        const time = document.createElement('span');

        time.className = 'text-sky-400 text-xs font-bold';

        time.textContent = '▶ ' + m.time;

        const note = document.createElement('p');

        note.className = 'text-slate-300 text-xs mt-1';

        note.textContent = m.note;

        content.appendChild(time);

        content.appendChild(note);

        content.onclick = () => seekPlayer(m.seconds);

        const del = document.createElement('button');

        del.type = 'button';

        del.className = 'text-red-400';

        del.textContent = '✕';

        del.onclick = () => {

            currentMarkers.splice(index, 1);

            renderMarkers();

        };

        item.appendChild(content);

        item.appendChild(del);

        container.appendChild(item);

    });

}


// SEEK VIDEO
function seekPlayer(seconds) {

    player.currentTime = seconds;

    player.play();

}


// SUBMIT REVIEW
function submitReview(status) {

    const taskId = <?= $currentTask ? (int)$currentTask['id'] : 0 ?>;

    if (!taskId) {

        alert('No task selected');

        return;

    }

    const fd = new FormData();

    fd.append('task_id', taskId);

    fd.append('review_status', status);

    fd.append(
        'overall_feedback',
        document.getElementById('overallFeedback').value.trim()
    );

    fd.append(
        'final_video_url',
        document.getElementById('finalVideoUrl').value.trim()
    );

    fd.append(
        'timestamp_markers',
        JSON.stringify(currentMarkers)
    );

    fetch('api.php?action=submit_review', {
        method: 'POST',
        body: fd
    })

    .then(res => res.json())

    .then(data => {

        if (data.success) {

            alert(status === 'APPROVED'
                ? 'Video Approved Successfully!'
                : 'Revision Requested Successfully!');

            window.location.reload();

        } else {

            alert('Error: ' + data.error);

        }

    })

    .catch(error => {

        console.error(error);

        alert('Something went wrong!');

    });

}

</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
