<?php

class Tag
{
    private PDO $pdo;
    private ?int $id = null;
    private string $name = '';
    private string $color = '#6366f1';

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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): void
    {
        $this->color = safeColor($color, '#6366f1');
    }

    public function getAll(): array
    {
        $sql = 'SELECT tg.id, tg.name, tg.color, COUNT(tt.task_id) AS task_count
                FROM tags tg
                LEFT JOIN task_tags tt ON tt.tag_id = tg.id
                GROUP BY tg.id, tg.name, tg.color
                ORDER BY tg.name ASC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, color FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getTagsByTaskId(int $taskId): array
    {
        $sql = 'SELECT tg.id, tg.name, tg.color
                FROM tags tg
                INNER JOIN task_tags tt ON tt.tag_id = tg.id
                WHERE tt.task_id = :task_id
                ORDER BY tg.name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':task_id' => $taskId]);
        return $stmt->fetchAll();
    }

    public function getTagsForTasks(array $taskIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $taskIds))));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT tt.task_id, tg.id, tg.name, tg.color
                FROM task_tags tt
                INNER JOIN tags tg ON tg.id = tt.tag_id
                WHERE tt.task_id IN ({$placeholders})
                ORDER BY tg.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($cleanIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $tId = (int)$row['task_id'];
            if (!isset($map[$tId])) {
                $map[$tId] = [];
            }
            $map[$tId][] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'color' => $row['color'],
            ];
        }

        return $map;
    }

    public function syncTaskTags(int $taskId, array $tagIds): void
    {

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            function (int $val): bool {
                return $val > 0;
            }
        )));

        $deleteStmt = $this->pdo->prepare('DELETE FROM task_tags WHERE task_id = :task_id');
        $deleteStmt->execute([':task_id' => $taskId]);

        if (empty($cleanIds)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $validStmt = $this->pdo->prepare("SELECT id FROM tags WHERE id IN ({$placeholders})");
        $validStmt->execute($cleanIds);
        $validIds = $validStmt->fetchAll(PDO::FETCH_COLUMN);

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO task_tags (task_id, tag_id) VALUES (:task_id, :tag_id)'
        );
        foreach ($validIds as $validTagId) {
            $insertStmt->execute([
                ':task_id' => $taskId,
                ':tag_id' => (int)$validTagId,
            ]);
        }
    }

    public function create(string $name, string $color): array
    {
        $cleanName = trim($name);
        $cleanColor = safeColor($color, '#6366f1');

        if ($cleanName === '') {
            return ['success' => false, 'message' => 'Tag name is required.'];
        }
        if (mb_strlen($cleanName) > 60) {
            return ['success' => false, 'message' => 'Tag name must be 60 characters or fewer.'];
        }

        try {
            $stmt = $this->pdo->prepare('INSERT INTO tags (name, color) VALUES (:name, :color)');
            $stmt->execute([
                ':name' => $cleanName,
                ':color' => $cleanColor,
            ]);
            return ['success' => true, 'message' => 'Tag added successfully.'];
        } catch (PDOException $ex) {
            if ((int)$ex->getCode() === 23000) {
                return ['success' => false, 'message' => 'A tag with that name already exists.'];
            }
            error_log('Tag create error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Could not create tag.'];
        }
    }

    public function delete(int $id): array
    {
        $stmt = $this->pdo->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Tag deleted successfully.'];
        }

        return ['success' => false, 'message' => 'Tag not found.'];
    }
}
