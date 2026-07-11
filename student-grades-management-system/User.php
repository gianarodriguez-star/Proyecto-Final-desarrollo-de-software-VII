<?php

class User
{
    // Properties are private to encapsulate the user's data
    private ?int $id = null;
    private ?string $username = null;
    private ?string $role = null;
    private ?string $passwordHash = null;
    private ?string $firstName = null;
    private ?string $lastName = null;

    /**
     * A static method to find a user in the database.
     * It returns a new User object if found.
     */
    public function findByUsername(string $username): ?self
    {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$userData) {
            return null;
        }

        // Create a new User instance and populate it
        $user = new self();
        $user->id = $userData['id'];
        $user->username = $userData['username'];
        $user->role = $userData['role'];
        $user->firstName = $userData['first_name'];
        $user->lastName = $userData['last_name'];
        $user->passwordHash = $userData['password']; // Keep the hash private

        return $user;
    }

    /**
     * Verifies the password against the stored hash.
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    // --- Public "Getter" methods to access private data ---

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    // --- Métodos para el Admin Controller ---

    public function __construct(private PDO $pdo)
    {
    }

    public function findAll()
    {
        return $this->pdo->query("SELECT * FROM users ORDER BY role, first_name")->fetchAll();
    }

    public function getCountByRole(string $role)
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
        $stmt->execute([$role]);
        return $stmt->fetchColumn();
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        $sql = "SELECT id FROM users WHERE username = ?";
        $params = [$username];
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
        $password = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password, email, role, first_name, last_name) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$data['username'], $password, $data['email'], $data['role'], $data['first_name'], $data['last_name']]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare("UPDATE users SET username = ?, first_name = ?, last_name = ?, email = ?, role = ? WHERE id = ?");
        return $stmt->execute([$data['username'], $data['first_name'], $data['last_name'], $data['email'], $data['role'], $id]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $hashed_password = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashed_password, $id]);
    }

    public function delete(int $id): bool
    {
        try {
            $this->pdo->beginTransaction();
            
            // Delete related records
            $this->pdo->prepare("DELETE FROM grades WHERE student_id = ? OR teacher_id = ?")->execute([$id, $id]);
            $this->pdo->prepare("DELETE FROM classroom_students WHERE student_id = ?")->execute([$id]);
            $this->pdo->prepare("UPDATE classrooms SET teacher_id = NULL WHERE teacher_id = ?")->execute([$id]);
            
            // Delete the user
            $this->pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            // Log $e->getMessage()
            return false;
        }
    }
}