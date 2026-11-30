-- Sankalp Visual Studio Database Schema
-- Optimized for MySQL & MariaDB (XAMPP Default)

CREATE DATABASE IF NOT EXISTS `sankalp_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sankalp_db`;

-- 1. Users Table (Admin & Video Editor roles)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('ADMIN', 'EDITOR') NOT NULL DEFAULT 'EDITOR',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `specialization` VARCHAR(150) DEFAULT 'Commercials & Color Grading',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Projects Table (10 Video Categories)
CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(200) NOT NULL,
  `client_name` VARCHAR(150) NOT NULL,
  `category` ENUM(
    'YouTube Videos',
    'Instagram Reels / Shorts',
    'Wedding Highlights & Teasers',
    'Corporate Videos',
    'Commercial Ads',
    'Documentaries',
    'Music Videos',
    'Podcasts',
    'Real Estate Tours',
    'Color Grading & VFX Projects'
  ) NOT NULL,
  `video_duration` VARCHAR(50) NOT NULL,
  `assigned_editor_id` INT DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `deadline` DATE NOT NULL,
  `priority` ENUM('LOW', 'MEDIUM', 'HIGH', 'URGENT') DEFAULT 'MEDIUM',
  `current_status` ENUM(
    'PROJECT_REQUESTS',
    'TO_DO',
    'IN_PROGRESS',
    'INTERNAL_REVIEW',
    'CLIENT_REVIEW',
    'REVISION_REQUIRED',
    'APPROVED',
    'COMPLETED'
  ) DEFAULT 'PROJECT_REQUESTS',
  `description` TEXT DEFAULT NULL,
  `reference_video` VARCHAR(500) DEFAULT NULL,
  `final_video_link` VARCHAR(500) DEFAULT NULL,
  `progress_percentage` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`assigned_editor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Kanban Columns Master Table
CREATE TABLE IF NOT EXISTS `kanban_columns` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `title` VARCHAR(100) NOT NULL,
  `color` VARCHAR(20) NOT NULL,
  `order_index` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Video Editing Tasks Table
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `task_code` VARCHAR(50) NOT NULL UNIQUE,
  `project_id` INT NOT NULL,
  `task_name` VARCHAR(200) NOT NULL,
  `editing_type` VARCHAR(100) NOT NULL,
  `assigned_editor_id` INT DEFAULT NULL,
  `raw_footage_link` VARCHAR(500) DEFAULT NULL,
  `lut_applied` VARCHAR(100) DEFAULT 'KODAK 2383 D60 Emulation',
  `aspect_ratio` VARCHAR(20) DEFAULT '16:9 (1080p)',
  `software` VARCHAR(50) DEFAULT 'Premiere Pro',
  `status` VARCHAR(50) NOT NULL DEFAULT 'PROJECT_REQUESTS',
  `priority` ENUM('LOW', 'MEDIUM', 'HIGH', 'URGENT') DEFAULT 'MEDIUM',
  `deadline` DATE NOT NULL,
  `order_index` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_editor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Timecoded Video Review & Feedback Table
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `task_id` INT NOT NULL,
  `project_id` INT NOT NULL,
  `reviewer_id` INT NOT NULL,
  `video_version` VARCHAR(20) NOT NULL DEFAULT 'v1.0',
  `video_url` VARCHAR(500) NOT NULL,
  `timecode` VARCHAR(20) NOT NULL,
  `timecode_seconds` INT NOT NULL DEFAULT 0,
  `feedback_type` ENUM('Cut Adjustment', 'Color Issue', 'Audio Sync / Mix', 'Graphic / Subtitle', 'Pacing', 'General') DEFAULT 'General',
  `comment` TEXT NOT NULL,
  `is_resolved` TINYINT(1) DEFAULT 0,
  `approval_status` ENUM('PENDING', 'APPROVED', 'CHANGES_REQUESTED') DEFAULT 'PENDING',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Video Assets & Footage Cloud Management Table
CREATE TABLE IF NOT EXISTS `assets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT DEFAULT NULL,
  `name` VARCHAR(200) NOT NULL,
  `original_name` VARCHAR(255) DEFAULT NULL,
  `asset_type` VARCHAR(100) NOT NULL DEFAULT 'Raw Footage',
  `file_url` VARCHAR(500) NOT NULL,
  `file_path` VARCHAR(500) DEFAULT NULL,
  `file_size` VARCHAR(50) NOT NULL,
  `mime_type` VARCHAR(100) DEFAULT NULL,
  `resolution` VARCHAR(50) DEFAULT '4K DCI (4096x2160)',
  `codec_format` VARCHAR(50) DEFAULT 'ProRes 422 HQ',
  `duration` VARCHAR(50) DEFAULT NULL,
  `thumbnail_url` VARCHAR(500) DEFAULT NULL,
  `uploaded_by_id` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Task Comments Table
