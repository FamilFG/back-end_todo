<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Tag.php';
require_once __DIR__ . '/classes/Task.php';

$pdo = (new Database())->getConnection();
$tagModel = new Tag($pdo);
$taskModel = new Task($pdo);

$archivedVal = (string)($_GET['archived'] ?? ($_SESSION['dashboard_filters']['archived'] ?? '0'));
if (!in_array($archivedVal, ['0', '1', 'all'], true)) {
    $archivedVal = '0';
}

$filters = [
    'search' => trim((string)($_GET['search'] ?? ($_SESSION['dashboard_filters']['search'] ?? ''))),
    'category_id' => (int)($_GET['category_id'] ?? ($_SESSION['dashboard_filters']['category_id'] ?? 0)),
    'priority_id' => (int)($_GET['priority_id'] ?? ($_SESSION['dashboard_filters']['priority_id'] ?? 0)),
    'status_id' => (int)($_GET['status_id'] ?? ($_SESSION['dashboard_filters']['status_id'] ?? 0)),
    'tag_id' => (int)($_GET['tag_id'] ?? ($_SESSION['dashboard_filters']['tag_id'] ?? 0)),
    'archived' => $archivedVal,
    'sort' => (string)($_GET['sort'] ?? ($_SESSION['dashboard_filters']['sort'] ?? 'due_asc')),
];

$tasks = $taskModel->getFiltered($filters);
$tagsByTask = $tagModel->getTagsForTasks(array_column($tasks, 'id'));

$filename = 'tasks_export_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID',
    'Title',
    'Description',
    'Category',
    'Priority',
    'Status',
    'Due Date',
    'Tags',
    'Archived',
    'Created At',
    'Updated At',
]);

foreach ($tasks as $task) {
    $tId = (int)$task['id'];
    $tagNames = array_column($tagsByTask[$tId] ?? [], 'name');

    fputcsv($output, [
        $tId,
        csvSafe($task['title']),
        csvSafe($task['description'] ?? ''),
        csvSafe($task['category_name']),
        csvSafe($task['priority_name']),
        csvSafe($task['status_name']),
        csvSafe($task['due_date'] ?? ''),
        csvSafe(implode(', ', $tagNames)),
        (int)$task['is_archived'] === 1 ? 'Yes' : 'No',
        csvSafe($task['created_at']),
        csvSafe($task['updated_at']),
    ]);
}

fclose($output);
exit;
