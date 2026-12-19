<?php

class Task
{
    private PDO $pdo;
    private ?int $id = null;
    private string $title = '';
    private string $description = '';
    private int $categoryId = 0;
    private int $priorityId = 0;
    private int $statusId = 0;
    private ?string $dueDate = null;
    private int $isArchived = 0;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;
    private array $tagIds = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = trim($title);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = trim($description);
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function setCategoryId(int $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getPriorityId(): int
    {
        return $this->priorityId;
    }

    public function setPriorityId(int $priorityId): void
    {
        $this->priorityId = $priorityId;
    }

    public function getStatusId(): int
    {
        return $this->statusId;
    }

    public function setStatusId(int $statusId): void
    {
        $this->statusId = $statusId;
    }

    public function getDueDate(): ?string
    {
        return $this->dueDate;
    }

    public function setDueDate(?string $dueDate): void
    {
        $trimmed = $dueDate !== null ? trim($dueDate) : '';
        $this->dueDate = $trimmed !== '' ? $trimmed : null;
    }

    public function getIsArchived(): int
    {
        return $this->isArchived;
    }

    public function setIsArchived(int $isArchived): void
    {
        $this->isArchived = $isArchived ? 1 : 0;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function getTagIds(): array
    {
        return $this->tagIds;
    }

    public function setTagIds(array $tagIds): void
    {
        $this->tagIds = array_values(array_unique(array_map('intval', $tagIds)));
    }

    public function validate(): array
    {
        $errors = [];

        if ($this->title === '') {
            $errors[] = 'Task title is required.';
        } elseif (mb_strlen($this->title) > 200) {
            $errors[] = 'Task title must be 200 characters or fewer.';
        }

        if ($this->categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }

        if ($this->priorityId <= 0) {
            $errors[] = 'Please select a valid priority.';
        }

        if ($this->statusId <= 0) {
            $errors[] = 'Please select a valid status.';
        }

        if ($this->dueDate !== null && !isValidDate($this->dueDate)) {
            $errors[] = 'Due date must be a valid date (YYYY-MM-DD).';
        }

        return $errors;
    }

    public function create(Tag $tagModel): int
    {
        $this->pdo->beginTransaction();

        try {
            $sql = 'INSERT INTO tasks (title, description, category_id, priority_id, status_id, due_date, is_archived)
                    VALUES (:title, :description, :category_id, :priority_id, :status_id, :due_date, 0)';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':title' => $this->title,
                ':description' => $this->description !== '' ? $this->description : null,
                ':category_id' => $this->categoryId,
                ':priority_id' => $this->priorityId,
                ':status_id' => $this->statusId,
                ':due_date' => $this->dueDate,
            ]);

            $newId = (int)$this->pdo->lastInsertId();
            $tagModel->syncTaskTags($newId, $this->tagIds);

            $this->pdo->commit();
            $this->id = $newId;
            return $newId;
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    public function update(Tag $tagModel): bool
    {
        if ($this->id === null || $this->id <= 0) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            $sql = 'UPDATE tasks
                    SET title = :title,
                        description = :description,
                        category_id = :category_id,
                        priority_id = :priority_id,
                        status_id = :status_id,
                        due_date = :due_date
                    WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':title' => $this->title,
                ':description' => $this->description !== '' ? $this->description : null,
                ':category_id' => $this->categoryId,
                ':priority_id' => $this->priorityId,
                ':status_id' => $this->statusId,
                ':due_date' => $this->dueDate,
                ':id' => $this->id,
            ]);

            $tagModel->syncTaskTags($this->id, $this->tagIds);

            $this->pdo->commit();
            return true;
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    public function updateStatus(int $taskId, int $statusId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tasks SET status_id = :status_id WHERE id = :id'
        );
        $stmt->execute([
            ':status_id' => $statusId,
            ':id' => $taskId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function toggleArchive(int $taskId): ?int
    {
        $find = $this->pdo->prepare('SELECT is_archived FROM tasks WHERE id = :id');
        $find->execute([':id' => $taskId]);
        $current = $find->fetchColumn();

        if ($current === false) {
            return null;
        }

        $newState = ((int)$current === 1) ? 0 : 1;
        $update = $this->pdo->prepare('UPDATE tasks SET is_archived = :archived WHERE id = :id');
        $update->execute([
            ':archived' => $newState,
            ':id' => $taskId,
        ]);

        return $newState;
    }

    public function delete(int $taskId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $taskId]);
        return $stmt->rowCount() > 0;
    }

    public function getById(int $taskId): ?array
    {
        $sql = 'SELECT t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                       t.due_date, t.is_archived, t.created_at, t.updated_at,
                       c.name AS category_name, c.color AS category_color,
                       p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                       s.name AS status_name, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses s ON s.id = t.status_id
                WHERE t.id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $taskId]);
        $task = $stmt->fetch();

