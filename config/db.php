<?php
/**
 * Sankalp Visual Studio – Database Connection & Auto-Setup
 * Supports MySQL (Default XAMPP) with seamless local SQLite fallback
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$mysql_host = getenv('DB_HOST') ?: '127.0.0.1';
$mysql_user = getenv('DB_USER') ?: 'root';
$mysql_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$mysql_db   = getenv('DB_NAME') ?: 'sankalp_db';
$mysql_port = getenv('DB_PORT') ?: '3306';

$pdo = null;
$db_driver = 'sqlite';

// 1. Attempt MySQL connection
try {
    try {
        $pdo = new PDO("mysql:host=$mysql_host;port=$mysql_port;dbname=$mysql_db;charset=utf8mb4", $mysql_user, $mysql_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        $db_driver = 'mysql';
    } catch (Exception $connEx) {
        // Fallback for fresh local setup: connect without dbname and create it
        $pdo = new PDO("mysql:host=$mysql_host;port=$mysql_port;charset=utf8mb4", $mysql_user, $mysql_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$mysql_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$mysql_db`");
        $db_driver = 'mysql';
    }

    // Verify if tables exist, if not run initialization from database.sql
    $stmt = $pdo->query("SHOW TABLES LIKE 'tasks'");
    if ($stmt->rowCount() === 0) {
        $sqlPath = __DIR__ . '/../database.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            $pdo->exec($sql);
        }
    }
} catch (Exception $e) {
    // 2. Fallback to SQLite (zero-config, works instantly without MySQL daemon)
    // On Vercel / Serverless, deployment root is read-only, so use system temp directory (/tmp)
    $isServerless = getenv('VERCEL') !== false || !@is_writable(__DIR__ . '/..');
    $dbDir = $isServerless ? sys_get_temp_dir() : (__DIR__ . '/../data');
    if (!is_dir($dbDir)) {
        @mkdir($dbDir, 0777, true);
    }
    $sqliteFile = $dbDir . '/sankalp.sqlite';
    $isNewDb = !file_exists($sqliteFile);

    try {
        $pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db_driver = 'sqlite';

        if ($isNewDb || filesize($sqliteFile) === 0) {
            init_sqlite_schema($pdo);
        }
    } catch (Exception $sqle) {
        die("Database initialization error: " . $sqle->getMessage());
    }
}

function init_sqlite_schema($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'EDITOR',
            avatar TEXT,
            specialization TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            client_name TEXT NOT NULL,
            category TEXT NOT NULL,
            video_duration TEXT NOT NULL,
            assigned_editor_id INTEGER,
            start_date DATE,
            deadline DATE NOT NULL,
            priority TEXT DEFAULT 'MEDIUM',
            current_status TEXT DEFAULT 'PROJECT_REQUESTS',
            description TEXT,
            reference_video TEXT,
            final_video_link TEXT,
            progress_percentage INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS kanban_columns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            order_index INTEGER DEFAULT 0,
            color TEXT DEFAULT '#3B82F6'
        );

        CREATE TABLE IF NOT EXISTS tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            task_code TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            project_id INTEGER NOT NULL,
            description TEXT,
            assigned_editor_id INTEGER,
            priority TEXT DEFAULT 'MEDIUM',
            start_date DATE,
            deadline DATE NOT NULL,
            status TEXT DEFAULT 'TO_DO',
            order_index INTEGER DEFAULT 0,
            editing_software TEXT DEFAULT 'Premiere Pro',
            raw_footage_url TEXT,
            video_reference TEXT,
            preview_video_url TEXT,
            final_video_url TEXT,
            revision_notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS comments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            task_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            content TEXT NOT NULL,
            timestamp_tag TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS attachments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            file_url TEXT NOT NULL,
            file_type TEXT DEFAULT 'video/mp4',
            file_size TEXT DEFAULT '50 MB',
            category TEXT DEFAULT 'RAW_FOOTAGE',
            project_id INTEGER,
            task_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS video_reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            task_id INTEGER NOT NULL,
            project_id INTEGER NOT NULL,
            reviewer_id INTEGER NOT NULL,
            status TEXT DEFAULT 'PENDING',
            overall_feedback TEXT,
            rating INTEGER DEFAULT 5,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS revisions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            review_id INTEGER,
            task_id INTEGER NOT NULL,
            version_number INTEGER DEFAULT 1,
            instructions TEXT NOT NULL,
            timestamp_markers TEXT,
            status TEXT DEFAULT 'OPEN',
            requested_by_id INTEGER NOT NULL,
            resolved_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER,
            task_id INTEGER,
            user_id INTEGER,
            action TEXT NOT NULL,
            details TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            link TEXT,
            type TEXT DEFAULT 'INFO',
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $cols = [
        ['PROJECT_REQUESTS', 'Project Requests', 0, '#94A3B8'],
        ['TO_DO', 'To Do', 1, '#60A5FA'],
        ['IN_PROGRESS', 'Video Editing In Progress', 2, '#F59E0B'],
        ['INTERNAL_REVIEW', 'Internal Review', 3, '#A855F7'],
        ['CLIENT_REVIEW', 'Client Review', 4, '#EC4899'],
        ['REVISION_REQUIRED', 'Revision Required', 5, '#EF4444'],
        ['APPROVED', 'Approved', 6, '#10B981'],
        ['COMPLETED', 'Completed', 7, '#06B6D4'],
    ];
    $stmt = $pdo->prepare("INSERT INTO kanban_columns (slug, title, order_index, color) VALUES (?, ?, ?, ?)");
    foreach ($cols as $c) {
        $stmt->execute($c);
    }

    $pass = password_hash('admin123', PASSWORD_BCRYPT);
    $editorPass = password_hash('editor123', PASSWORD_BCRYPT);

    $pdo->prepare("INSERT INTO users (name, email, password, role, avatar, specialization) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Nikunj Dudhat', 'sankalpvisualstudio@gmail.com', $pass, 'ADMIN', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80', 'Creative Director & Studio Head']);

    $pdo->prepare("INSERT INTO users (name, email, password, role, avatar, specialization) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Feni Gorasiya', 'rahul@sankalpstudio.com', $editorPass, 'EDITOR', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&auto=format&fit=crop&q=80', 'Lead Colorist & DaVinci Specialist']);

    $pdo->prepare("INSERT INTO users (name, email, password, role, avatar, specialization) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Priya Patel', 'priya@sankalpstudio.com', $editorPass, 'EDITOR', 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=150&auto=format&fit=crop&q=80', 'Motion Graphics & After Effects Artist']);

    $pdo->prepare("INSERT INTO users (name, email, password, role, avatar, specialization) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Rohit Deshmukh', 'rohit@sankalpstudio.com', $editorPass, 'EDITOR', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=150&auto=format&fit=crop&q=80', 'Cinematic Wedding & Story Editor']);

    $pStmt = $pdo->prepare("INSERT INTO projects (project_id, name, client_name, category, video_duration, assigned_editor_id, start_date, deadline, priority, current_status, description, reference_video, progress_percentage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $pStmt->execute(['SVS-PRJ-101', 'Neon Cyberpunk Brand Commercial', 'Apex Gear Global', 'Promotional Videos', '01:30', 3, date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('+3 days')), 'HIGH', 'IN_PROGRESS', 'Fast-paced commercial spot with dynamic motion graphics and sound design.', 'https://assets.mixkit.co/videos/preview/mixkit-futuristic-city-with-flying-cars-and-skyscrapers-42006-large.mp4', 65]);
    $pStmt->execute(['SVS-PRJ-102', 'Royal Udaipur Destination Wedding Film', 'Singhania Family', 'Wedding Video Editing', '18:45', 4, date('Y-m-d', strtotime('-14 days')), date('Y-m-d', strtotime('+2 days')), 'URGENT', 'INTERNAL_REVIEW', 'Full cinematic wedding highlight film shot in Udaipur palace.', 'https://assets.mixkit.co/videos/preview/mixkit-hands-of-a-bride-and-groom-holding-each-other-43285-large.mp4', 80]);
    $pStmt->execute(['SVS-PRJ-103', 'iPhone 16 Pro Max Camera Breakdown', 'TechVerse Media', 'YouTube Video Editing', '14:20', 2, date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('-1 day')), 'HIGH', 'REVISION_REQUIRED', 'Tech review with B-roll pop-ups and DaVinci color grading.', 'https://assets.mixkit.co/videos/preview/mixkit-hands-holding-a-smartphone-with-a-green-screen-40541-large.mp4', 75]);
    $pStmt->execute(['SVS-PRJ-104', 'Urban Echoes - Street Dance Music Video', 'Sony Music India Indie', 'Music Videos', '03:50', 2, date('Y-m-d', strtotime('-10 days')), date('Y-m-d', strtotime('+5 days')), 'MEDIUM', 'APPROVED', 'High-energy beat-synced music video with film grain overlays.', 'https://assets.mixkit.co/videos/preview/mixkit-young-man-dancing-hip-hop-under-a-bridge-42999-large.mp4', 95]);
    $pStmt->execute(['SVS-PRJ-105', 'FinTech 2.0 Explainer 3D Animation', 'NeoBank International', 'Corporate Videos', '02:15', 3, date('Y-m-d', strtotime('-3 days')), date('Y-m-d', strtotime('+6 days')), 'MEDIUM', 'CLIENT_REVIEW', 'Sleek SaaS product explainer with isometric vector animations.', 'https://assets.mixkit.co/videos/preview/mixkit-man-working-on-his-laptop-308-large.mp4', 70]);
    $pStmt->execute(['SVS-PRJ-106', 'Prestige Luxury Penthouse Reel Series', 'Prestige Skylines', 'Instagram Reels', '00:55', 4, date('Y-m-d', strtotime('-4 days')), date('Y-m-d', strtotime('+4 days')), 'HIGH', 'COMPLETED', '3 vertical 9:16 high-end reels showcasing architectural drone sweeps.', 'https://assets.mixkit.co/videos/preview/mixkit-aerial-view-of-city-traffic-at-night-41584-large.mp4', 100]);

    $tStmt = $pdo->prepare("INSERT INTO tasks (task_code, title, project_id, description, assigned_editor_id, priority, deadline, status, order_index, editing_software, preview_video_url, revision_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $tStmt->execute(['SVS-TSK-101', 'Footage Intake & Script Breakdown', 1, 'Download 450GB raw RED Gemini footage, create ProRes proxies.', 3, 'MEDIUM', date('Y-m-d', strtotime('+4 days')), 'PROJECT_REQUESTS', 0, 'Premiere Pro', null, null]);
    $tStmt->execute(['SVS-TSK-102', 'B-Roll Assembly & Multicam Sync', 2, 'Ingest dual-camera Sony FX3 footage, synchronize 32-bit float audio.', 2, 'MEDIUM', date('Y-m-d', strtotime('+3 days')), 'TO_DO', 0, 'Premiere Pro', null, null]);
    $tStmt->execute(['SVS-TSK-103', 'Cyberpunk 3D Shoe Explosion & Particles', 1, 'Animate 3D shoe disintegration into neon wireframe particles.', 3, 'HIGH', date('Y-m-d', strtotime('+2 days')), 'IN_PROGRESS', 0, 'After Effects', 'https://assets.mixkit.co/videos/preview/mixkit-futuristic-city-with-flying-cars-and-skyscrapers-42006-large.mp4', null]);
    $tStmt->execute(['SVS-TSK-104', 'Vows & Jaimala Ceremony Emotional Cut', 2, '18-minute master sequence with seamless cross-dissolves.', 4, 'URGENT', date('Y-m-d', strtotime('+1 day')), 'INTERNAL_REVIEW', 0, 'DaVinci Resolve', 'https://assets.mixkit.co/videos/preview/mixkit-hands-of-a-bride-and-groom-holding-each-other-43285-large.mp4', null]);
    $tStmt->execute(['SVS-TSK-105', 'Isometric App Flow Animation', 5, 'Rendered v2 with client-requested brand font change to Satoshi.', 3, 'MEDIUM', date('Y-m-d', strtotime('+2 days')), 'CLIENT_REVIEW', 0, 'After Effects', 'https://assets.mixkit.co/videos/preview/mixkit-man-working-on-his-laptop-308-large.mp4', null]);
    $tStmt->execute(['SVS-TSK-106', 'Fix Benchmark Charts & Re-grade Night Video', 3, 'Geekbench multi-core typo at 04:32 (change to 9,250). Rebalance tint.', 2, 'HIGH', date('Y-m-d', strtotime('-1 day')), 'REVISION_REQUIRED', 0, 'DaVinci Resolve', 'https://assets.mixkit.co/videos/preview/mixkit-hands-holding-a-smartphone-with-a-green-screen-40541-large.mp4', '1. Update Geekbench multi-core score to 9,250 at 04:32.\n2. Neutralize tint on night mode low-light samples at 08:15.']);
    $tStmt->execute(['SVS-TSK-107', 'Urban Echoes Master Cut - Color Grade Lock', 4, 'Master color grade approved by Sony Music director. 35mm grain applied.', 2, 'MEDIUM', date('Y-m-d', strtotime('+2 days')), 'APPROVED', 0, 'DaVinci Resolve', 'https://assets.mixkit.co/videos/preview/mixkit-young-man-dancing-hip-hop-under-a-bridge-42999-large.mp4', null]);
    $tStmt->execute(['SVS-TSK-108', 'Prestige Skylines Reel #1 - 4K Master Export', 6, 'Delivered in ProRes 422 HQ and optimized vertical H.264 for Instagram.', 4, 'HIGH', date('Y-m-d'), 'COMPLETED', 0, 'Premiere Pro', 'https://assets.mixkit.co/videos/preview/mixkit-aerial-view-of-city-traffic-at-night-41584-large.mp4', null]);

    $cStmt = $pdo->prepare("INSERT INTO comments (task_id, user_id, content, timestamp_tag) VALUES (?, ?, ?, ?)");
    $cStmt->execute([6, 1, 'Please check the benchmark infographic here. The multi-core score was shown as 8,920, but audio says 9,250.', '04:32']);
    $cStmt->execute([6, 2, 'Updating the After Effects MOGRT now. Boosting brightness slightly on dark B-roll.', '04:35']);
    $cStmt->execute([4, 1, 'The slow-motion transition during flower shower is breathtaking! Check audio balance at 08:45.', '08:12']);

    $pdo->prepare("INSERT INTO video_reviews (task_id, project_id, reviewer_id, status, overall_feedback, rating) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([6, 3, 1, 'REVISION_REQUESTED', 'Solid pacing, but benchmark graph typo needs immediate fix.', 4]);
    $pdo->prepare("INSERT INTO revisions (review_id, task_id, version_number, instructions, timestamp_markers, status, requested_by_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([1, 6, 2, 'Fix benchmark chart at 04:32 and re-balance green tint in night test sequence.', '[{\"time\":\"04:32\",\"note\":\"Benchmark typo - change to 9,250\"},{\"time\":\"08:15\",\"note\":\"Night clip tint cast -4 Magenta\"}]', 'OPEN', 1]);

    $pdo->prepare("INSERT INTO attachments (name, file_url, file_type, file_size, category, project_id, task_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute(['SVS_Kodak_2383_Warm_Print.cube', 'https://assets.sankalpstudio.com/luts/SVS_Kodak_2383_Warm_Print.cube', 'application/octet-stream', '1.2 MB', 'LUT_PRESET', 2, 4]);
    $pdo->prepare("INSERT INTO attachments (name, file_url, file_type, file_size, category, project_id, task_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute(['Cyberpunk_Neon_MOGRT_Pack_v3.mogrt', 'https://assets.sankalpstudio.com/mogrt/Cyberpunk_Neon_MOGRT_Pack.mogrt', 'application/zip', '84 MB', 'MOGRT', 1, 3]);

    $pdo->prepare("INSERT INTO activity_logs (project_id, task_id, user_id, action, details) VALUES (?, ?, ?, ?, ?)")
        ->execute([3, 6, 1, 'REVISION_REQUESTED', 'Admin requested Revision v2 on task SVS-TSK-106 with 2 timestamp notes.']);
    $pdo->prepare("INSERT INTO activity_logs (project_id, task_id, user_id, action, details) VALUES (?, ?, ?, ?, ?)")
        ->execute([4, 7, 1, 'CARD_APPROVED', 'Admin approved Urban Echoes Master Cut and moved card to Approved.']);
}

function get_current_user_profile() {
    global $pdo;
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 2;
        $_SESSION['user_role'] = 'EDITOR';
        $_SESSION['user_name'] = 'Feni Gorasiya';
        $_SESSION['user_email'] = 'rahul@sankalpstudio.com';
    }

    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, specialization FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: [
        'id' => 2,
        'name' => 'Feni Gorasiya',
        'email' => 'rahul@sankalpstudio.com',
        'role' => 'EDITOR',
        'avatar' => null,
        'specialization' => 'Senior Video Editor & Motion Designer'
    ];
}
