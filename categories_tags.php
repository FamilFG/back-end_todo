<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Tag.php';

$pdo = (new Database())->getConnection();
$categoryModel = new Category($pdo);
$tagModel = new Tag($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid form token. Please try again.');
        redirect('categories_tags.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_category') {
        $result = $categoryModel->create(
            (string)($_POST['name'] ?? ''),
            (string)($_POST['color'] ?? '#2563eb')
        );
        setFlash($result['success'] ? 'success' : 'error', $result['message']);
    } elseif ($action === 'delete_category') {
        $result = $categoryModel->delete((int)($_POST['id'] ?? 0));
        setFlash($result['success'] ? 'success' : 'warning', $result['message']);
    } elseif ($action === 'add_tag') {
        $result = $tagModel->create(
            (string)($_POST['name'] ?? ''),
            (string)($_POST['color'] ?? '#6366f1')
        );
        setFlash($result['success'] ? 'success' : 'error', $result['message']);
    } elseif ($action === 'delete_tag') {
        $result = $tagModel->delete((int)($_POST['id'] ?? 0));
        setFlash($result['success'] ? 'success' : 'error', $result['message']);
    }

    redirect('categories_tags.php');
}

$categories = $categoryModel->getAll();
$tags = $tagModel->getAll();
$csrfToken = getCsrfToken();

$pageTitle = 'Categories & Tags';
$activePage = 'categories_tags';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>Categories &amp; Tags</h1>
        <p class="page-subtitle">Organize tasks using Categories (1-to-Many) and Tags (Many-to-Many).</p>
    </div>
    <div class="head-actions">
        <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
    </div>
</section>

<section class="manage-grid">

    <article class="card">
        <h2>Categories</h2>
        <p class="muted-text">Each task belongs to exactly one category.</p>

        <form method="POST" action="categories_tags.php" class="inline-create-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="add_category">
            <div class="form-group grow">
                <label for="cat_name" class="sr-only">Category name</label>
                <input type="text" id="cat_name" name="name" maxlength="100" required placeholder="New category name...">
            </div>
            <div class="form-group">
                <label for="cat_color" class="sr-only">Category color</label>
                <input type="color" id="cat_color" name="color" value="#2563eb" title="Pick badge color">
            </div>
            <button type="submit" class="btn btn-primary">Add</button>
        </form>

        <table class="data-table compact-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Tasks</th>
                    <th class="actions-col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <?php $catId = (int)$cat['id']; ?>
                    <tr>
                        <td>
                            <span class="badge" style="background-color: <?= e(safeColor($cat['color'])) ?>;">
                                <?= e($cat['name']) ?>
                            </span>
                        </td>
                        <td><?= (int)$cat['task_count'] ?></td>
                        <td>
                            <form
                                method="POST"
                                action="categories_tags.php"
                                class="inline-action-form"
                                onsubmit="return confirm(<?= e(json_encode('Delete category ' . $cat['name'] . '?')) ?>);"
                            >
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="id" value="<?= $catId ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>

    <article class="card">
        <h2>Tags</h2>
        <p class="muted-text">Each task can have multiple tags, and each tag can be used on many tasks.</p>

        <form method="POST" action="categories_tags.php" class="inline-create-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="add_tag">
            <div class="form-group grow">
                <label for="tag_name" class="sr-only">Tag name</label>
                <input type="text" id="tag_name" name="name" maxlength="60" required placeholder="New tag name...">
            </div>
            <div class="form-group">
                <label for="tag_color" class="sr-only">Tag color</label>
                <input type="color" id="tag_color" name="color" value="#6366f1" title="Pick tag color">
            </div>
            <button type="submit" class="btn btn-primary">Add</button>
        </form>

        <table class="data-table compact-table">
            <thead>
                <tr>
                    <th>Tag</th>
                    <th>Linked Tasks</th>
                    <th class="actions-col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $tg): ?>
                    <?php $tgId = (int)$tg['id']; ?>
                    <tr>
                        <td>
                            <span class="tag-pill" style="border-color: <?= e(safeColor($tg['color'])) ?>; color: <?= e(safeColor($tg['color'])) ?>;">
                                #<?= e($tg['name']) ?>
                            </span>
                        </td>
                        <td><?= (int)$tg['task_count'] ?></td>
                        <td>
                            <form
                                method="POST"
                                action="categories_tags.php"
                                class="inline-action-form"
                                onsubmit="return confirm(<?= e(json_encode('Delete tag #' . $tg['name'] . '?')) ?>);"
                            >
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete_tag">
                                <input type="hidden" name="id" value="<?= $tgId ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
