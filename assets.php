
<?php
require_once __DIR__ . '/config/db.php';

$currentUser = get_current_user_profile();
$isAdmin = (($currentUser['role'] ?? '') === 'ADMIN');

$search = trim($_GET['search'] ?? '');
$categoryFilter = $_GET['category'] ?? 'ALL';
$dateFilter = $_GET['date'] ?? 'ALL';

/*
|--------------------------------------------------------------------------
| TWO DIFFERENT LOCAL VIDEOS
|--------------------------------------------------------------------------
| Both files must be inside this PHP project's main folder.
*/

$localVideos = [
    [
        'name' => 'Professional Editing Video 1',
        'file' => 'video1.mp4',
        'category' => 'Video Editing'
    ],
    [
        'name' => 'Professional Editing Video 2',
        'file' => 'video2.mp4',
        'category' => 'Video Effects'
    ]
];

/*
|--------------------------------------------------------------------------
| SOUND EFFECTS
|--------------------------------------------------------------------------
*/

$soundEffects = [
    [
        'name' => 'Cinematic Riser',
        'category' => 'Riser',
        'file' => 'riser.wav',
        'icon' => 'fa-arrow-trend-up'
    ],
    [
        'name' => 'Fast Whoosh',
        'category' => 'Whoosh',
        'file' => 'whoosh.wav',
        'icon' => 'fa-wind'
    ],
    [
        'name' => 'Deep Bass Hit',
        'category' => 'Bass Impact',
        'file' => 'bass.wav',
        'icon' => 'fa-volume-high'
    ],
    [
        'name' => 'Cinematic Boom',
        'category' => 'Impact',
        'file' => 'boom.wav',
        'icon' => 'fa-bomb'
    ],
    [
        'name' => 'Transition Swoosh',
        'category' => 'Swoosh',
        'file' => 'swoosh.wav',
        'icon' => 'fa-bolt'
    ]
];

/*
|--------------------------------------------------------------------------
| FETCH DATABASE VIDEO ASSETS
|--------------------------------------------------------------------------
*/

$sql = "SELECT
            a.*,
            p.name AS project_name,
            p.project_id AS project_code,
            u.name AS uploader_name
        FROM assets a
        LEFT JOIN projects p ON a.project_id = p.id
        LEFT JOIN users u ON a.uploaded_by_id = u.id
        WHERE (
            a.mime_type LIKE 'video/%'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.mp4'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.mov'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.webm'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.mkv'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.avi'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.m4v'
            OR LOWER(COALESCE(a.file_url, '')) LIKE '%.ogv'
        )";

$params = [];

if ($categoryFilter !== 'ALL') {
    $sql .= " AND (a.asset_type = ? OR a.mime_type LIKE ?)";
    $params[] = $categoryFilter;
    $params[] = "%$categoryFilter%";
}

if ($search !== '') {
    $sql .= " AND (
        a.name LIKE ?
        OR a.original_name LIKE ?
        OR a.codec_format LIKE ?
        OR a.file_path LIKE ?
        OR a.file_url LIKE ?
        OR p.name LIKE ?
    )";

    for ($i = 0; $i < 6; $i++) {
        $params[] = "%$search%";
    }
}

