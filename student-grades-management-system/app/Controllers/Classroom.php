<?php

class Classroom
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAllWithTeacher()
    {
        return $this->pdo->query("SELECT c.*, u.first_name, u.last_name 
                                  FROM classrooms c 
                                  LEFT JOIN users u ON c.teacher_id = u.id 
                                  ORDER BY c.name")->fetchAll();
    }

    public function getCount()
    {
        return $this->pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
    }

    public function delete(int $id): bool
    {
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare("DELETE FROM grades WHERE classroom_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM classroom_students WHERE classroom_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM classrooms WHERE id = ?")->execute([$id]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
}