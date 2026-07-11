<?php

class Subject
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll()
    {
        return $this->pdo->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
    }

    public function getCount()
    {
        return $this->pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = "SELECT id FROM subjects WHERE code = ?";
        $params = [$code];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function create(array $data): bool
    {
        $stmt = $this->pdo->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
        return $stmt->execute([$data['name'], $data['code'], $data['description']]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ? WHERE id = ?");
        return $stmt->execute([$data['name'], $data['code'], $data['description'], $id]);
    }

    public function delete(int $id): bool
    {
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare("DELETE FROM grades WHERE subject_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([$id]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            // En una aplicación real, registrarías el error $e->getMessage()
            return false;
        }
    }
}