if ($dateFilter === 'TODAY') {
    $sql .= " AND DATE(a.created_at) = CURDATE()";
} elseif ($dateFilter === 'WEEK') {
    $sql .= " AND a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($dateFilter === 'MONTH') {
    $sql .= " AND a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$sql .= " ORDER BY a.id DESC LIMIT 5";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| PROJECTS
|--------------------------------------------------------------------------
*/

$projects = $pdo->query(
    "SELECT id, project_id, name FROM projects ORDER BY id DESC"
)->fetchAll();

/*
|--------------------------------------------------------------------------
| COUNTS
|--------------------------------------------------------------------------
*/

$totalCount = count($localVideos);
$videoCount = count($localVideos);
$lutCount = 0;

$audioCount = 0;

foreach ($soundEffects as $sound) {
    if (is_file(__DIR__ . '/' . $sound['file'])) {
        $audioCount++;
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
.video-library-card {
    background: #0c1428;
    border: 1px solid #1e3a65;
    border-radius: 18px;
    overflow: hidden;
    transition: all .25s ease;
    box-shadow: 0 10px 25px rgba(0,0,0,.18);
}

.video-library-card:hover {
    border-color: #2499e9;
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(14,165,233,.10);
}

.video-preview {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    background: #000;
    overflow: hidden;
}

.video-preview video {
    width: 100%;
    height: 100%;
    object-fit: contain;
    background: #000;
}

.video-format,
.video-size {
    position: absolute;
    top: 10px;
    z-index: 2;
    pointer-events: none;
    background: rgba(0,0,0,.8);
    padding: 5px 9px;
    border-radius: 7px;
    font-size: 10px;
    font-weight: 800;
}

.video-format {
    left: 10px;
    color: #7dd3fc;
}

.video-size {
    right: 10px;
    color: white;
}

.video-card-details {
    padding: 16px;
}

.video-card-category {
    color: #38bdf8;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.video-card-title {
    color: #f8fafc;
    font-size: 14px;
    font-weight: 800;
    margin-top: 7px;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.video-card-project {
    color: #94a3b8;
    font-size: 11px;
    margin-top: 5px;
}

.video-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #1e293b;
    padding-top: 12px;
    margin-top: 13px;
}

.video-card-actions {
    display: flex;
    align-items: center;
    gap: 13px;
}

.video-card-actions a,
.video-card-actions button {
    font-size: 14px;
    transition: .2s;
}

.video-card-actions a:hover,
.video-card-actions button:hover {
    transform: scale(1.15);
}

.sound-library-card {
    background: #0c1428;
    border: 1px solid #38265f;
    border-radius: 18px;
    overflow: hidden;
    padding: 20px;
    transition: all .25s ease;
    box-shadow: 0 10px 25px rgba(0,0,0,.18);
}

.sound-library-card:hover {
    border-color: #a855f7;
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(168,85,247,.12);
}

.sound-player {
    width: 100%;
    height: 42px;
}

.sound-player::-webkit-media-controls-panel {
    background: #e9d5ff;
}

@media(max-width:767px) {
    .video-library-grid,
    .sound-library-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

<div class="p-6 md:p-8 space-y-8">

    <!-- HEADER -->

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">

        <div>
            <span class="px-2.5 py-1 rounded-full bg-blue-500/20 text-sky-400 text-[10px] font-mono font-bold uppercase border border-blue-500/30">
                Studio Media Vault
            </span>

            <h1 class="text-2xl md:text-3xl font-extrabold text-white mt-3">
                Video Assets & Footage Library
            </h1>

            <p class="text-xs text-slate-400 mt-1">
                Professional video editing, footage, sound effects and media storage.
            </p>
        </div>

        <div class="flex items-center gap-3">

            <button
                type="button"
                onclick="location.reload()"
                class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 text-xs">

                <i class="fa-solid fa-rotate text-sky-400"></i>
                Refresh
            </button>

            <button
                type="button"
                onclick="openModal('uploadAssetModal')"
                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs">

                <i class="fa-solid fa-cloud-arrow-up"></i>
                Upload Asset
            </button>

        </div>
    </div>

    <!-- STATISTICS -->

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        <div class="p-4 rounded-2xl bg-[#0c1428] border border-[#1e2e54]">
            <div class="text-xs text-slate-400">Total Video Assets</div>
            <div class="text-2xl font-black text-white mt-1">
                <?= $totalCount ?>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0c1428] border border-[#1e2e54]">
            <div class="text-xs text-slate-400">Video Clips</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">
                <?= $videoCount ?>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0c1428] border border-[#1e2e54]">
            <div class="text-xs text-slate-400">LUT Presets</div>
            <div class="text-2xl font-black text-amber-400 mt-1">
                <?= $lutCount ?>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0c1428] border border-[#1e2e54]">
            <div class="text-xs text-slate-400">Audio / SFX</div>
            <div class="text-2xl font-black text-purple-400 mt-1">
                <?= $audioCount ?>
            </div>
        </div>

    </div>

    <!-- SEARCH AND FILTER -->

    <div class="p-4 rounded-2xl bg-[#0b1222] border border-slate-800">

        <form method="GET" class="flex flex-wrap gap-3" id="filterForm">

            <input
                type="text"
                name="search"
                value="<?= htmlspecialchars($search, ENT_QUOTES) ?>"
                placeholder="Search videos..."
                class="flex-1 min-w-[200px] bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">

            <select
                name="category"
                onchange="this.form.submit()"
                class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">

                <option value="ALL">All Categories</option>

                <?php
                $categories = [
                    'Raw Footage',
                    'B-Roll Clip',
                    'Final Render',
                    'Commercial Ad',
                    'YouTube Video',
                    'LUT Preset (.cube)',
                    'Audio SFX (.wav)',
                    'Motion Graphic (.mogrt)'
                ];

                foreach ($categories as $category):
                ?>
                    <option
                        value="<?= htmlspecialchars($category, ENT_QUOTES) ?>"
                        <?= $categoryFilter === $category ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select
                name="date"
                onchange="this.form.submit()"
                class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">

                <option value="ALL" <?= $dateFilter === 'ALL' ? 'selected' : '' ?>>All Time</option>
                <option value="TODAY" <?= $dateFilter === 'TODAY' ? 'selected' : '' ?>>Today</option>
                <option value="WEEK" <?= $dateFilter === 'WEEK' ? 'selected' : '' ?>>Last 7 Days</option>
                <option value="MONTH" <?= $dateFilter === 'MONTH' ? 'selected' : '' ?>>Last 30 Days</option>

            </select>

            <button class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs">
                Search
            </button>

        </form>
    </div>

    <!-- VIDEO LIBRARY -->

    <div class="space-y-5">

        <div class="flex items-center justify-between border-b border-slate-800 pb-3">

            <div>
                <span class="text-sky-400 text-[10px] font-bold uppercase tracking-widest">
                    Video Collection
                </span>

                <h2 class="text-xl font-extrabold text-white mt-1">
                    Video Assets
                </h2>
            </div>

            <span class="text-xs text-slate-400">
                2 Videos
            </span>

        </div>

        <div class="video-library-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

            <?php foreach ($localVideos as $index => $video):

                $videoPath = __DIR__ . '/' . $video['file'];
                $videoExists = is_file($videoPath);

                $videoSize = $videoExists
                    ? round(filesize($videoPath) / 1024 / 1024, 1) . ' MB'
                    : 'FILE NOT FOUND';

            ?>

                <div class="video-library-card">

                    <div class="video-preview">

                        <?php if ($videoExists): ?>

                            <video
                                class="asset-video"
                                controls
                                playsinline
                                preload="metadata"
                                muted
                                data-id="<?= $index + 1 ?>"
                                aria-label="<?= htmlspecialchars($video['name'], ENT_QUOTES) ?>">

                                <source
                                    src="<?= htmlspecialchars($video['file'], ENT_QUOTES) ?>"
                                    type="video/mp4">

                                Your browser does not support this video.

                            </video>

                        <?php else: ?>

                            <div class="w-full h-full flex flex-col items-center justify-center text-center p-4">

                                <i class="fa-solid fa-video-slash text-4xl text-red-400"></i>

                                <p class="text-red-400 text-xs mt-3 font-bold">
                                    Video file not found
                                </p>

                                <p class="text-slate-400 text-[10px] mt-2">
                                    <?= htmlspecialchars($video['file']) ?>
                                </p>

                            </div>

                        <?php endif; ?>

                        <span class="video-format">MP4</span>

                        <span class="video-size">
                            <?= htmlspecialchars($videoSize) ?>
                        </span>

                    </div>

                    <div class="video-card-details">

                        <div class="video-card-category">
                            <i class="fa-solid fa-tag mr-1"></i>
                            <?= htmlspecialchars($video['category']) ?>
                        </div>

                        <h3 class="video-card-title"
                            title="<?= htmlspecialchars($video['name'], ENT_QUOTES) ?>">
                            <?= htmlspecialchars($video['name']) ?>
                        </h3>

                        <p class="video-card-project">
                            Local Studio Video
                        </p>

                        <div class="video-card-footer">

                            <span class="text-[10px] text-slate-500">
                                Video <?= $index + 1 ?>
                            </span>

                            <div class="video-card-actions">

                                <span class="text-sky-400" title="Video">
                                    <i class="fa-solid fa-circle-play"></i>
                                </span>

                                <?php if ($videoExists): ?>

                                    <a
                                        href="<?= htmlspecialchars($video['file'], ENT_QUOTES) ?>"
                                        download
                                        class="text-slate-400 hover:text-emerald-400"
                                        title="Download">

                                        <i class="fa-solid fa-download"></i>
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- SOUND EFFECTS LIBRARY -->

    <div class="mt-10 space-y-5">

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-800 pb-4">

            <div>

                <span class="text-purple-400 text-[10px] font-bold uppercase tracking-widest">
                    Audio Collection
                </span>

                <h2 class="text-2xl font-extrabold text-white mt-2">
                    Sound Effects Library
                </h2>

                <p class="text-xs text-slate-400 mt-1">
                    Riser, Whoosh, Bass, Impact and Transition Sounds.
                </p>

            </div>

            <span class="px-4 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 text-purple-400 text-xs font-bold">
                <?= $audioCount ?> Sounds Available
            </span>

        </div>

        <div class="sound-library-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

            <?php foreach ($soundEffects as $index => $sound): ?>

                <div class="sound-library-card">

                    <div class="flex items-center gap-3 mb-5">

                        <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center">

                            <i class="fa-solid <?= htmlspecialchars($sound['icon']) ?> text-purple-400 text-xl"></i>

                        </div>

                        <div class="flex-1 min-w-0">

                            <h3 class="text-white font-bold text-sm">
                                <?= htmlspecialchars($sound['name']) ?>
                            </h3>

                            <p class="text-purple-400 text-xs mt-1">
                                <?= htmlspecialchars($sound['category']) ?>
                            </p>

                        </div>

                        <span class="text-slate-500 text-xs">
                            0<?= $index + 1 ?>
                        </span>

                    </div>

                    <?php if (is_file(__DIR__ . '/' . $sound['file'])): ?>

                        <audio class="sound-player" controls preload="metadata">
                            <source
                                src="<?= htmlspecialchars($sound['file'], ENT_QUOTES) ?>"
                                type="audio/wav">
                            Your browser does not support audio.
                        </audio>

                    <?php else: ?>

                        <div class="rounded-xl bg-slate-900 border border-dashed border-slate-700 p-3 text-center">

                            <p class="text-yellow-400 text-xs">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                Sound file not found
                            </p>

                            <p class="text-slate-500 text-[10px] mt-1">
                                <?= htmlspecialchars(basename($sound['file'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</div>

<!-- UPLOAD MODAL -->

<div
    id="uploadAssetModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80">

    <div class="bg-[#0c1428] border border-blue-500/30 w-full max-w-lg rounded-3xl p-6">

        <div class="flex justify-between mb-5">

            <h3 class="text-white font-bold">
                Upload Video / Audio
            </h3>

            <button type="button" onclick="closeModal('uploadAssetModal')" class="text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>

        <form id="assetUploadForm" class="space-y-4">

            <input
                type="file"
                id="videoFileInput"
                name="video_file"
                required
                accept="video/*,audio/*,.cube,.mogrt"
                class="w-full text-white text-xs">

            <input
                type="text"
                name="name"
                id="assetNameInput"
                placeholder="Asset Name"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

            <select
                name="category"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

                <option value="Raw Footage">Raw Footage</option>
                <option value="B-Roll Clip">B-Roll Clip</option>
                <option value="Final Render">Final Render</option>
                <option value="Commercial Ad">Commercial Ad</option>
                <option value="YouTube Video">YouTube Video</option>
                <option value="Audio SFX (.wav)">Audio SFX</option>
                <option value="LUT Preset (.cube)">LUT Preset</option>
                <option value="Motion Graphic (.mogrt)">Motion Graphic</option>

            </select>

            <select
                name="project_id"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

                <option value="">General Studio Asset</option>

                <?php foreach ($projects as $pr): ?>
                    <option value="<?= (int)$pr['id'] ?>">
                        <?= htmlspecialchars($pr['project_id'] . ' - ' . $pr['name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <input
                type="text"
                name="resolution"
                value="1920x1080"
                placeholder="Resolution"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

            <input
                type="text"
                name="codec_format"
                value="H.264 / AAC"
                placeholder="Codec"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

            <div id="uploadProgressContainer" class="hidden">

                <div class="flex justify-between text-xs text-white mb-2">
                    <span>Uploading...</span>
                    <span id="uploadPercentText">0%</span>
                </div>

                <div class="h-2 bg-slate-700 rounded-full overflow-hidden">
                    <div id="uploadProgressBar" class="h-full bg-blue-500 w-0"></div>
                </div>

            </div>

            <div class="flex justify-end gap-3">

                <button
                    type="button"
                    onclick="closeModal('uploadAssetModal')"
                    class="px-4 py-2 text-slate-400 text-xs">
                    Cancel
                </button>

                <button
                    type="submit"
                    id="submitUploadBtn"
                    class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold">
                    Upload File
                </button>

            </div>

        </form>

    </div>

</div>

<!-- RENAME MODAL -->

<div
    id="renameAssetModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80">

    <div class="bg-[#0c1428] border border-blue-500/30 w-full max-w-md rounded-2xl p-5">

        <h3 class="text-white font-bold mb-4">
            Rename Asset
        </h3>

        <form id="renameForm" class="space-y-3">

            <input type="hidden" id="renameAssetId" name="asset_id">

            <input
                type="text"
                id="renameAssetName"
                name="name"
                required
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

            <select
                id="renameAssetCategory"
                name="category"
                class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-white text-xs">

                <option value="Raw Footage">Raw Footage</option>
                <option value="B-Roll Clip">B-Roll Clip</option>
                <option value="Final Render">Final Render</option>
                <option value="Commercial Ad">Commercial Ad</option>
                <option value="YouTube Video">YouTube Video</option>
                <option value="Audio SFX (.wav)">Audio SFX</option>
                <option value="LUT Preset (.cube)">LUT Preset</option>
                <option value="Motion Graphic (.mogrt)">Motion Graphic</option>

            </select>

            <div class="flex justify-end gap-2">

                <button
                    type="button"
                    onclick="closeModal('renameAssetModal')"
                    class="text-slate-400 text-xs px-3 py-2">
                    Cancel
                </button>

                <button
                    type="submit"
                    class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-xl text-xs">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

<!-- JAVASCRIPT -->

<script>
(function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | VIDEO AND SOUND PLAYERS
    |--------------------------------------------------------------------------
    */

    const allVideos = document.querySelectorAll('.asset-video');
    const allSounds = document.querySelectorAll('.sound-player');

    allVideos.forEach(function (video) {

        video.addEventListener('play', function () {

            allVideos.forEach(function (otherVideo) {
                if (otherVideo !== video) {
                    otherVideo.pause();
                }
            });

            allSounds.forEach(function (sound) {
                sound.pause();
            });

        });

        video.addEventListener('error', function () {
            console.error('Video playback error:', video.currentSrc);
        });

    });

    allSounds.forEach(function (player) {

        player.addEventListener('play', function () {

            allSounds.forEach(function (otherSound) {
                if (otherSound !== player) {
                    otherSound.pause();
                }
            });

            allVideos.forEach(function (video) {
                video.pause();
            });

        });

    });

    /*
    |--------------------------------------------------------------------------
    | MODALS
    |--------------------------------------------------------------------------
    */

    window.openModal = function (id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
        }
    };

    window.closeModal = function (id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    /*
    |--------------------------------------------------------------------------
    | AUTO FILE NAME
    |--------------------------------------------------------------------------
    */

    const fileInput = document.getElementById('videoFileInput');
    const nameInput = document.getElementById('assetNameInput');

    if (fileInput) {

        fileInput.addEventListener('change', function () {

            if (
                this.files.length &&
                nameInput &&
                !nameInput.value.trim()
            ) {
                nameInput.value = this.files[0].name.replace(/\.[^/.]+$/, '');
            }

        });

    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD ASSET
    |--------------------------------------------------------------------------
    */

    const uploadForm = document.getElementById('assetUploadForm');

    if (uploadForm) {

        uploadForm.addEventListener('submit', function (e) {

            e.preventDefault();

            if (!fileInput.files.length) {
                alert('Please select a video or audio file.');
                return;
            }

            const formData = new FormData(uploadForm);
            const xhr = new XMLHttpRequest();

            const progressContainer = document.getElementById('uploadProgressContainer');
            const progressBar = document.getElementById('uploadProgressBar');
            const percentText = document.getElementById('uploadPercentText');
            const submitBtn = document.getElementById('submitUploadBtn');

            progressContainer.classList.remove('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading...';

            xhr.open('POST', 'api.php?action=upload_asset', true);

            xhr.upload.onprogress = function (e) {

                if (e.lengthComputable) {

                    const percent = Math.round((e.loaded / e.total) * 100);

                    progressBar.style.width = percent + '%';
                    percentText.textContent = percent + '%';

                }

            };

            xhr.onload = function () {

                submitBtn.disabled = false;
                submitBtn.textContent = 'Upload File';

                try {

                    const result = JSON.parse(xhr.responseText);

                    if (result.success) {
                        alert('Asset uploaded successfully!');
                        location.reload();
                    } else {
                        alert(result.error || 'Upload failed.');
                    }

                } catch (error) {

                    console.error(xhr.responseText);
                    alert('Server error. Check PHP upload settings.');

                }

            };

            xhr.onerror = function () {

                submitBtn.disabled = false;
                submitBtn.textContent = 'Upload File';

                alert('Network error during upload.');

            };

            xhr.send(formData);

        });

    }

    /*
    |--------------------------------------------------------------------------
    | RENAME ASSET
    |--------------------------------------------------------------------------
    */

    window.openRenameModal = function (id, name, category) {

        document.getElementById('renameAssetId').value = id;
        document.getElementById('renameAssetName').value = name;
        document.getElementById('renameAssetCategory').value = category;

        openModal('renameAssetModal');

    };

    const renameForm = document.getElementById('renameForm');

    if (renameForm) {

        renameForm.addEventListener('submit', function (e) {

            e.preventDefault();

            fetch('api.php?action=rename_asset', {
                method: 'POST',
                body: new FormData(renameForm)
            })

            .then(response => response.json())

            .then(data => {

                if (data.success) {
                    alert('Asset renamed successfully!');
                    location.reload();
                } else {
                    alert(data.error || 'Rename failed.');
                }

            })

            .catch(() => {
                alert('Server communication error.');
            });

        });

    }

    /*
    |--------------------------------------------------------------------------
    | DELETE ASSET
    |--------------------------------------------------------------------------
    */

    window.deleteAsset = function (id, name) {

        if (!confirm('Delete this asset: ' + name + '?')) {
            return;
        }

        const formData = new FormData();
        formData.append('asset_id', id);

        fetch('api.php?action=delete_asset', {
            method: 'POST',
            body: formData
        })

        .then(response => response.json())

        .then(data => {

            if (data.success) {
                alert('Asset deleted successfully!');
                location.reload();
            } else {
                alert(data.error || 'Delete failed.');
            }

        })

        .catch(() => {
            alert('Delete request failed.');
        });

    };

})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
