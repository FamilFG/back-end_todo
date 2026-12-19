<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Task.php';

$pdo = (new Database())->getConnection();
$categoryModel = new Category($pdo);
$priorityModel = new Priority($pdo);
$statusModel = new Status($pdo);
$taskModel = new Task($pdo);

$categories = $categoryModel->getAll();
$priorities = $priorityModel->getAll();
$statuses = $statusModel->getAll();

$archivedVal = (string)($_GET['archived'] ?? '0');
if (!in_array($archivedVal, ['0', '1', 'all'], true)) {
    $archivedVal = '0';
}

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
if ($dateFrom !== '' && !isValidDate($dateFrom)) {
    $dateFrom = '';
}

$dateTo = trim((string)($_GET['date_to'] ?? ''));
if ($dateTo !== '' && !isValidDate($dateTo)) {
    $dateTo = '';
}

$filters = [
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'category_id' => (int)($_GET['category_id'] ?? 0),
    'priority_id' => (int)($_GET['priority_id'] ?? 0),
    'status_id' => (int)($_GET['status_id'] ?? 0),
    'archived' => $archivedVal,
];

$summary = $taskModel->getStatsSummary($filters);
$byStatus = $taskModel->getCountByStatus($filters);
$byPriority = $taskModel->getCountByPriority($filters);
$byCategory = $taskModel->getCountByCategory($filters);
$byTag = $taskModel->getCountByTag($filters);
$monthly = $taskModel->getMonthlyProductivity($filters);

$chartPayload = [
    'status' => [
        'labels' => array_column($byStatus, 'label'),
        'values' => array_map('intval', array_column($byStatus, 'total')),
        'colors' => array_column($byStatus, 'color'),
    ],
    'priority' => [
        'labels' => array_column($byPriority, 'label'),
        'values' => array_map('intval', array_column($byPriority, 'total')),
        'colors' => array_column($byPriority, 'color'),
    ],
    'category' => [
        'labels' => array_column($byCategory, 'label'),
        'values' => array_map('intval', array_column($byCategory, 'total')),
        'colors' => array_column($byCategory, 'color'),
    ],
    'tag' => [
        'labels' => array_column($byTag, 'label'),
        'values' => array_map('intval', array_column($byTag, 'total')),
        'colors' => array_column($byTag, 'color'),
    ],
    'monthly' => [
        'labels' => array_column($monthly, 'month_label'),
        'created' => array_map('intval', array_column($monthly, 'total_created')),
        'completed' => array_map('intval', array_column($monthly, 'total_completed')),
    ],
];

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$extraScripts =
    '<script>window.TASK_STATS_DATA = ' . json_encode($chartPayload, $jsonFlags) . ';</script>' . "\n" .
    '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>' . "\n" .
    '<script src="assets/js/charts.js"></script>';

$pageTitle = 'Statistics & Reports';
$activePage = 'statistics';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>Statistics &amp; Reports</h1>
        <p class="page-subtitle">Filtered SQL analytics rendered with Chart.js.</p>
    </div>
    <div class="head-actions no-print">
        <button type="button" class="btn btn-secondary" onclick="window.print();">Print Report</button>
        <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
    </div>
</section>