        if (!$task) {
            return null;
        }

        $tagStmt = $this->pdo->prepare('SELECT tag_id FROM task_tags WHERE task_id = :task_id');
        $tagStmt->execute([':task_id' => $taskId]);
        $task['tag_ids'] = array_map('intval', $tagStmt->fetchAll(PDO::FETCH_COLUMN));

        return $task;
    }

    private function buildFilterWhere(array $filters, array &$params): string
    {
        $conditions = [];
        $params = [];

        $archived = $filters['archived'] ?? '0';
        if ($archived === '0' || $archived === 0) {
            $conditions[] = 't.is_archived = 0';
        } elseif ($archived === '1' || $archived === 1) {
            $conditions[] = 't.is_archived = 1';
        }

        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $conditions[] = '(t.title LIKE :search_title OR t.description LIKE :search_desc)';
            $params[':search_title'] = $like;
            $params[':search_desc'] = $like;
        }

        if (!empty($filters['category_id']) && (int)$filters['category_id'] > 0) {
            $conditions[] = 't.category_id = :category_id';
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['priority_id']) && (int)$filters['priority_id'] > 0) {
            $conditions[] = 't.priority_id = :priority_id';
            $params[':priority_id'] = (int)$filters['priority_id'];
        }

        if (!empty($filters['status_id']) && (int)$filters['status_id'] > 0) {
            $conditions[] = 't.status_id = :status_id';
            $params[':status_id'] = (int)$filters['status_id'];
        }

        if (!empty($filters['tag_id']) && (int)$filters['tag_id'] > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM task_tags tt_filter WHERE tt_filter.task_id = t.id AND tt_filter.tag_id = :tag_id)';
            $params[':tag_id'] = (int)$filters['tag_id'];
        }

        if (!empty($filters['date_from']) && isValidDate((string)$filters['date_from'])) {
            $conditions[] = 'DATE(t.created_at) >= :date_from';
            $params[':date_from'] = (string)$filters['date_from'];
        }

        if (!empty($filters['date_to']) && isValidDate((string)$filters['date_to'])) {
            $conditions[] = 'DATE(t.created_at) <= :date_to';
            $params[':date_to'] = (string)$filters['date_to'];
        }

        if (empty($conditions)) {
            return '';
        }

        return ' WHERE ' . implode(' AND ', $conditions);
    }

    public function getFiltered(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sortMap = [
            'due_asc' => 't.due_date IS NULL ASC, t.due_date ASC, p.level DESC',
            'due_desc' => 't.due_date IS NULL ASC, t.due_date DESC, p.level DESC',
            'priority_desc' => 'p.level DESC, t.due_date IS NULL ASC, t.due_date ASC',
            'priority_asc' => 'p.level ASC, t.due_date IS NULL ASC, t.due_date ASC',
            'created_desc' => 't.created_at DESC',
            'created_asc' => 't.created_at ASC',
            'title_asc' => 't.title ASC',
        ];
        $sortKey = $filters['sort'] ?? 'due_asc';
        $orderBy = $sortMap[$sortKey] ?? $sortMap['due_asc'];

        $sql = "SELECT t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                       t.due_date, t.is_archived, t.created_at, t.updated_at,
                       c.name AS category_name, c.color AS category_color,
                       p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                       s.name AS status_name, s.color AS status_color
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}
                ORDER BY {$orderBy}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDashboardSummary(): array
    {
        $sql = "SELECT
                    COUNT(CASE WHEN t.is_archived = 0 THEN 1 END) AS total_active,
                    COUNT(CASE WHEN t.is_archived = 1 THEN 1 END) AS total_archived,
                    COUNT(CASE WHEN t.is_archived = 0 AND s.name = 'Pending' THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN t.is_archived = 0 AND s.name = 'In Progress' THEN 1 END) AS in_progress_count,
                    COUNT(CASE WHEN t.is_archived = 0 AND s.name = 'Completed' THEN 1 END) AS completed_count,
                    COUNT(CASE WHEN t.is_archived = 0 AND s.name = 'Cancelled' THEN 1 END) AS cancelled_count,
                    COUNT(CASE WHEN t.is_archived = 0
                                AND t.due_date IS NOT NULL
                                AND t.due_date < CURDATE()
                                AND s.name NOT IN ('Completed', 'Cancelled') THEN 1 END) AS overdue_count,
                    COUNT(CASE WHEN t.is_archived = 0
                                AND t.due_date IS NOT NULL
                                AND t.due_date >= CURDATE()
                                AND t.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                AND s.name NOT IN ('Completed', 'Cancelled') THEN 1 END) AS upcoming_count
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id";

        $row = $this->pdo->query($sql)->fetch();
        $totalActive = (int)($row['total_active'] ?? 0);
        $completed = (int)($row['completed_count'] ?? 0);

        $row['completion_rate'] = $totalActive > 0
            ? round(($completed / $totalActive) * 100, 1)
            : 0.0;

        return $row;
    }

    public function getStatsSummary(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT
                    COUNT(t.id) AS total_tasks,
                    COUNT(CASE WHEN s.name = 'Completed' THEN 1 END) AS completed_count,
                    COUNT(CASE WHEN t.due_date IS NOT NULL
                                AND t.due_date < CURDATE()
                                AND s.name NOT IN ('Completed', 'Cancelled') THEN 1 END) AS overdue_count
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        $total = (int)($row['total_tasks'] ?? 0);
        $completed = (int)($row['completed_count'] ?? 0);
        $row['total_tasks'] = $total;
        $row['completed_count'] = $completed;
        $row['overdue_count'] = (int)($row['overdue_count'] ?? 0);
        $row['completion_rate'] = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;

        return $row;
    }

    public function getCountByStatus(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT s.id, s.name AS label, s.color, COUNT(t.id) AS total
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}
                GROUP BY s.id, s.name, s.color
                ORDER BY s.id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCountByPriority(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT p.id, p.name AS label, p.level, p.color, COUNT(t.id) AS total
                FROM tasks t
                INNER JOIN priorities p ON p.id = t.priority_id
                {$whereSql}
                GROUP BY p.id, p.name, p.level, p.color
                ORDER BY p.level ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCountByCategory(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT c.id, c.name AS label, c.color, COUNT(t.id) AS total
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                {$whereSql}
                GROUP BY c.id, c.name, c.color
                ORDER BY total DESC, c.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCountByTag(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT tg.id, tg.name AS label, tg.color, COUNT(DISTINCT t.id) AS total
                FROM tasks t
                INNER JOIN task_tags tt ON tt.task_id = t.id
                INNER JOIN tags tg ON tg.id = tt.tag_id
                {$whereSql}
                GROUP BY tg.id, tg.name, tg.color
                ORDER BY total DESC, tg.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMonthlyProductivity(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sql = "SELECT DATE_FORMAT(t.created_at, '%Y-%m') AS month_key,
                       COUNT(t.id) AS total_created,
                       COUNT(CASE WHEN s.name = 'Completed' THEN 1 END) AS total_completed
                FROM tasks t
                INNER JOIN statuses s ON s.id = t.status_id
                {$whereSql}
                GROUP BY month_key
                ORDER BY month_key ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $dt = DateTime::createFromFormat('Y-m', $row['month_key']);
            $row['month_label'] = $dt ? $dt->format('M Y') : $row['month_key'];
            $row['total_created'] = (int)$row['total_created'];
            $row['total_completed'] = (int)$row['total_completed'];
        }
        unset($row);

        return $rows;
    }
}
