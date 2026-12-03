<?php

const SESSION_LIFETIME = 60 * 60 * 24 * 30; 


$sessionDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0700, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
}

ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();


if (!empty($_SESSION['user_id']) && !headers_sent()) {
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => time() + SESSION_LIFETIME,
        'path' => $params['path'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
        'secure' => $params['secure'],
    ]);
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

$menuItems = [
    'home'     => ['icon' => '⌂', 'label' => 'Home',          'shortLabel' => 'Home'],
    'timer'    => ['icon' => '◷', 'label' => 'Study timer',   'shortLabel' => 'Timer'],
    'progress' => ['icon' => '▥', 'label' => 'Your progress', 'shortLabel' => 'Progress'],
    'planner'  => ['icon' => '▦', 'label' => 'Planner',       'shortLabel' => 'Planner'],
    'chat'     => ['icon' => '✧', 'label' => 'AI study chat', 'shortLabel' => 'AI Chat'],
];
