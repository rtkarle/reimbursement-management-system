<?php
namespace App\Models;

class UserModel extends BaseModel {

    public function findById(int $id): array|false {
        return $this->queryOne("SELECT * FROM users WHERE id = ?", [$id]);
    }

    public function findByEmail(string $email): array|false {
        return $this->queryOne("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
    }

    public function getAll(): array {
        $companyId = $_SESSION['company_id'] ?? 1;
        return $this->query("
            SELECT u.*, m.name AS manager_name
            FROM users u LEFT JOIN users m ON m.id = u.manager_id
            WHERE u.company_id = ?
            ORDER BY u.role, u.name
        ", [$companyId]);
    }

    public function getByRole(string ...$roles): array {
        $companyId    = $_SESSION['company_id'] ?? 1;
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        return $this->query(
            "SELECT id, name, role, department FROM users WHERE company_id = ? AND role IN ({$placeholders}) AND is_active = 1 ORDER BY name",
            array_merge([$companyId], $roles)
        );
    }

    public function create(array $data): int {
        $companyId = $data['company_id'] ?? ($_SESSION['company_id'] ?? 1);
        return $this->insert("
            INSERT INTO users (company_id, name, email, password, role, manager_id, department)
            VALUES (?,?,?,?,?,?,?)
        ", [
            $companyId,
            $data['name'], $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['role'], $data['manager_id'] ?? null, $data['department'] ?? null,
        ]);
    }

    public function toggleActive(int $id): void {
        $this->execute("UPDATE users SET is_active = NOT is_active WHERE id = ?", [$id]);
    }

    public function updatePassword(int $id, string $newPassword): void {
        $this->execute(
            "UPDATE users SET password = ? WHERE id = ?",
            [password_hash($newPassword, PASSWORD_DEFAULT), $id]
        );
    }

    public function getRole(int $id): string {
        return (string)$this->queryScalar("SELECT role FROM users WHERE id = ?", [$id]);
    }
}
