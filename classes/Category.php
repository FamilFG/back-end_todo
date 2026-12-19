<?php

class Category
{
    private PDO $pdo;
    private ?int $id = null;
    private string $name = '';
    private string $color = '#3b82f6';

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
        $this->color = safeColor($color, '#3b82f6');
    }

    public function getAll(): array
    {
        $sql = 'SELECT c.id, c.name, c.color, COUNT(t.id) AS task_count
                FROM categories c
                LEFT JOIN tasks t ON t.category_id = c.id
                GROUP BY c.id, c.name, c.color
                ORDER BY c.name ASC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, color FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $color): array
    {
        $cleanName = trim($name);
        $cleanColor = safeColor($color, '#3b82f6');

        if ($cleanName === '') {
            return ['success' => false, 'message' => 'Category name is required.'];
        }
        if (mb_strlen($cleanName) > 100) {
            return ['success' => false, 'message' => 'Category name must be 100 characters or fewer.'];
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO categories (name, color) VALUES (:name, :color)'
            );
            $stmt->execute([
                ':name' => $cleanName,
                ':color' => $cleanColor,
            ]);
            return ['success' => true, 'message' => 'Category added successfully.'];
        } catch (PDOException $ex) {
            if ((int)$ex->getCode() === 23000) {
                return ['success' => false, 'message' => 'A category with that name already exists.'];
            }
            error_log('Category create error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Could not create category.'];
        }
    }

    public function delete(int $id): array
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE category_id = :id');
        $check->execute([':id' => $id]);
        $count = (int)$check->fetchColumn();

        if ($count > 0) {
            return [
                'success' => false,
                'message' => "Cannot delete this category because {$count} task(s) are assigned to it.",
            ];
        }

        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Category deleted successfully.'];
        }

        return ['success' => false, 'message' => 'Category not found.'];
    }
}
