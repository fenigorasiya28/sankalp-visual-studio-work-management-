<?php
/**
 * Vercel Serverless Router for Sankalp Visual Studio
 */
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);

// Normalize path
$path = trim($path, '/');
if (empty($path)) {
    $path = 'index.php';
} elseif (!str_ends_with($path, '.php')) {
    if (file_exists(__DIR__ . '/../' . $path . '.php')) {
        $path .= '.php';
    }
}

$rootDir = realpath(__DIR__ . '/..');
$targetFile = realpath(__DIR__ . '/../' . $path);

// Security & existence check
if ($targetFile && str_starts_with($targetFile, $rootDir) && is_file($targetFile) && str_ends_with($targetFile, '.php')) {
    chdir($rootDir);
    require $targetFile;
} else {
    chdir($rootDir);
    require __DIR__ . '/../index.php';
}
