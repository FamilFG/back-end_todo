<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Task.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid form token. Please try again.');
    redirect('../index.php');
}

$taskId = (int)($_POST['task_id'] ?? 0);
$statusId = (int)($_POST['status_id'] ?? 0);

if ($taskId <= 0 || $statusId <= 0) {
    setFlash('error', 'Invalid task or status selected.');
    redirect('../index.php');
}

$pdo = (new Database())->getConnection();
$statusModel = new Status($pdo);
$taskModel = new Task($pdo);

$status = $statusModel->getById($statusId);
if ($status === null) {
    setFlash('error', 'Selected status does not exist.');
    redirect('../index.php');
}

$existingTask = $taskModel->getById($taskId);
if ($existingTask === null) {
    setFlash('error', 'Task not found.');
    redirect('../index.php');
}

$taskModel->updateStatus($taskId, $statusId);
setFlash('success', 'Status updated to "' . $status['name'] . '".');
redirect('../index.php');
