<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Tag.php';
require_once __DIR__ . '/classes/Task.php';

$pdo = (new Database())->getConnection();
$categoryModel = new Category($pdo);
$priorityModel = new Priority($pdo);
$statusModel = new Status($pdo);
$tagModel = new Tag($pdo);
$taskModel = new Task($pdo);

if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    unset($_SESSION['dashboard_filters']);
    redirect('index.php');
}

$defaultFilters = [
    'search' => '',
    'category_id' => 0,
    'priority_id' => 0,
    'status_id' => 0,
    'tag_id' => 0,
    'archived' => '0',
    'sort' => 'due_asc',
];

$hasGetFilter = false;
foreach (array_keys($defaultFilters) as $key) {
    if (array_key_exists($key, $_GET)) {
        $hasGetFilter = true;
        break;
    }
}

if ($hasGetFilter) {
    $archivedVal = (string)($_GET['archived'] ?? '0');
    if (!in_array($archivedVal, ['0', '1', 'all'], true)) {
        $archivedVal = '0';
    }

    $filters = [
        'search' => trim((string)($_GET['search'] ?? '')),
        'category_id' => (int)($_GET['category_id'] ?? 0),
        'priority_id' => (int)($_GET['priority_id'] ?? 0),
        'status_id' => (int)($_GET['status_id'] ?? 0),
        'tag_id' => (int)($_GET['tag_id'] ?? 0),
        'archived' => $archivedVal,
        'sort' => (string)($_GET['sort'] ?? 'due_asc'),
    ];
    $_SESSION['dashboard_filters'] = $filters;
} elseif (isset($_SESSION['dashboard_filters']) && is_array($_SESSION['dashboard_filters'])) {
    $filters = array_merge($defaultFilters, $_SESSION['dashboard_filters']);
} else {
    $filters = $defaultFilters;
}

$categories = $categoryModel->getAll();
$priorities = $priorityModel->getAll();
$statuses = $statusModel->getAll();
$tags = $tagModel->getAll();
$summary = $taskModel->getDashboardSummary();

$tasks = $taskModel->getFiltered($filters);
$taskIds = array_column($tasks, 'id');
$tagsByTask = $tagModel->getTagsForTasks($taskIds);

$exportQuery = http_build_query([
    'search' => $filters['search'],
    'category_id' => $filters['category_id'],
    'priority_id' => $filters['priority_id'],
    'status_id' => $filters['status_id'],
    'tag_id' => $filters['tag_id'],
    'archived' => $filters['archived'],
    'sort' => $filters['sort'],
]);

$csrfToken = getCsrfToken();
$pageTitle = 'Task Summary Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>Task Summary Dashboard</h1>
        <p class="page-subtitle">Manage, filter, and track your personal tasks with PHP &amp; MySQL.</p>
    </div>
    <div class="head-actions no-print">
        <a href="task_form.php" class="btn btn-primary">+ Add New Task</a>
        <a href="export_csv.php?<?= e($exportQuery) ?>" class="btn btn-secondary">Export CSV</a>
        <button type="button" class="btn btn-secondary" onclick="window.print();">Print Summary</button>
    </div>
</section>

<section class="kpi-grid" aria-label="Task summary metrics">
    <article class="kpi-card">
        <span class="kpi-label">Active Tasks</span>
        <strong class="kpi-value"><?= (int)$summary['total_active'] ?></strong>
        <span class="kpi-meta"><?= (int)$summary['total_archived'] ?> archived</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Completion Rate</span>
        <strong class="kpi-value kpi-success"><?= e($summary['completion_rate']) ?>%</strong>
        <span class="kpi-meta"><?= (int)$summary['completed_count'] ?> completed</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Overdue Tasks</span>
        <strong class="kpi-value <?= (int)$summary['overdue_count'] > 0 ? 'kpi-danger' : '' ?>">
            <?= (int)$summary['overdue_count'] ?>
        </strong>
        <span class="kpi-meta">Past due date</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Upcoming (7 days)</span>
        <strong class="kpi-value kpi-info"><?= (int)$summary['upcoming_count'] ?></strong>
        <span class="kpi-meta">Due soon</span>
    </article>
</section>

<section class="status-strip" aria-label="Tasks per status">
    <div class="status-pill-card">
        <span class="status-dot" style="background-color: #64748b;"></span>
        <span>Pending</span>
        <strong><?= (int)$summary['pending_count'] ?></strong>
    </div>
    <div class="status-pill-card">
        <span class="status-dot" style="background-color: #2563eb;"></span>
        <span>In Progress</span>
        <strong><?= (int)$summary['in_progress_count'] ?></strong>
    </div>
    <div class="status-pill-card">
        <span class="status-dot" style="background-color: #16a34a;"></span>
        <span>Completed</span>
        <strong><?= (int)$summary['completed_count'] ?></strong>
    </div>
    <div class="status-pill-card">
        <span class="status-dot" style="background-color: #9ca3af;"></span>
        <span>Cancelled</span>
        <strong><?= (int)$summary['cancelled_count'] ?></strong>
    </div>
</section>

