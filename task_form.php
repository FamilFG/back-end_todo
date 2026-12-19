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

$categories = $categoryModel->getAll();
$priorities = $priorityModel->getAll();
$statuses = $statusModel->getAll();
$tags = $tagModel->getAll();

$isEdit = false;
$taskId = 0;

$formData = [
    'title' => '',
    'description' => '',
    'category_id' => !empty($categories) ? (int)$categories[0]['id'] : 0,
    'priority_id' => !empty($priorities) ? (int)$priorities[0]['id'] : 0,
    'status_id' => !empty($statuses) ? (int)$statuses[0]['id'] : 0,
    'due_date' => '',
    'tags' => [],
];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $taskId = (int)$_GET['id'];
    $existing = $taskModel->getById($taskId);

    if ($existing === null) {
        setFlash('error', 'The requested task was not found.');
        redirect('index.php');
    }

    $isEdit = true;
    $formData = [
        'title' => $existing['title'],
        'description' => (string)($existing['description'] ?? ''),
        'category_id' => (int)$existing['category_id'],
        'priority_id' => (int)$existing['priority_id'],
        'status_id' => (int)$existing['status_id'],
        'due_date' => (string)($existing['due_date'] ?? ''),
        'tags' => $existing['tag_ids'],
    ];
}

$formErrors = $_SESSION['form_errors'] ?? [];
$oldInput = $_SESSION['old_input'] ?? null;
unset($_SESSION['form_errors'], $_SESSION['old_input']);

if (is_array($oldInput)) {
    $formData = array_merge($formData, $oldInput);
    $formData['tags'] = array_map('intval', (array)($formData['tags'] ?? []));
}

$csrfToken = getCsrfToken();
$pageTitle = $isEdit ? 'Edit Task' : 'New Task';
$activePage = 'new_task';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit Task' : 'Create New Task' ?></h1>
        <p class="page-subtitle">
            <?= $isEdit ? 'Update task details, status, due date, and tags.' : 'Fill in the details below to save a new task in MySQL.' ?>
        </p>
    </div>
    <div class="head-actions">
        <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
    </div>
</section>

<section class="card form-card">
    <?php if (!empty($formErrors)): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please fix the following error(s):</strong>
            <ul class="error-list">
                <?php foreach ($formErrors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="actions/save_task.php" class="task-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $taskId ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="title">Task Title <span class="required">*</span></label>
            <input
                type="text"
                id="title"
                name="title"
                maxlength="200"
                required
                value="<?= e($formData['title']) ?>"
                placeholder="e.g. Finish Back-End PHP report"
            >
        </div>

        <div class="form-group">
            <label for="description">Description <span class="optional">(optional)</span></label>
            <textarea
                id="description"
                name="description"
                rows="4"
                placeholder="Add notes, links, or checklist details..."
            ><?= e($formData['description']) ?></textarea>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="category_id">Category <span class="required">*</span></label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)$formData['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="priority_id">Priority <span class="required">*</span></label>
                <select id="priority_id" name="priority_id" required>
                    <?php foreach ($priorities as $prio): ?>
                        <option value="<?= (int)$prio['id'] ?>" <?= (int)$formData['priority_id'] === (int)$prio['id'] ? 'selected' : '' ?>>
                            <?= e($prio['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="status_id">Status <span class="required">*</span></label>
                <select id="status_id" name="status_id" required>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int)$st['id'] ?>" <?= (int)$formData['status_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                            <?= e($st['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="due_date">Due Date <span class="optional">(optional)</span></label>
                <input
                    type="date"
                    id="due_date"
                    name="due_date"
                    value="<?= e($formData['due_date']) ?>"
                >
            </div>
        </div>

        <fieldset class="form-group tag-fieldset">
            <legend>Tags <span class="optional">(select one or more — Many-to-Many relationship)</span></legend>
            <?php if (empty($tags)): ?>
                <p class="muted-text">
                    No tags available yet. <a href="categories_tags.php">Add tags here</a>.
                </p>
            <?php else: ?>
                <div class="tag-checkbox-grid">
                    <?php foreach ($tags as $tg): ?>
                        <?php $tgId = (int)$tg['id']; ?>
                        <label class="tag-checkbox">
                            <input
                                type="checkbox"
                                name="tags[]"
                                value="<?= $tgId ?>"
                                <?= in_array($tgId, $formData['tags'], true) ? 'checked' : '' ?>
                            >
                            <span class="tag-swatch" style="background-color: <?= e(safeColor($tg['color'])) ?>;"></span>
                            <span><?= e($tg['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Update Task' : 'Create Task' ?>
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
