<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Task.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid form token. Please try again.');
    redirect('../index.php');
}

$taskId = (int)($_POST['task_id'] ?? 0);
if ($taskId <= 0) {
    setFlash('error', 'Invalid task selected.');
    redirect('../index.php');
}

$pdo = (new Database())->getConnection();
$taskModel = new Task($pdo);

$newState = $taskModel->toggleArchive($taskId);
if ($newState === null) {
    setFlash('error', 'Task not found.');
} elseif ($newState === 1) {
    setFlash('success', 'Task moved to archive.');
} else {
    setFlash('success', 'Task restored from archive.');
}

redirect('../index.php');