<section class="card filter-card no-print" aria-label="Filter statistics">
    <form method="GET" action="statistics.php" class="filter-form">
        <div class="filter-grid">
            <div class="form-group">
                <label for="date_from">Created From</label>
                <input type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>

            <div class="form-group">
                <label for="date_to">Created To</label>
                <input type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $filters['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int)$prio['id'] ?>" <?= $filters['priority_id'] === (int)$prio['id'] ? 'selected' : '' ?>>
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
                        <option value="<?= (int)$st['id'] ?>" <?= $filters['status_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                            <?= e($st['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="archived">Include Archived</label>
                <select id="archived" name="archived">
                    <option value="0" <?= $filters['archived'] === '0' ? 'selected' : '' ?>>Active only</option>
                    <option value="1" <?= $filters['archived'] === '1' ? 'selected' : '' ?>>Archived only</option>
                    <option value="all" <?= $filters['archived'] === 'all' ? 'selected' : '' ?>>All tasks</option>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Apply Report Filters</button>
            <a href="statistics.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>
</section>

<section class="kpi-grid" aria-label="Filtered statistics summary">
    <article class="kpi-card">
        <span class="kpi-label">Matching Tasks</span>
        <strong class="kpi-value"><?= (int)$summary['total_tasks'] ?></strong>
        <span class="kpi-meta">Based on selected filters</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Completed</span>
        <strong class="kpi-value kpi-success"><?= (int)$summary['completed_count'] ?></strong>
        <span class="kpi-meta">Finished tasks</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Completion Rate</span>
        <strong class="kpi-value kpi-info"><?= e($summary['completion_rate']) ?>%</strong>
        <span class="kpi-meta">Completed / matching</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Overdue</span>
        <strong class="kpi-value <?= (int)$summary['overdue_count'] > 0 ? 'kpi-danger' : '' ?>">
            <?= (int)$summary['overdue_count'] ?>
        </strong>
        <span class="kpi-meta">Not completed past due date</span>
    </article>
</section>

<section class="charts-grid" aria-label="Statistical charts">
    <article class="card chart-card">
        <h2>Tasks by Status</h2>
        <div class="chart-wrapper">
            <canvas id="chartStatus"></canvas>
        </div>
    </article>

    <article class="card chart-card">
        <h2>Tasks by Priority</h2>
        <div class="chart-wrapper">
            <canvas id="chartPriority"></canvas>
        </div>
    </article>

    <article class="card chart-card">
        <h2>Tasks by Category</h2>
        <div class="chart-wrapper">
            <canvas id="chartCategory"></canvas>
        </div>
    </article>

    <article class="card chart-card">
        <h2>Tasks by Tag (Many-to-Many)</h2>
        <div class="chart-wrapper">
            <canvas id="chartTag"></canvas>
        </div>
    </article>

    <article class="card chart-card chart-wide">
        <h2>Monthly Productivity (Created vs Completed)</h2>
        <div class="chart-wrapper chart-wrapper-wide">
            <canvas id="chartMonthly"></canvas>
        </div>
    </article>
</section>

<section class="breakdown-grid" aria-label="Detailed breakdown tables">
    <article class="card">
        <h3>Status Breakdown</h3>
        <table class="data-table compact-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Tasks</th>
                    <th>Share</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($byStatus)): ?>
                    <tr><td colspan="3" class="muted-text">No data.</td></tr>
                <?php else: ?>
                    <?php foreach ($byStatus as $row): ?>
                        <?php $share = $summary['total_tasks'] > 0 ? round(((int)$row['total'] / $summary['total_tasks']) * 100, 1) : 0; ?>
                        <tr>
                            <td>
                                <span class="status-dot" style="background-color: <?= e(safeColor($row['color'])) ?>;"></span>
                                <?= e($row['label']) ?>
                            </td>
                            <td><strong><?= (int)$row['total'] ?></strong></td>
                            <td><?= e($share) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </article>

    <article class="card">
        <h3>Priority Breakdown</h3>
        <table class="data-table compact-table">
            <thead>
                <tr>
                    <th>Priority</th>
                    <th>Tasks</th>
                    <th>Share</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($byPriority)): ?>
                    <tr><td colspan="3" class="muted-text">No data.</td></tr>
                <?php else: ?>
                    <?php foreach ($byPriority as $row): ?>
                        <?php $share = $summary['total_tasks'] > 0 ? round(((int)$row['total'] / $summary['total_tasks']) * 100, 1) : 0; ?>
                        <tr>
                            <td>
                                <span class="status-dot" style="background-color: <?= e(safeColor($row['color'])) ?>;"></span>
                                <?= e($row['label']) ?>
                            </td>
                            <td><strong><?= (int)$row['total'] ?></strong></td>
                            <td><?= e($share) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </article>

    <article class="card">
        <h3>Category Breakdown</h3>
        <table class="data-table compact-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Tasks</th>
                    <th>Share</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($byCategory)): ?>
                    <tr><td colspan="3" class="muted-text">No data.</td></tr>
                <?php else: ?>
                    <?php foreach ($byCategory as $row): ?>
                        <?php $share = $summary['total_tasks'] > 0 ? round(((int)$row['total'] / $summary['total_tasks']) * 100, 1) : 0; ?>
                        <tr>
                            <td>
                                <span class="status-dot" style="background-color: <?= e(safeColor($row['color'])) ?>;"></span>
                                <?= e($row['label']) ?>
                            </td>
                            <td><strong><?= (int)$row['total'] ?></strong></td>
                            <td><?= e($share) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