CREATE TABLE IF NOT EXISTS `task_comments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `task_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `timecode` VARCHAR(20) DEFAULT NULL,
  `comment` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(200) NOT NULL,
  `target_type` VARCHAR(50) DEFAULT NULL,
  `target_id` INT DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SEED DATA

-- Insert Default Users (Admin & Editor)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `avatar`, `specialization`) VALUES
(1, 'Nikunj Dudhat', 'sankalpvisualstudio@gmail.com', '$2y$10$vN4.t2Q9jVomzZkGvB9eQ.Y2B6uKkJF8m1V8Q2KzQJv9Q0x9d1vWq', 'ADMIN', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150', 'Creative Director & Colorist'),
(2, 'Feni Gorasiya', 'rahul@sankalpstudio.com', '$2y$10$vN4.t2Q9jVomzZkGvB9eQ.Y2B6uKkJF8m1V8Q2KzQJv9Q0x9d1vWq', 'EDITOR', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150', 'Senior Video Editor & Motion Designer')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- Insert 8 Kanban Columns
INSERT INTO `kanban_columns` (`id`, `slug`, `title`, `color`, `order_index`) VALUES
(1, 'PROJECT_REQUESTS', 'Project Requests', '#64748b', 1),
(2, 'TO_DO', 'To Do', '#0ea5e9', 2),
(3, 'IN_PROGRESS', 'Video Editing In Progress', '#3b82f6', 3),
(4, 'INTERNAL_REVIEW', 'Internal Review', '#8b5cf6', 4),
(5, 'CLIENT_REVIEW', 'Client Review', '#f59e0b', 5),
(6, 'REVISION_REQUIRED', 'Revision Required', '#ef4444', 6),
(7, 'APPROVED', 'Approved', '#10b981', 7),
(8, 'COMPLETED', 'Completed', '#059669', 8)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

-- Insert Projects covering all 10 Video Categories
INSERT INTO `projects` (`id`, `project_id`, `name`, `client_name`, `category`, `video_duration`, `assigned_editor_id`, `start_date`, `deadline`, `priority`, `current_status`, `description`, `reference_video`, `progress_percentage`) VALUES
(1, 'PRJ-2026-001', 'Neon Horizon - Cyberpunk Music Video', 'Sony Music India', 'Music Videos', '03:45', 1, '2026-11-01', '2026-11-10', 'URGENT', 'IN_PROGRESS', 'Full timeline sync with 8K anamorphic RED footage. Cinematic Teal & Orange grading.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4', 65),
(2, 'PRJ-2026-002', 'Grand Heritage Palace - Royal Wedding Teaser', 'The Oberoi Hotels', 'Wedding Highlights & Teasers', '02:30', 2, '2026-11-02', '2026-11-08', 'HIGH', 'INTERNAL_REVIEW', 'Romantic slow-motion 120fps drone footage, cinematic floral transitions, gold LUT grade.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4', 80),
(3, 'PRJ-2026-003', 'Tesla Model 3 Highland - Cinematic Ad', 'AutoSphere Media', 'Commercial Ads', '01:00', 1, '2026-11-03', '2026-11-12', 'HIGH', 'CLIENT_REVIEW', 'Speed ramp cuts, dynamic sound design with whooshes, Davinci Resolve ACES pipeline.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4', 90),
(4, 'PRJ-2026-004', 'Tech Unleashed: AI Revolution Podcast Ep 42', 'NerdHub Network', 'Podcasts', '45:00', 2, '2026-11-01', '2026-11-06', 'MEDIUM', 'REVISION_REQUIRED', 'Multi-camera 4-angle sync, automatic speech ducking, bottom third guest title graphics.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4', 70),
(5, 'PRJ-2026-005', 'Himalayan High Passes: Extreme Trek Doc', 'National Geographic Explorer', 'Documentaries', '24:00', 1, '2026-10-25', '2026-11-15', 'URGENT', 'IN_PROGRESS', 'Narrative pacing, environmental ambient SFX layers, ARRI LogC3 film look transform.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4', 50),
(6, 'PRJ-2026-006', 'Luxury Beverly Hills Villa FPV Drone Tour', 'Sotheby International Realty', 'Real Estate Tours', '03:15', 2, '2026-11-04', '2026-11-09', 'MEDIUM', 'TO_DO', 'Seamless interior to exterior FPV fly-through, optical flow stabilization, architectural grading.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyBlazes.mp4', 25),
(7, 'PRJ-2026-007', 'Viral 9:16 Retention Reels Pack (10 Episodes)', 'FitLife Coach Aman', 'Instagram Reels / Shorts', '00:45', 2, '2026-11-02', '2026-11-07', 'HIGH', 'PROJECT_REQUESTS', 'Fast hooks, animated bouncing captions, sound effect impacts, auto zoom-in punches.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerMeltdowns.mp4', 10),
(8, 'PRJ-2026-008', 'Enterprise Cloud AI Summit Keynote', 'Microsoft Azure Partner', 'Corporate Videos', '12:00', 1, '2026-10-28', '2026-11-05', 'LOW', 'APPROVED', 'Clean corporate aesthetic, lower thirds, brand blue palette grading, high quality stereo audio.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/Sintel.mp4', 100),
(9, 'PRJ-2026-009', 'Sci-Fi Portal Gate 3D Matchmove & Compositing', 'VFX Realm Studios', 'Color Grading & VFX Projects', '00:30', 1, '2026-11-03', '2026-11-18', 'URGENT', 'TO_DO', 'After Effects 3D camera tracker, particle dust simulations, DaVinci Fusion comp, Kodak 2383 LUT.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/SubaruOutbackSeeTheWorld.mp4', 15),
(10, 'PRJ-2026-010', 'Ultimate 4K Sony FX3 Setup & Rigging Guide', 'Creator Gearbox', 'YouTube Videos', '15:20', 2, '2026-10-20', '2026-11-04', 'MEDIUM', 'COMPLETED', 'B-roll macro cutaways, chapter markers, sleek sound effects, thumbnail freeze-frame render.', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4', 100)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- Insert Tasks for Kanban Board
INSERT INTO `tasks` (`id`, `task_code`, `project_id`, `task_name`, `editing_type`, `assigned_editor_id`, `raw_footage_link`, `lut_applied`, `aspect_ratio`, `software`, `status`, `priority`, `deadline`, `order_index`) VALUES
(1, 'TSK-101', 7, 'Raw Cut Hook Selection for 10 Reels', 'Hook Editing & Subtitles', 2, 'https://drive.google.com/sample/reels-raw', 'Punchy Vibrant LUT', '9:16 (Vertical)', 'Premiere Pro', 'PROJECT_REQUESTS', 'HIGH', '2026-11-07', 1),
(2, 'TSK-102', 6, 'FPV Stabilization & Sky Replacement', 'VFX & Speed Ramps', 2, 'https://drive.google.com/sample/fpv-villa', 'Architecture Real Estate v2', '16:9 (1080p)', 'DaVinci Resolve', 'TO_DO', 'MEDIUM', '2026-11-09', 1),
(3, 'TSK-103', 9, 'Green Screen Keying & Camera Matchmove', 'CGI & Compositing', 1, 'https://drive.google.com/sample/scifi-portal', 'ACES Film Rec709', '2.39:1 (Cinemascope)', 'After Effects', 'TO_DO', 'URGENT', '2026-11-18', 2),
(4, 'TSK-104', 1, 'Rough Cut Sync & Beat Drop Alignments', 'Multi-Cam Music Sync', 1, 'https://drive.google.com/sample/neon-music', 'Teal & Orange Neon Grade', '2.39:1 (Cinemascope)', 'Premiere Pro', 'IN_PROGRESS', 'URGENT', '2026-11-10', 1),
(5, 'TSK-105', 5, 'Highland Glacier Ambient Sound Design', 'Audio Mixing & Foley', 1, 'https://drive.google.com/sample/natgeo-glacier', 'ARRI LogC3 Film Print', '16:9 (1080p)', 'Premiere Pro', 'IN_PROGRESS', 'HIGH', '2026-11-15', 2),
(6, 'TSK-106', 2, 'Pheras & Varmala Cinematic Color Pass', 'Color Grading & Slow-mo', 2, 'https://drive.google.com/sample/oberoi-wedding', 'Golden Royal Warmth LUT', '16:9 (1080p)', 'DaVinci Resolve', 'INTERNAL_REVIEW', 'HIGH', '2026-11-08', 1),
(7, 'TSK-107', 3, 'Exhaust Sound Ramping & Motion Blur', 'Commercial Sound FX', 1, 'https://drive.google.com/sample/tesla-ad', 'Moody Auto Commercial Clean', '16:9 (1080p)', 'Premiere Pro', 'CLIENT_REVIEW', 'HIGH', '2026-11-12', 1),
(8, 'TSK-108', 4, 'Lower Third Name Typo Fix & Volume Boost', 'Subtitle & Sound Revision', 2, 'https://drive.google.com/sample/podcast-ep42', 'Standard Rec709 Neutral', '16:9 (1080p)', 'Final Cut Pro', 'REVISION_REQUIRED', 'URGENT', '2026-11-06', 1),
(9, 'TSK-109', 8, 'Corporate Master Export & Captions Embed', 'Final Master Export', 1, 'https://drive.google.com/sample/msft-keynote', 'Corporate Clean Sky Blue', '16:9 (1080p)', 'Premiere Pro', 'APPROVED', 'LOW', '2026-11-05', 1),
(10, 'TSK-110', 10, 'YouTube 4K Final Render & Chapter Upload', 'YouTube Master Render', 2, 'https://drive.google.com/sample/sony-fx3-master', 'Sony S-Cinetone Emulation', '16:9 (1080p)', 'DaVinci Resolve', 'COMPLETED', 'MEDIUM', '2026-11-04', 1)
ON DUPLICATE KEY UPDATE `task_name`=VALUES(`task_name`);

-- Insert Reviews & Timecode Markers
INSERT INTO `reviews` (`id`, `task_id`, `project_id`, `reviewer_id`, `video_version`, `video_url`, `timecode`, `timecode_seconds`, `feedback_type`, `comment`, `is_resolved`, `approval_status`) VALUES
(1, 8, 4, 1, 'v1.1', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4', '01:24', 84, 'Graphic / Subtitle', 'Speaker title has a typo in designation: please fix to "VP of AI Systems".', 0, 'CHANGES_REQUESTED'),
(2, 8, 4, 1, 'v1.1', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4', '03:12', 192, 'Audio Sync / Mix', 'Host mic volume dips noticeably when laughing. Level out audio gain to -14 LUFS.', 0, 'CHANGES_REQUESTED'),
(3, 7, 3, 1, 'v2.0', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4', '00:18', 18, 'Cut Adjustment', 'Speed ramp cut needs to sync exactly with the bass hit at 00:18.20.', 1, 'APPROVED'),
(4, 6, 2, 1, 'v1.0', 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4', '00:45', 45, 'Color Issue', 'Highlight roll-off on the bridal veil is slightly clipping in highlights. Pull down 5% in DaVinci curves.', 0, 'PENDING')
ON DUPLICATE KEY UPDATE `comment`=VALUES(`comment`);

-- Insert Assets
INSERT INTO `assets` (`id`, `project_id`, `name`, `asset_type`, `file_url`, `file_size`, `resolution`, `codec_format`, `uploaded_by_id`) VALUES
(1, 1, 'RED Monstro 8K Anamorphic Raw - Scene 04', 'Raw Footage', 'https://sankalp-storage.internal/assets/raw-scene-04.r3d', '18.4 GB', '8K DCI (8192x4320)', 'REDCODE RAW (5:1)', 1),
(2, 1, 'Cinematic Teal & Orange Film LUT .cube', 'LUT Preset (.cube)', 'https://sankalp-storage.internal/luts/teal_orange_33x.cube', '1.2 MB', '33x33x33 3D LUT', '.cube File', 1),
(3, 2, 'Luxury Gold Dust Particles 4K Overlay', 'B-Roll Clip', 'https://sankalp-storage.internal/broll/gold_dust_4k.mp4', '850 MB', '4K UHD (3840x2160)', 'ProRes 4444 Alpha', 2),
(4, 3, 'Supercar Turbo Whoosh & Exhaust SFX Pack', 'Audio SFX (.wav)', 'https://sankalp-storage.internal/sfx/turbo_whoosh_pack.wav', '45 MB', '96kHz / 24-bit', 'Lossless WAV', 1),
(5, 7, 'Bouncing Kinetic Word-By-Word Subtitles', 'Motion Graphic (.mogrt)', 'https://sankalp-storage.internal/mogrt/kinetic_captions.mogrt', '14 MB', '1080x1920 (9:16)', 'Adobe MOGRT Template', 2)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- Insert Activity Logs
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `target_type`, `target_id`, `details`) VALUES
(1, 1, 'Moved Task TSK-108 to Revision Required', 'Task', 8, 'Timecode feedback markers added for Podcast Ep 42'),
(2, 2, 'Uploaded Render v1.0 for Wedding Teaser', 'Project', 2, 'Generated H.264 preview render for internal studio review'),
(3, 1, 'Approved Master Cut for Microsoft Keynote', 'Project', 8, 'Client signed off on final cut'),
(4, 2, 'Applied Kodak 2383 LUT to Neon Horizon', 'Task', 4, 'Color grading timeline synchronized in DaVinci Resolve')
ON DUPLICATE KEY UPDATE `action`=VALUES(`action`);


-- Compatibility Views & Extended Columns
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `title` VARCHAR(200);
UPDATE `tasks` SET `title` = `task_name` WHERE `title` IS NULL OR `title` = '';
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `editing_software` VARCHAR(50);
UPDATE `tasks` SET `editing_software` = `software` WHERE `editing_software` IS NULL;
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `description` TEXT;
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `preview_video_url` VARCHAR(500) DEFAULT 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4';
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `final_video_url` VARCHAR(500) DEFAULT 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4';

CREATE OR REPLACE VIEW `comments` AS 
SELECT id, task_id, user_id, comment, timecode, created_at 
FROM task_comments;

CREATE OR REPLACE VIEW `revisions` AS 
SELECT id, task_id, project_id, reviewer_id as requested_by_id, 1 as version_number, video_version, video_url, timecode, feedback_type, comment as notes, comment as instructions, comment as feedback, is_resolved, approval_status as status, created_at 
FROM reviews;

CREATE OR REPLACE VIEW `attachments` AS 
SELECT id, project_id, name, file_url, file_size, asset_type, asset_type as file_type, asset_type as category, resolution, codec_format, uploaded_by_id, created_at 
FROM assets;
