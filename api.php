<?php
/**
 * Sankalp Visual Studio - Unified Backend AJAX API Handler
 */
require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';
$currentUser = get_current_user_profile();

// Helper to format bytes into readable string
function formatBytes($bytes, $precision = 1) {
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

try {
    switch ($action) {
        // 1. Switch User Persona (Admin <-> Editor)
        case 'switch_user':
            $userId = (int)($_REQUEST['user_id'] ?? 1);
            $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, specialization FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();
            if ($targetUser) {
                $_SESSION['user_id'] = $targetUser['id'];
                $_SESSION['user_role'] = $targetUser['role'];
                $_SESSION['user_name'] = $targetUser['name'];
                $_SESSION['user_email'] = $targetUser['email'];
                $_SESSION['sankalp_user_id'] = $targetUser['id'];
                echo json_encode(['success' => true, 'user' => $targetUser]);
            } else {
                echo json_encode(['success' => false, 'error' => 'User not found']);
            }
            break;

        // 2. Drag & Drop Kanban Move Persistence
        case 'move_task':
        case 'move_card':
            $taskId = (int)($_POST['task_id'] ?? 0);
            $newStatus = trim($_POST['status'] ?? $_POST['target_column'] ?? '');
            $newOrder = (int)($_POST['order_index'] ?? 0);

            $validStatuses = [
                'PROJECT_REQUESTS', 'TO_DO', 'IN_PROGRESS', 
                'INTERNAL_REVIEW', 'CLIENT_REVIEW', 'REVISION_REQUIRED', 
                'APPROVED', 'COMPLETED'
            ];

            if (!$taskId || !in_array($newStatus, $validStatuses)) {
                echo json_encode(['success' => false, 'error' => 'Invalid task ID or status code']);
                exit;
            }

            // Update Task in Database
            $stmt = $pdo->prepare("UPDATE tasks SET status = ?, order_index = ? WHERE id = ?");
            $stmt->execute([$newStatus, $newOrder, $taskId]);

            // If task is completed or approved, update project progress
            $task = $pdo->query("SELECT project_id, task_code, task_name FROM tasks WHERE id = $taskId")->fetch();
            if ($task) {
                $projId = $task['project_id'];
                $totalTasks = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE project_id = $projId")->fetchColumn();
                $doneTasks = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE project_id = $projId AND status IN ('APPROVED', 'COMPLETED')")->fetchColumn();
                $progress = ($totalTasks > 0) ? round(($doneTasks / $totalTasks) * 100) : 50;

                $pdo->prepare("UPDATE projects SET progress_percentage = ? WHERE id = ?")->execute([$progress, $projId]);

                // Log Activity
                $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, ?, 'Task', ?, ?)")
                    ->execute([
                        $currentUser['id'],
                        "Moved {$task['task_code']} to {$newStatus}",
                        $taskId,
                        "Updated status of {$task['task_name']}"
                    ]);
            }

            echo json_encode(['success' => true, 'message' => 'Kanban card position synchronized']);
            break;

        // 3. Add Timecoded Video Feedback Review
        case 'add_review':
            $taskId = (int)($_POST['task_id'] ?? 0);
            $projectId = (int)($_POST['project_id'] ?? 0);
            $timecode = trim($_POST['timecode'] ?? '00:00');
            $comment = trim($_POST['comment'] ?? '');
            $feedbackType = trim($_POST['feedback_type'] ?? 'General');
            $videoVersion = trim($_POST['video_version'] ?? 'v1.0');
            $videoUrl = trim($_POST['video_url'] ?? 'uploads/videos/sample_drone_4k.mp4');

            $tcParts = explode(':', $timecode);
            $seconds = (count($tcParts) === 2) ? ((int)$tcParts[0] * 60 + (int)$tcParts[1]) : 0;

            if (empty($comment)) {
                echo json_encode(['success' => false, 'error' => 'Feedback comment cannot be empty']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO reviews (task_id, project_id, reviewer_id, video_version, video_url, timecode, timecode_seconds, feedback_type, comment, approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'CHANGES_REQUESTED')");
            $stmt->execute([$taskId, $projectId, $currentUser['id'], $videoVersion, $videoUrl, $timecode, $seconds, $feedbackType, $comment]);

            if ($taskId > 0) {
                $pdo->prepare("UPDATE tasks SET status = 'REVISION_REQUIRED' WHERE id = ?")->execute([$taskId]);
            }

            $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, 'Logged Timecoded Feedback', 'Review', ?, ?)")
                ->execute([$currentUser['id'], $taskId, "Feedback at {$timecode}: {$comment}"]);

            echo json_encode(['success' => true, 'message' => 'Timecoded feedback marker added']);
            break;

        // 4. One-Click Review Approval
        case 'approve_review':
            $reviewId = (int)($_POST['review_id'] ?? 0);
            $taskId = (int)($_POST['task_id'] ?? 0);

            if ($reviewId > 0) {
                $pdo->prepare("UPDATE reviews SET approval_status = 'APPROVED', is_resolved = 1 WHERE id = ?")->execute([$reviewId]);
            }
            if ($taskId > 0) {
                $pdo->prepare("UPDATE tasks SET status = 'APPROVED' WHERE id = ?")->execute([$taskId]);
            }

            $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, 'Approved Video Cut', 'Review', ?, 'Master cut approved')")
                ->execute([$currentUser['id'], $taskId]);

            echo json_encode(['success' => true, 'message' => 'Video version marked as APPROVED']);
            break;

        // 5. Submit Complete Review (from reviews.php)
        case 'submit_review':
            $taskId = (int)($_POST['task_id'] ?? 0);
            $reviewStatus = trim($_POST['review_status'] ?? 'CHANGES_REQUESTED');
            $overallFeedback = trim($_POST['overall_feedback'] ?? '');
            $finalVideoUrl = trim($_POST['final_video_url'] ?? '');
            $markersRaw = $_POST['timestamp_markers'] ?? '[]';
            $markers = json_decode($markersRaw, true) ?: [];

            if (!$taskId) {
                echo json_encode(['success' => false, 'error' => 'No task selected for review']);
                exit;
            }

            $task = $pdo->query("SELECT * FROM tasks WHERE id = $taskId")->fetch();
            if (!$task) {
                echo json_encode(['success' => false, 'error' => 'Task not found']);
                exit;
            }

            $newStatus = ($reviewStatus === 'APPROVED') ? 'APPROVED' : 'REVISION_REQUIRED';
            $updateSql = "UPDATE tasks SET status = ?";
            $updateParams = [$newStatus];

            if (!empty($finalVideoUrl)) {
                $updateSql .= ", final_video_url = ?";
                $updateParams[] = $finalVideoUrl;
            }
            $updateSql .= " WHERE id = ?";
            $updateParams[] = $taskId;

            $pdo->prepare($updateSql)->execute($updateParams);

            // Insert each marker into reviews
            foreach ($markers as $m) {
                $tc = $m['timecode'] ?? '00:00';
                $note = $m['comment'] ?? $m['note'] ?? '';
                $type = $m['type'] ?? 'General';
                $tcParts = explode(':', $tc);
                $secs = (count($tcParts) === 2) ? ((int)$tcParts[0] * 60 + (int)$tcParts[1]) : 0;

                if (!empty($note)) {
                    $pdo->prepare("INSERT INTO reviews (task_id, project_id, reviewer_id, video_version, video_url, timecode, timecode_seconds, feedback_type, comment, approval_status) VALUES (?, ?, ?, 'v1.1', ?, ?, ?, ?, ?, ?)")
                        ->execute([$taskId, $task['project_id'], $currentUser['id'], $task['preview_video_url'] ?: 'uploads/videos/sample_drone_4k.mp4', $tc, $secs, $type, $note, $reviewStatus]);
                }
            }

            // Log activity
            $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, ?, 'Review', ?, ?)")
                ->execute([$currentUser['id'], "Submitted Review ({$reviewStatus})", $taskId, $overallFeedback ?: "Review completed for {$task['task_code']}"]);

            echo json_encode(['success' => true, 'message' => "Review recorded. Status updated to {$newStatus}."]);
            break;

        // 6. Create New Task
        case 'create_task':
            $projectId = (int)($_POST['project_id'] ?? 0);
            $taskName = trim($_POST['task_name'] ?? ($_POST['title'] ?? ''));
            $editingType = trim($_POST['editing_type'] ?? 'Rough Cut Assembly');
            $software = trim($_POST['software'] ?? ($_POST['editing_software'] ?? 'Premiere Pro'));
            $priority = trim($_POST['priority'] ?? 'MEDIUM');
            $deadline = trim($_POST['deadline'] ?? date('Y-m-d', strtotime('+3 days')));
            $aspectRatio = trim($_POST['aspect_ratio'] ?? '16:9 (1080p)');
            $editorId = (int)($_POST['assigned_editor_id'] ?? $currentUser['id']);
            $status = trim($_POST['status'] ?? 'PROJECT_REQUESTS');
            $desc = trim($_POST['description'] ?? '');

            if (!$projectId || empty($taskName)) {
                echo json_encode(['success' => false, 'error' => 'Project and task name are required']);
                exit;
            }

            $taskCode = 'TSK-' . rand(200, 999);
            $stmt = $pdo->prepare("INSERT INTO tasks (task_code, title, project_id, task_name, description, editing_type, assigned_editor_id, software, editing_software, priority, deadline, aspect_ratio, status, preview_video_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'uploads/videos/sample_drone_4k.mp4')");
            $stmt->execute([$taskCode, $taskName, $projectId, $taskName, $desc, $editingType, $editorId, $software, $software, $priority, $deadline, $aspectRatio, $status]);

            echo json_encode(['success' => true, 'task_code' => $taskCode, 'message' => 'Video editing task created']);
            break;

        // 7. Delete Task
        case 'delete_task':
            $taskId = (int)($_POST['task_id'] ?? $_REQUEST['id'] ?? 0);
            if (!$taskId) {
                echo json_encode(['success' => false, 'error' => 'Task ID required']);
                exit;
            }
            $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$taskId]);
            echo json_encode(['success' => true, 'message' => 'Task deleted']);
            break;

        // 8. Create Project
        case 'create_project':
            $name = trim($_POST['name'] ?? '');
            $client = trim($_POST['client_name'] ?? '');
            $category = trim($_POST['category'] ?? 'Commercial Ads');
            $duration = trim($_POST['video_duration'] ?? '01:30');
            $deadline = trim($_POST['deadline'] ?? date('Y-m-d', strtotime('+7 days')));
            $priority = trim($_POST['priority'] ?? 'MEDIUM');
            $editorId = !empty($_POST['assigned_editor_id']) ? intval($_POST['assigned_editor_id']) : null;
            $desc = trim($_POST['description'] ?? '');
            $refVideo = trim($_POST['reference_video'] ?? '');

            if (empty($name) || empty($client)) {
                echo json_encode(['success' => false, 'error' => 'Project name and client name are required']);
                exit;
            }

            $projCode = 'PRJ-' . date('Y') . '-' . str_pad(rand(11, 999), 3, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO projects (project_id, name, client_name, category, video_duration, assigned_editor_id, start_date, deadline, priority, current_status, description, reference_video, progress_percentage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PROJECT_REQUESTS', ?, ?, 0)");
            $stmt->execute([$projCode, $name, $client, $category, $duration, $editorId, date('Y-m-d'), $deadline, $priority, $desc, $refVideo]);

            echo json_encode(['success' => true, 'project_id' => $projCode, 'message' => 'Project created successfully']);
            break;

        // 9. Delete Project
        case 'delete_project':
            $projId = (int)($_POST['project_id'] ?? $_REQUEST['id'] ?? 0);
            if (!$projId) {
                echo json_encode(['success' => false, 'error' => 'Project ID required']);
                exit;
            }
            $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$projId]);
            echo json_encode(['success' => true, 'message' => 'Project and its tasks deleted']);
            break;

        // 10. REAL VIDEO ASSET UPLOAD
        case 'upload_asset':
            if (empty($_FILES['video_file']) || $_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
                $errCode = $_FILES['video_file']['error'] ?? 'NO_FILE';
                $errMap = [
                    UPLOAD_ERR_INI_SIZE => 'File exceeds PHP upload_max_filesize directive.',
                    UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form.',
                    UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
                    UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                    UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.'
                ];
                $msg = $errMap[$errCode] ?? 'File upload error (' . $errCode . ').';
                echo json_encode(['success' => false, 'error' => $msg]);
                exit;
            }

            $file = $_FILES['video_file'];
            $origName = $file['name'];
            $tmpPath = $file['tmp_name'];
            $fileSizeBytes = $file['size'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            // Allowed extensions for video & creative studio assets
            $allowedExts = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'cube', 'wav', 'mp3', 'mogrt'];
            if (!in_array($ext, $allowedExts)) {
                echo json_encode(['success' => false, 'error' => "Unsupported format (.$ext). Supported: MP4, MOV, AVI, MKV, WEBM, .cube, .wav, .mogrt"]);
                exit;
            }

            // Verify MIME type using Fileinfo
            $mime = 'video/' . $ext;
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detectedMime = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if ($detectedMime) {
                    $mime = $detectedMime;
                }
            }

            // Target directory
            $uploadDir = __DIR__ . '/uploads/videos/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            // Generate clean, collision-free unique filename
            $rawBase = pathinfo($origName, PATHINFO_FILENAME);
            $cleanBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rawBase);
            $uniqueFilename = time() . '_' . bin2hex(random_bytes(4)) . '_' . $cleanBase . '.' . $ext;
            $targetPath = $uploadDir . $uniqueFilename;

            if (!move_uploaded_file($tmpPath, $targetPath)) {
                echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file to destination directory']);
                exit;
            }

            // Relative URL for playback and database
            $relativeUrl = 'uploads/videos/' . $uniqueFilename;
            $formattedSize = formatBytes($fileSizeBytes);

            // Asset name & category
            $assetName = trim($_POST['name'] ?? '');
            if (empty($assetName)) {
                $assetName = ucwords(str_replace(['_', '-'], ' ', $rawBase));
            }
            $category = trim($_POST['category'] ?? 'Raw Footage');
            $projId = !empty($_POST['project_id']) ? intval($_POST['project_id']) : null;
            $resolution = trim($_POST['resolution'] ?? '1080p / 4K');
            $codec = trim($_POST['codec_format'] ?? strtoupper($ext));

            // Insert into assets table
            $stmt = $pdo->prepare("INSERT INTO assets (name, original_name, asset_type, file_url, file_path, file_size, mime_type, resolution, codec_format, uploaded_by_id, project_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $assetName,
                $origName,
                $category,
                $relativeUrl,
                $relativeUrl,
                $formattedSize,
                $mime,
                $resolution,
                $codec,
                $currentUser['id'],
                $projId
            ]);
            $newAssetId = $pdo->lastInsertId();

            // Log activity
            $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, 'Uploaded Video Asset', 'Asset', ?, ?)")
                ->execute([$currentUser['id'], $newAssetId, "Uploaded {$origName} ({$formattedSize})"]);

            echo json_encode([
                'success' => true,
                'asset_id' => $newAssetId,
                'file_url' => $relativeUrl,
                'file_size' => $formattedSize,
                'message' => 'Video asset uploaded successfully!'
            ]);
            break;

        // 11. Delete Asset (Safe DB + Local File deletion)
        case 'delete_asset':
            $assetId = (int)($_POST['asset_id'] ?? $_REQUEST['id'] ?? 0);
            if (!$assetId) {
                echo json_encode(['success' => false, 'error' => 'Asset ID required']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM assets WHERE id = ?");
            $stmt->execute([$assetId]);
            $asset = $stmt->fetch();

            if (!$asset) {
                echo json_encode(['success' => false, 'error' => 'Asset not found']);
                exit;
            }

            // Remove file from disk if stored locally inside uploads/
            $relPath = $asset['file_path'] ?: $asset['file_url'];
            if (!empty($relPath) && strpos($relPath, 'uploads/') !== false) {
                $fullPath = __DIR__ . '/' . ltrim($relPath, '/');
                if (file_exists($fullPath) && is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }

            // Delete database record
            $pdo->prepare("DELETE FROM assets WHERE id = ?")->execute([$assetId]);

            // Log activity
            $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_type, target_id, details) VALUES (?, 'Deleted Asset', 'Asset', ?, ?)")
                ->execute([$currentUser['id'], $assetId, "Deleted asset {$asset['name']}"]);

            echo json_encode(['success' => true, 'message' => 'Asset deleted successfully']);
            break;

        // 12. Rename Asset
        case 'rename_asset':
            $assetId = (int)($_POST['asset_id'] ?? 0);
            $newName = trim($_POST['name'] ?? '');
            $newCategory = trim($_POST['category'] ?? '');

            if (!$assetId || empty($newName)) {
                echo json_encode(['success' => false, 'error' => 'Asset ID and new name are required']);
                exit;
            }

            if (!empty($newCategory)) {
                $pdo->prepare("UPDATE assets SET name = ?, asset_type = ? WHERE id = ?")->execute([$newName, $newCategory, $assetId]);
            } else {
                $pdo->prepare("UPDATE assets SET name = ? WHERE id = ?")->execute([$newName, $assetId]);
            }

            echo json_encode(['success' => true, 'message' => 'Asset updated successfully']);
            break;

        // 13. Download Asset
        case 'download_asset':
            $assetId = (int)($_GET['id'] ?? 0);
            if (!$assetId) {
                die('Asset ID required');
            }
            $stmt = $pdo->prepare("SELECT * FROM assets WHERE id = ?");
            $stmt->execute([$assetId]);
            $asset = $stmt->fetch();
            if (!$asset) {
                die('Asset not found');
            }

            $relPath = $asset['file_path'] ?: $asset['file_url'];
            $fullPath = __DIR__ . '/' . ltrim($relPath, '/');

            if (file_exists($fullPath) && is_file($fullPath)) {
                header('Content-Description: File Transfer');
                header('Content-Type: ' . ($asset['mime_type'] ?: 'application/octet-stream'));
                header('Content-Disposition: attachment; filename="' . basename($asset['name'] . '.' . pathinfo($fullPath, PATHINFO_EXTENSION)) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($fullPath));
                readfile($fullPath);
                exit;
            } else {
                // If remote URL, redirect
                header('Location: ' . $asset['file_url']);
                exit;
            }
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