<section class="card filter-card no-print" aria-label="Filter and sort tasks">
    <form method="GET" action="index.php" class="filter-form">
        <div class="filter-grid">
            <div class="form-group">
                <label for="search">Search</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="<?= e($filters['search']) ?>"
                    placeholder="Title or description..."
                >
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)$filters['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="priority_id">Priority</label>
                <select id="priority_id" name="priority_id">
                    <option value="0">All priorities</option>
                    <?php foreach ($priorities as $prio): ?>
                        <option value="<?= (int)$prio['id'] ?>" <?= (int)$filters['priority_id'] === (int)$prio['id'] ? 'selected' : '' ?>>
                            <?= e($prio['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="status_id">Status</label>
                <select id="status_id" name="status_id">
                    <option value="0">All statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int)$st['id'] ?>" <?= (int)$filters['status_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                            <?= e($st['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tag_id">Tag</label>
                <select id="tag_id" name="tag_id">
                    <option value="0">All tags</option>
                    <?php foreach ($tags as $tg): ?>
                        <option value="<?= (int)$tg['id'] ?>" <?= (int)$filters['tag_id'] === (int)$tg['id'] ? 'selected' : '' ?>>
                            <?= e($tg['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="archived">View</label>
                <select id="archived" name="archived">
                    <option value="0" <?= $filters['archived'] === '0' ? 'selected' : '' ?>>Active only</option>
                    <option value="1" <?= $filters['archived'] === '1' ? 'selected' : '' ?>>Archived only</option>
                    <option value="all" <?= $filters['archived'] === 'all' ? 'selected' : '' ?>>All tasks</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <option value="due_asc" <?= $filters['sort'] === 'due_asc' ? 'selected' : '' ?>>Due date (earliest)</option>
                    <option value="due_desc" <?= $filters['sort'] === 'due_desc' ? 'selected' : '' ?>>Due date (latest)</option>
                    <option value="priority_desc" <?= $filters['sort'] === 'priority_desc' ? 'selected' : '' ?>>Priority (high to low)</option>
                    <option value="priority_asc" <?= $filters['sort'] === 'priority_asc' ? 'selected' : '' ?>>Priority (low to high)</option>
                    <option value="created_desc" <?= $filters['sort'] === 'created_desc' ? 'selected' : '' ?>>Newest created</option>
                    <option value="created_asc" <?= $filters['sort'] === 'created_asc' ? 'selected' : '' ?>>Oldest created</option>
                    <option value="title_asc" <?= $filters['sort'] === 'title_asc' ? 'selected' : '' ?>>Title (A–Z)</option>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="index.php?reset=1" class="btn btn-secondary">Reset</a>
            <span class="result-count">
                Showing <strong><?= count($tasks) ?></strong> task(s)
            </span>
        </div>
    </form>
</section>

<section class="card table-card" aria-label="Task list">
    <?php if (empty($tasks)): ?>
        <div class="empty-state">
            <p>No tasks match your current filters.</p>
            <a href="task_form.php" class="btn btn-primary">Create a Task</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task &amp; Tags</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Due Date</th>
                        <th>Status (Quick Update)</th>
                        <th class="no-print actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <?php
                        $taskId = (int)$task['id'];
                        $overdue = isOverdue($task['due_date'], $task['status_name']);
                        $dueSoon = isDueSoon($task['due_date'], $task['status_name']);
                        $taskTags = $tagsByTask[$taskId] ?? [];
                        ?>
                        <tr class="<?= $overdue ? 'row-overdue' : '' ?> <?= (int)$task['is_archived'] === 1 ? 'row-archived' : '' ?>">
                            <td class="task-cell">
                                <div class="task-title">
                                    <?= e($task['title']) ?>
                                    <?php if ((int)$task['is_archived'] === 1): ?>
                                        <span class="mini-badge badge-muted">Archived</span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($task['description'])): ?>
                                    <p class="task-desc"><?= e($task['description']) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($taskTags)): ?>
                                    <div class="tag-list">
                                        <?php foreach ($taskTags as $tg): ?>
                                            <span class="tag-pill" style="border-color: <?= e(safeColor($tg['color'])) ?>; color: <?= e(safeColor($tg['color'])) ?>;">
                                                #<?= e($tg['name']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge" style="background-color: <?= e(safeColor($task['category_color'])) ?>;">
                                    <?= e($task['category_name']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge" style="background-color: <?= e(safeColor($task['priority_color'])) ?>;">
                                    <?= e($task['priority_name']) ?>
                                </span>
                            </td>

                            <td class="date-cell">
                                <span><?= e(formatDate($task['due_date'])) ?></span>
                                <?php if ($overdue): ?>
                                    <span class="mini-badge badge-danger">Overdue</span>
                                <?php elseif ($dueSoon): ?>
                                    <span class="mini-badge badge-warning">Due soon</span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <span class="print-only badge" style="background-color: <?= e(safeColor($task['status_color'])) ?>;">
                                    <?= e($task['status_name']) ?>
                                </span>

                                <form method="POST" action="actions/update_status.php" class="inline-status-form no-print">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                    <label for="status_<?= $taskId ?>" class="sr-only">Status for <?= e($task['title']) ?></label>
                                    <select id="status_<?= $taskId ?>" name="status_id" class="status-select">
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= (int)$st['id'] ?>" <?= (int)$task['status_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                                                <?= e($st['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-secondary">Save</button>
                                </form>
                            </td>

                            <td class="no-print actions-cell">
                                <div class="action-buttons">
                                    <a href="task_form.php?id=<?= $taskId ?>" class="btn btn-sm btn-secondary">Edit</a>

                                    <form method="POST" action="actions/archive_task.php" class="inline-action-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <button type="submit" class="btn btn-sm btn-outline">
                                            <?= (int)$task['is_archived'] === 1 ? 'Restore' : 'Archive' ?>
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="actions/delete_task.php"
                                        class="inline-action-form"
                                        onsubmit="return confirm('Delete this task permanently?');"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
