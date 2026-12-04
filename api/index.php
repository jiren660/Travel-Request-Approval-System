<?php

error_reporting(E_ALL & ~E_DEPRECATED);

$rootDir = realpath(__DIR__ . '/..');
if ($rootDir === false) {
    http_response_code(500);
    echo 'Application root not found.';
    exit;
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = rawurldecode($requestPath ?: '/');
$relativePath = ltrim($requestPath, '/');

$directoryDefaults = [
    '' => 'index.php',
    'admin' => 'admin/admin.php',
    'admin/' => 'admin/admin.php',
    'user' => 'user/home.php',
    'user/' => 'user/home.php',
    'main' => 'main/login.php',
    'main/' => 'main/login.php',
];

if (isset($directoryDefaults[$relativePath])) {
    $relativePath = $directoryDefaults[$relativePath];
}

// Block hidden files, internal directories, and non-PHP files
$segments = explode('/', $relativePath);
foreach ($segments as $segment) {
    if ($segment === '' || $segment[0] === '.') {
        http_response_code(404);
        echo 'Not Found';
        exit;
    }
}

if (
    preg_match('#^(classes|phpmailer|api)/#', $relativePath)
    || substr($relativePath, -4) !== '.php'
) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

$targetFile = realpath($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
if (
    $targetFile === false
    || strpos($targetFile, $rootDir . DIRECTORY_SEPARATOR) !== 0
    || !is_file($targetFile)
) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = $targetFile;
$_SERVER['SCRIPT_NAME'] = '/' . $relativePath;
$_SERVER['PHP_SELF'] = '/' . $relativePath;

chdir(dirname($targetFile));

ob_start();
register_shutdown_function(static function (): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
});

require_once $rootDir . '/classes/session_handler.php';
registerDatabaseSessionHandler();

require $targetFile;
