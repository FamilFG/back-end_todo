<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';
require_once __DIR__ . '/../classes/Task.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid form token. Please try again.');
    redirect('../index.php');
}

$pdo = (new Database())->getConnection();
$categoryModel = new Category($pdo);
$priorityModel = new Priority($pdo);
$statusModel = new Status($pdo);
$tagModel = new Tag($pdo);
$taskModel = new Task($pdo);

$taskId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$categoryId = (int)($_POST['category_id'] ?? 0);
$priorityId = (int)($_POST['priority_id'] ?? 0);
$statusId = (int)($_POST['status_id'] ?? 0);
$dueDate = trim((string)($_POST['due_date'] ?? ''));
$selectedTags = isset($_POST['tags']) && is_array($_POST['tags']) ? $_POST['tags'] : [];

$taskModel->setTitle($title);
$taskModel->setDescription($description);
$taskModel->setCategoryId($categoryId);
$taskModel->setPriorityId($priorityId);
$taskModel->setStatusId($statusId);
$taskModel->setDueDate($dueDate !== '' ? $dueDate : null);
$taskModel->setTagIds($selectedTags);

$errors = $taskModel->validate();

if ($categoryId > 0 && $categoryModel->getById($categoryId) === null) {
    $errors[] = 'Selected category does not exist.';
}
if ($priorityId > 0 && $priorityModel->getById($priorityId) === null) {
    $errors[] = 'Selected priority does not exist.';
}
if ($statusId > 0 && $statusModel->getById($statusId) === null) {
    $errors[] = 'Selected status does not exist.';
}

if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = [
        'title' => $title,
        'description' => $description,
        'category_id' => $categoryId,
        'priority_id' => $priorityId,
        'status_id' => $statusId,
        'due_date' => $dueDate,
        'tags' => array_map('intval', $selectedTags),
    ];
    $target = $taskId > 0 ? '../task_form.php?id=' . $taskId : '../task_form.php';
    redirect($target);
}

try {
    if ($taskId > 0) {
        if ($taskModel->getById($taskId) === null) {
            setFlash('error', 'The task you tried to edit no longer exists.');
            redirect('../index.php');
        }
        $taskModel->setId($taskId);
        $taskModel->update($tagModel);
        setFlash('success', 'Task updated successfully.');
    } else {
        $taskModel->create($tagModel);
        setFlash('success', 'New task created successfully.');
    }
} catch (Throwable $ex) {
    error_log('Save task error: ' . $ex->getMessage());
    setFlash('error', 'A database error occurred while saving the task.');
}

redirect('../index.php');
