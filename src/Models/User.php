<?php

namespace App\Models;

use App\Database;
use PDO;

class User
{
    public int $id;
    public string $username;
    public string $password_hash;
    public string $fullname;
    public string $email;
    public string $department;
    public array $cohort_ids;
    public string $account_source;

    public function __construct(array $data)
    {
        $this->id = (int)$data['id'];
        $this->username = $data['username'];
        $this->password_hash = $data['password_hash'] ?? '';
        $this->fullname = $data['fullname'];
        $this->email = $data['email'];
        $this->department = $data['department'] ?? '';
        $this->cohort_ids = is_string($data['cohort_ids']) ? json_decode($data['cohort_ids'], true) ?: [] : (array)($data['cohort_ids'] ?? []);
        $this->account_source = (string)($data['account_source'] ?? 'local');
    }

    public static function find(int $id): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function findByUsername(string $username): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM users ORDER BY id ASC");
        $users = [];
        while ($row = $stmt->fetch()) {
            $users[] = new self($row);
        }
        return $users;
    }

    public function isInCohort(int $cohortId): bool
    {
        if (in_array($cohortId, $this->cohort_ids, true)) {
            return true;
        }

        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT 1 FROM user_cohort_memberships WHERE user_id = ? AND cohort_id = ?");
            $stmt->execute([$this->id, $cohortId]);
            return (bool)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
