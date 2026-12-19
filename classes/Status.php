<?php

class Status
{
    private PDO $pdo;
    private ?int $id = null;
    private string $name = '';
    private string $color = '#64748b';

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
        $this->color = safeColor($color, '#64748b');
    }

    public function getAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, color FROM statuses ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, color FROM statuses WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
